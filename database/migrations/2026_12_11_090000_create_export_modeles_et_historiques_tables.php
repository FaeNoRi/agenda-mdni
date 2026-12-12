<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Page Exporter : modèles d'export partagés par l'équipe et historique « Mes derniers exports » (par utilisateur).
 * Les paramètres (source, période, filtres, colonnes, format…) sont conservés en JSON dans une colonne texte.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('export_modeles', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 100);
            $table->text('parametres');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('export_historiques', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('libelle', 150);
            $table->string('periode_texte', 60)->nullable();
            $table->text('parametres');
            $table->unsignedInteger('lignes')->default(0);
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('export_historiques');
        Schema::dropIfExists('export_modeles');
    }
};
