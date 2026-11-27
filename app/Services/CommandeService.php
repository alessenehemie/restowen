<?php
namespace App\Services;

use App\Models\Commande;
use App\Models\HistoriqueStatut;
use App\Models\MouvementStock;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CommandeService
{
    private const TRANSITIONS = [
        'recue' => ['validee', 'refusee', 'annulee'], 'validee' => ['en_cours', 'annulee'],
        'en_cours' => ['prete'], 'prete' => ['servie'], 'servie' => ['payee'],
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
            if ($next === 'en_cours') $this->decrementStocks($locked);
            $locked->statut = $next;
            if ($next === 'refusee') $locked->motif_refus = $reason;
            if ($next === 'validee') $locked->serveur_id = $userId;
            if (in_array($next, ['en_cours','prete'], true)) $locked->cuisinier_id = $userId;
            $locked->save();
            HistoriqueStatut::create(['commande_id'=>$locked->id,'statut'=>$next,'user_id'=>$userId,'motif'=>$reason,'created_at'=>now()]);
            return $locked->fresh(['lignes.plat','historique','tableSalle']);
        });
    }

    private function decrementStocks(Commande $commande): void
    {
        $commande->loadMissing('lignes.plat.ingredients');
        $usage = [];
        foreach ($commande->lignes as $line) foreach ($line->plat->ingredients as $ingredient) {
            $usage[$ingredient->id] = ($usage[$ingredient->id] ?? 0) + (float)$ingredient->pivot->quantite_utilisee * $line->quantite;
        }
        foreach ($usage as $id => $amount) {
            $ingredient = DB::table('ingredients')->where('id',$id)->lockForUpdate()->first();
            if (!$ingredient || (float)$ingredient->quantite_stock < $amount) {
                throw ValidationException::withMessages(['stock' => 'Stock insuffisant pour commencer cette préparation.']);
            }
            DB::table('ingredients')->where('id',$id)->update(['quantite_stock'=>(float)$ingredient->quantite_stock-$amount,'updated_at'=>now()]);
            DB::table('mouvements_stock')->insert(['ingredient_id'=>$id,'type'=>'sortie','quantite'=>$amount,'motif'=>'Préparation de la commande #'.$commande->id,'commande_id'=>$commande->id,'created_at'=>now(),'updated_at'=>now()]);
        }
    }
}
