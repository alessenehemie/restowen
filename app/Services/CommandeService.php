<?php

namespace App\Services;

use App\Models\Commande;
use App\Models\GroupeCommande;
use App\Models\HistoriqueStatut;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CommandeService
{
    private const TRANSITIONS = [
        'recue' => ['validee', 'refusee', 'annulee'],
        'validee' => ['annulee'],
        'en_cours' => [],
        'prete' => ['servie'],
        'servie' => ['payee'],
    ];

    public function transition(Commande $commande, string $next, ?int $userId = null, ?string $reason = null): Commande
    {
        return DB::transaction(function () use ($commande, $next, $userId, $reason) {
            $locked = Commande::query()->lockForUpdate()->findOrFail($commande->id);
            if (!in_array($next, self::TRANSITIONS[$locked->statut] ?? [], true)) {
                throw ValidationException::withMessages(['statut' => 'Cette transition de statut n’est plus disponible.']);
            }
            if ($next === 'refusee' && blank($reason)) {
                throw ValidationException::withMessages(['motif' => 'Un motif est obligatoire pour refuser une commande.']);
            }

            $locked->statut = $next;
            if ($next === 'refusee') $locked->motif_refus = $reason;
            if ($next === 'validee') $locked->serveur_id = $userId;
            if ($next === 'prete') $locked->cuisinier_id = $userId;
            $locked->save();
            $this->recordStatus($locked, $next, $userId, $reason);
            $this->closeGroupIfFinished($locked->groupe_commande_id);

            return $locked->fresh(['lignes.plat', 'historique', 'tableSalle', 'groupeCommande']);
        });
    }

    public function transmitGroup(GroupeCommande $groupe): int
    {
        return DB::transaction(function () use ($groupe) {
            $lockedGroup = GroupeCommande::query()->lockForUpdate()->findOrFail($groupe->id);
            if ($lockedGroup->statut !== 'ouvert') {
                throw ValidationException::withMessages(['groupe' => 'Ce groupe a déjà été transmis à la cuisine.']);
            }

            $orders = Commande::query()->where('groupe_commande_id', $lockedGroup->id)
                ->orderBy('id')->lockForUpdate()->get();
            if ($orders->contains(fn ($order) => $order->statut === 'recue')) {
                throw ValidationException::withMessages(['groupe' => 'Traitez toutes les commandes reçues de cette table avant de transmettre le groupe.']);
            }

            $accepted = $orders->where('statut', 'validee');
            if ($accepted->isEmpty()) {
                throw ValidationException::withMessages(['groupe' => 'Aucune commande acceptée à transmettre dans ce groupe.']);
            }

            $now = now();
            foreach ($accepted as $order) $order->update(['transmise_at' => $now]);
            $lockedGroup->update(['statut' => 'transmis', 'transmise_at' => $now]);

            return $accepted->count();
        });
    }

    public function startGroup(GroupeCommande $groupe, int $userId): int
    {
        return DB::transaction(function () use ($groupe, $userId) {
            $lockedGroup = GroupeCommande::query()->lockForUpdate()->findOrFail($groupe->id);
            if ($lockedGroup->statut !== 'transmis') {
                throw ValidationException::withMessages(['groupe' => 'Ce groupe n’est pas disponible pour la préparation.']);
            }

            $orders = Commande::query()->where('groupe_commande_id', $lockedGroup->id)
                ->whereNotNull('transmise_at')->whereNotIn('statut', ['refusee', 'annulee', 'payee'])
                ->orderBy('id')->lockForUpdate()->get();
            $invalidOrder = $orders->contains(fn ($order) => !in_array($order->statut, ['validee', 'en_cours', 'prete'], true));
            $toStart = $orders->where('statut', 'validee');
            if ($invalidOrder || $toStart->isEmpty()) {
                throw ValidationException::withMessages(['groupe' => 'Le groupe a déjà commencé ou ses commandes ne sont pas toutes prêtes à démarrer.']);
            }

            foreach ($toStart as $order) {
                $this->decrementStocks($order);
                $order->update(['statut' => 'en_cours', 'cuisinier_id' => $userId]);
                $this->recordStatus($order, 'en_cours', $userId);
            }

            return $toStart->count();
        });
    }

    public function markGroupReady(GroupeCommande $groupe, int $userId): int
    {
        return DB::transaction(function () use ($groupe, $userId) {
            $lockedGroup = GroupeCommande::query()->lockForUpdate()->findOrFail($groupe->id);
            if ($lockedGroup->statut !== 'transmis') {
                throw ValidationException::withMessages(['groupe' => 'Ce groupe n’est pas en préparation.']);
            }

            $orders = Commande::query()->where('groupe_commande_id', $lockedGroup->id)
                ->whereNotNull('transmise_at')->whereNotIn('statut', ['refusee', 'annulee', 'payee'])
                ->orderBy('id')->lockForUpdate()->get();
            $canBecomeReady = $orders->isNotEmpty()
                && $orders->every(fn ($order) => in_array($order->statut, ['en_cours', 'prete'], true))
                && $orders->contains(fn ($order) => $order->statut === 'en_cours');
            if (!$canBecomeReady) {
                throw ValidationException::withMessages(['groupe' => 'Terminez la préparation de toutes les commandes du groupe avant de le marquer prêt.']);
            }

            $readyCount = $orders->where('statut', 'en_cours')->count();
            foreach ($orders as $order) {
                if ($order->statut !== 'en_cours') continue;
                $order->update(['statut' => 'prete', 'cuisinier_id' => $userId]);
                $this->recordStatus($order, 'prete', $userId);
            }

            return $readyCount;
        });
    }

    private function recordStatus(Commande $commande, string $status, ?int $userId = null, ?string $reason = null): void
    {
        HistoriqueStatut::create([
            'commande_id' => $commande->id,
            'statut' => $status,
            'user_id' => $userId,
            'motif' => $reason,
            'created_at' => now(),
        ]);
    }

    private function closeGroupIfFinished(?int $groupId): void
    {
        if (!$groupId) return;

        $group = GroupeCommande::query()->lockForUpdate()->find($groupId);
        if (!$group || $group->statut === 'termine') return;

        $hasOpenOrders = Commande::query()->where('groupe_commande_id', $groupId)
            ->whereNotIn('statut', ['payee', 'refusee', 'annulee'])->exists();
        if (!$hasOpenOrders) $group->update(['statut' => 'termine', 'terminee_at' => now()]);
    }

    private function decrementStocks(Commande $commande): void
    {
        $commande->loadMissing('lignes.plat.ingredients');
        $usage = [];
        foreach ($commande->lignes as $line) foreach ($line->plat->ingredients as $ingredient) {
            $usage[$ingredient->id] = ($usage[$ingredient->id] ?? 0) + (float) $ingredient->pivot->quantite_utilisee * $line->quantite;
        }
        ksort($usage);
        foreach ($usage as $id => $amount) {
            $ingredient = DB::table('ingredients')->where('id', $id)->lockForUpdate()->first();
            if (!$ingredient || (float) $ingredient->quantite_stock < $amount) {
                throw ValidationException::withMessages(['stock' => 'Stock insuffisant pour commencer la préparation du groupe.']);
            }
            DB::table('ingredients')->where('id', $id)->update([
                'quantite_stock' => (float) $ingredient->quantite_stock - $amount,
                'updated_at' => now(),
            ]);
            DB::table('mouvements_stock')->insert([
                'ingredient_id' => $id,
                'type' => 'sortie',
                'quantite' => $amount,
                'motif' => 'Préparation de la commande #' . $commande->id,
                'commande_id' => $commande->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
