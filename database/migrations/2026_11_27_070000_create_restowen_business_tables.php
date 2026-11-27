<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('prenom')->nullable()->after('name');
            $table->boolean('actif')->default(true)->after('password');
        });

        Schema::create('restaurant', function (Blueprint $table) {
            $table->id(); $table->string('nom')->default('Restowen'); $table->string('adresse')->nullable();
            $table->string('telephone')->nullable(); $table->string('email')->nullable(); $table->string('url_publique')->nullable();
            $table->unsignedSmallInteger('delai_inactivite_minutes')->default(30); $table->timestamps();
        });
        Schema::create('tables_salle', function (Blueprint $table) {
            $table->id(); $table->string('numero')->unique(); $table->unsignedSmallInteger('capacite')->default(2);
            $table->string('jeton_qr', 64)->unique(); $table->boolean('actif')->default(true); $table->timestamps();
        });
        Schema::create('categories', function (Blueprint $table) {
            $table->id(); $table->string('nom')->unique(); $table->unsignedSmallInteger('ordre_affichage')->default(0);
            $table->boolean('actif')->default(true); $table->timestamps();
        });
        Schema::create('plats', function (Blueprint $table) {
            $table->id(); $table->foreignId('categorie_id')->constrained()->restrictOnDelete();
            $table->string('nom'); $table->text('description')->nullable(); $table->unsignedInteger('prix');
            $table->string('photo')->nullable(); $table->boolean('disponible')->default(true); $table->timestamps();
            $table->index(['categorie_id', 'disponible']);
        });
        Schema::create('allergenes', function (Blueprint $table) { $table->id(); $table->string('nom')->unique(); $table->timestamps(); });
        Schema::create('allergene_plat', function (Blueprint $table) {
            $table->foreignId('plat_id')->constrained('plats')->cascadeOnDelete();
            $table->foreignId('allergene_id')->constrained('allergenes')->cascadeOnDelete();
            $table->primary(['plat_id', 'allergene_id']);
        });
        Schema::create('ingredients', function (Blueprint $table) {
            $table->id(); $table->string('nom')->unique(); $table->string('unite', 20);
            $table->decimal('quantite_stock', 12, 3)->default(0); $table->decimal('seuil_min', 12, 3)->default(0);
            $table->date('date_peremption')->nullable(); $table->timestamps();
        });
        Schema::create('recettes', function (Blueprint $table) {
            $table->id(); $table->foreignId('plat_id')->constrained('plats')->cascadeOnDelete();
            $table->foreignId('ingredient_id')->constrained()->restrictOnDelete();
            $table->decimal('quantite_utilisee', 12, 3); $table->timestamps(); $table->unique(['plat_id', 'ingredient_id']);
        });
        Schema::create('commandes', function (Blueprint $table) {
            $table->id(); $table->foreignId('table_salle_id')->constrained('tables_salle')->restrictOnDelete();
            $table->string('nom_client'); $table->string('prenom_client'); $table->string('code_suivi', 64)->unique();
            $table->string('statut', 20)->default('recue')->index(); $table->foreignId('serveur_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('cuisinier_id')->nullable()->constrained('users')->nullOnDelete(); $table->timestamp('transmise_at')->nullable();
            $table->string('motif_refus')->nullable(); $table->unsignedInteger('total')->default(0); $table->timestamps();
            $table->index(['statut', 'created_at']);
        });
        Schema::create('lignes_commande', function (Blueprint $table) {
            $table->id(); $table->foreignId('commande_id')->constrained('commandes')->cascadeOnDelete();
            $table->foreignId('plat_id')->constrained('plats')->restrictOnDelete(); $table->unsignedSmallInteger('quantite');
            $table->unsignedInteger('prix_unitaire'); $table->string('commentaire', 200)->nullable(); $table->timestamps();
        });
        Schema::create('historique_statuts', function (Blueprint $table) {
            $table->id(); $table->foreignId('commande_id')->constrained('commandes')->cascadeOnDelete();
            $table->string('statut', 20); $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('motif')->nullable(); $table->timestamp('created_at')->useCurrent(); $table->index(['commande_id', 'created_at']);
        });
        Schema::create('mouvements_stock', function (Blueprint $table) {
            $table->id(); $table->foreignId('ingredient_id')->constrained()->restrictOnDelete();
            $table->string('type', 12); $table->decimal('quantite', 12, 3); $table->string('motif');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('commande_id')->nullable()->constrained('commandes')->nullOnDelete(); $table->timestamps();
        });
        Schema::create('paiements', function (Blueprint $table) {
            $table->id(); $table->foreignId('commande_id')->constrained('commandes')->restrictOnDelete();
            $table->string('moyen', 20); $table->unsignedInteger('montant'); $table->boolean('annule')->default(false);
            $table->string('motif_annulation')->nullable(); $table->foreignId('encaisse_par')->constrained('users')->restrictOnDelete();
            $table->foreignId('annule_par')->nullable()->constrained('users')->nullOnDelete(); $table->timestamp('annule_at')->nullable(); $table->timestamps();
        });
        Schema::create('compteurs', function (Blueprint $table) { $table->string('cle')->primary(); $table->unsignedBigInteger('valeur')->default(0); $table->timestamps(); });
        Schema::create('tickets', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('numero')->unique(); $table->foreignId('commande_id')->unique()->constrained('commandes')->restrictOnDelete();
            $table->foreignId('emis_par')->constrained('users')->restrictOnDelete(); $table->timestamp('created_at')->useCurrent();
        });
        Schema::create('notifications_internes', function (Blueprint $table) {
            $table->id(); $table->string('destinataire', 20); $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('commande_id')->nullable()->constrained('commandes')->cascadeOnDelete();
            $table->string('type', 40); $table->string('message'); $table->timestamp('lue_at')->nullable(); $table->timestamps();
            $table->index(['user_id', 'lue_at']);
        });
        Schema::create('appels_serveur', function (Blueprint $table) {
            $table->id(); $table->foreignId('table_salle_id')->constrained('tables_salle')->cascadeOnDelete();
            $table->foreignId('traite_par')->nullable()->constrained('users')->nullOnDelete(); $table->timestamp('traite_at')->nullable(); $table->timestamps();
        });
        Schema::create('journal_audit', function (Blueprint $table) {
            $table->id(); $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action'); $table->string('entite'); $table->unsignedBigInteger('entite_id')->nullable();
            $table->json('avant')->nullable(); $table->json('apres')->nullable(); $table->string('adresse_ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent(); $table->index(['entite', 'entite_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_audit'); Schema::dropIfExists('appels_serveur'); Schema::dropIfExists('notifications_internes');
        Schema::dropIfExists('tickets'); Schema::dropIfExists('compteurs'); Schema::dropIfExists('paiements');
        Schema::dropIfExists('mouvements_stock'); Schema::dropIfExists('historique_statuts'); Schema::dropIfExists('lignes_commande');
        Schema::dropIfExists('commandes'); Schema::dropIfExists('recettes'); Schema::dropIfExists('ingredients');
        Schema::dropIfExists('allergene_plat'); Schema::dropIfExists('allergenes'); Schema::dropIfExists('plats');
        Schema::dropIfExists('categories'); Schema::dropIfExists('tables_salle'); Schema::dropIfExists('restaurant');
        Schema::table('users', function (Blueprint $table) { $table->dropColumn(['prenom', 'actif']); });
    }
};
