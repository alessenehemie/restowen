<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('groupes_commandes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('table_salle_id')->constrained('tables_salle')->restrictOnDelete();
            $table->string('statut', 20)->default('ouvert')->index();
            $table->timestamp('transmise_at')->nullable();
            $table->timestamp('terminee_at')->nullable();
            $table->timestamps();
            $table->index(['table_salle_id', 'statut']);
        });

        Schema::table('commandes', function (Blueprint $table) {
            $table->foreignId('groupe_commande_id')->nullable()->after('table_salle_id')
                ->constrained('groupes_commandes')->nullOnDelete();
            $table->index(['groupe_commande_id', 'statut']);
        });

        // Rattache les commandes encore en préparation à un groupe par table.
        $activeTableIds = DB::table('commandes')
            ->whereIn('statut', ['recue', 'validee', 'en_cours', 'prete'])
            ->distinct()->pluck('table_salle_id');

        foreach ($activeTableIds as $tableId) {
            $orders = DB::table('commandes')->where('table_salle_id', $tableId)
                ->whereIn('statut', ['recue', 'validee', 'en_cours', 'prete'])->orderBy('id')->get();
            if ($orders->isEmpty()) continue;

            $fullyTransmitted = $orders->every(fn ($order) => !is_null($order->transmise_at));
            $transmittedAt = $fullyTransmitted ? $orders->min('transmise_at') : null;
            $groupId = DB::table('groupes_commandes')->insertGetId([
                'table_salle_id' => $tableId,
                'statut' => $fullyTransmitted ? 'transmis' : 'ouvert',
                'transmise_at' => $transmittedAt,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('commandes')->whereIn('id', $orders->pluck('id'))
                ->update(['groupe_commande_id' => $groupId]);
        }
    }

    public function down(): void
    {
        Schema::table('commandes', function (Blueprint $table) {
            $table->dropForeign(['groupe_commande_id']);
            $table->dropIndex(['groupe_commande_id', 'statut']);
            $table->dropColumn('groupe_commande_id');
        });

        Schema::dropIfExists('groupes_commandes');
    }
};
