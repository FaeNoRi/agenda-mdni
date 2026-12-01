<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Thème du site (profil) : « auto » suit la saison (décor de Noël en période), « classique » ne la suit jamais.
        // Habillage de la saison : « complet », « fixe » (sans animations) ou « discret » (bouton du calendrier seul).
        Schema::table('users', function (Blueprint $table) {
            $table->string('theme_saison', 10)->default('auto')->after('mode');
            $table->string('habillage_saison', 10)->default('complet')->after('theme_saison');
        });

        // Cases du calendrier de l'avent ouvertes par chaque utilisateur (une ligne par personne, année et jour).
        Schema::create('avent_ouvertures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('annee');
            $table->unsignedTinyInteger('jour');
            $table->timestamps();
            $table->unique(['user_id', 'annee', 'jour']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('avent_ouvertures');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['theme_saison', 'habillage_saison']);
        });
    }
};
