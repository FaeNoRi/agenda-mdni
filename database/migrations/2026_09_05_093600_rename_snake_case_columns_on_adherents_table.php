<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Certaines anciennes bases (copies locales) ont `is_present` et `is_cgu` au lieu de `isPresent` et `isCGU`,
 * les noms utilisés par le code et par la production. Renomme les colonnes en gardant les données.
 * Ne fait rien quand les colonnes portent déjà le bon nom (production, bases fraîches).
 */
return new class extends Migration {
    private const RENOMMAGES = ['is_present' => 'isPresent', 'is_cgu' => 'isCGU'];

    public function up(): void
    {
        foreach (self::RENOMMAGES as $ancien => $nouveau) {
            if (Schema::hasColumn('adherents', $ancien) && !Schema::hasColumn('adherents', $nouveau)) {
                Schema::table('adherents', fn (Blueprint $table) => $table->renameColumn($ancien, $nouveau));
            }
        }
    }

    public function down(): void
    {
        // Volontairement vide : les noms en snake_case n'ont jamais été ceux de la production.
    }
};
