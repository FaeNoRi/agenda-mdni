<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * La colonne `type_adh` figurait dans la migration de création mais n'existe pas
 * dans la base de production (jamais utilisée par l'application). Le code ne
 * l'écrit plus : on la retire ici pour que toute base fraîche (tests, local)
 * ait le même schéma que la production. Ne fait rien si la colonne est absente.
 */
return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasColumn('adherents', 'type_adh')) {
            Schema::table('adherents', function (Blueprint $table) {
                $table->dropColumn('type_adh');
            });
        }
    }

    public function down(): void
    {
        // Volontairement vide : la colonne n'a jamais existé en production.
    }
};
