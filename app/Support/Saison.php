<?php

namespace App\Support;

use App\Models\AventOuverture;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Habillage de saison du site (Noël) et calendrier de l'avent : tout se règle par la date, rien à déployer
 * pour allumer ou éteindre.
 *  - décor de Noël : du 1er décembre au 6 janvier ;
 *  - calendrier de l'avent : page et bouton visibles en décembre, cases ouvrables du 1er au 24.
 */
class Saison
{
    public const THEMES = ['auto', 'classique'];
    public const HABILLAGES = ['complet', 'fixe', 'discret'];

    /** Couleurs imposées pendant les fêtes (sauf thème « Classique ») : rouge de l'interface, vert du sapin, texte blanc. */
    public const COULEUR_NOEL = '#c92a2a';
    public const VERT_NOEL = '#2b8a3e';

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
        return self::aujourdhui()->month === 12;
    }

    /** Dernier jour ouvrable (0 hors décembre, 24 au plus). */
    public static function dernierJourOuvrable(): int
    {
        $d = self::aujourdhui();

        return $d->month === 12 ? min($d->day, 24) : 0;
    }

    public static function annee(): int
    {
        return self::aujourdhui()->year;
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
        $jour = self::aujourdhui()->month === 12 ? self::aujourdhui()->day : 0;

        if ($jour < 1 || $jour > 24) {
            return false;
        }

        return !AventOuverture::where('user_id', $user->id)->where('annee', self::annee())->where('jour', $jour)->exists();
    }
}
