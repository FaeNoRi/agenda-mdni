<?php

namespace App\Support;

use App\Models\AventOuverture;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Habillage de saison du site (Noël) et calendrier de l'avent : tout se règle par la date, rien à déployer
 * pour allumer ou éteindre.
 *  - décor de Noël : du 1er décembre au 6 janvier ;
 *  - calendrier de l'avent : cases ouvrables du 1er au 24 décembre ; page et bouton visibles jusqu'au 9 janvier, pour que
 *    les collègues en congés à Noël puissent rattraper leurs cases (rattachées à l'année du calendrier, pas à la nouvelle).
 */
class Saison
{
    public const THEMES = ['auto', 'classique'];
    public const HABILLAGES = ['complet', 'fixe', 'discret'];

    /** Couleurs imposées pendant les fêtes (sauf thème « Classique ») : rouge de l'interface, vert du sapin, texte blanc. */
    public const COULEUR_NOEL = '#c92a2a';
    public const VERT_NOEL = '#2b8a3e';

    /** Dernier jour de janvier où le calendrier de l'avent reste ouvert. */
    public const AVENT_FIN_JANVIER = 9;

    /** Aujourd'hui (une date simulée est acceptée en local : AVENT_AUJOURDHUI dans le .env). */
    public static function aujourdhui(): Carbon
    {
        $simulee = config('avent.aujourdhui');

        if ($simulee && app()->environment('local')) {
            return Carbon::parse($simulee)->setTimeFrom(Carbon::now());
        }

        return Carbon::now();
    }

    public static function noelActif(): bool
    {
        $d = self::aujourdhui();

        return $d->month === 12 || ($d->month === 1 && $d->day <= 6);
    }

    public static function aventVisible(): bool
    {
        return self::aujourdhui()->month === 12 || self::aventProlonge();
    }

    /** Début janvier : le calendrier de décembre reste ouvert pour rattraper ses cases. */
    private static function aventProlonge(): bool
    {
        $d = self::aujourdhui();

        return $d->month === 1 && $d->day <= self::AVENT_FIN_JANVIER;
    }

    /** Jour de décembre en cours, 0 hors décembre (le 5 janvier n'est pas la case 5). */
    public static function jourAvent(): int
    {
        $d = self::aujourdhui();

        return $d->month === 12 ? $d->day : 0;
    }

    /** Dernier jour ouvrable (24 au plus, toutes les cases début janvier, 0 hors période). */
    public static function dernierJourOuvrable(): int
    {
        return self::aventProlonge() ? 24 : min(self::jourAvent(), 24);
    }

    /** Année du calendrier de l'avent : début janvier, c'est encore celle de décembre. */
    public static function annee(): int
    {
        return self::aujourdhui()->year - (self::aventProlonge() ? 1 : 0);
    }

    /**
     * Habillage effectif pour un utilisateur : « off » (pas de décor), « complet », « fixe » ou « discret ».
     * Hors période de Noël : toujours « off ».
     */
    public static function habillage(?User $user): string
    {
        if (!self::noelActif()) {
            return 'off';
        }

        if ($user && $user->theme_saison === 'classique') {
            return 'off';
        }

        $habillage = $user?->habillage_saison;

        return in_array($habillage, self::HABILLAGES, true) ? $habillage : 'complet';
    }

    /** Jours déjà ouverts par l'utilisateur cette année. */
    public static function joursOuverts(User $user): array
    {
        return AventOuverture::where('user_id', $user->id)->where('annee', self::annee())
            ->orderBy('jour')->pluck('jour')->all();
    }

    /** La case du jour attend encore d'être ouverte (pastille du bouton « Avent »). */
    public static function caseDuJourEnAttente(User $user): bool
    {
        $jour = self::jourAvent();

        if ($jour < 1 || $jour > 24) {
            return false;
        }

        return !AventOuverture::where('user_id', $user->id)->where('annee', self::annee())->where('jour', $jour)->exists();
    }
}
