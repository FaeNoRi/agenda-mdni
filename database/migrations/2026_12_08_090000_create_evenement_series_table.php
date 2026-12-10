<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Événements récurrents : une série (fréquence + date de fin) regroupe des occurrences,
 * chacune enregistrée comme un événement à part entière (evenements.serie_id).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('evenement_series')) {
            Schema::create('evenement_series', function (Blueprint $table) {
                $table->id();
                $table->string('frequence', 20);          // semaine | mois | annee
                $table->date('date_fin');                 // dernière date possible (incluse)
                $table->string('created_by')->nullable();
                $table->timestamps();
            });
        }

        Schema::table('evenements', function (Blueprint $table) {
            if (!Schema::hasColumn('evenements', 'serie_id')) {
                $table->unsignedBigInteger('serie_id')->nullable()->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('evenements', function (Blueprint $table) {
            if (Schema::hasColumn('evenements', 'serie_id')) {
                $table->dropIndex(['serie_id']);
                $table->dropColumn('serie_id');
            }
        });

        Schema::dropIfExists('evenement_series');
    }
};
