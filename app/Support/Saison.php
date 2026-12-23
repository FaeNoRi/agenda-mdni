<?php

namespace App\Support;

use App\Models\AventOuverture;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Thèmes saisonniers du site (config/saisons.php) et calendrier de l'avent : tout se règle par la date, rien à déployer
 * pour allumer ou éteindre.
 *  - thème saisonnier : pour tout le monde entre ses deux dates, puis en pin's pour qui veut le remettre ;
 *  - calendrier de l'avent : cases ouvrables du 1er au 24 décembre ; page et bouton visibles jusqu'au 9 janvier, pour que
 *    les collègues en congés à Noël puissent rattraper leurs cases (rattachées à l'année du calendrier, pas à la nouvelle).
 */
class Saison
{
    /** Choix de base ; s'y ajoutent les pin's, voir choixPossibles(). */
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

    /** Clé du thème saisonnier en cours (config/saisons.php), ou null. */
    public static function enCours(?Carbon $jour = null): ?string
    {
        $jour = ($jour ?? self::aujourdhui())->toDateString();

        foreach (config('saisons', []) as $cle => $saison) {
            if ($jour >= $saison['debut'] && $jour <= $saison['fin']) {
                return $cle;
            }
        }

        return null;
    }

    /** Thèmes proposés en pin's : ceux dont la saison a commencé (les suivants restent une surprise). */
    public static function pins(): array
    {
        $jour = self::aujourdhui()->toDateString();

        return array_filter(config('saisons', []), fn (array $s) => $s['debut'] <= $jour);
    }

    /** Valeurs acceptées pour users.theme_saison. */
    public static function choixPossibles(): array
    {
        return [...self::THEMES, ...array_keys(self::pins())];
    }

    /** Thème saisonnier appliqué à un utilisateur : son pin's, sinon la saison en cours ; null avec « Classique ». */
    public static function appliquee(?User $user): ?string
    {
        $choix = $user?->theme_saison;

        if ($choix === 'classique') {
            return null;
        }

        return isset(self::pins()[$choix ?? '']) ? $choix : self::enCours();
    }

    /**
     * Le décor de Noël doit-il être dans la page ? Oui s'il est appliqué, et aussi pendant sa saison pour une personne
     * qui ne l'affiche pas (data-noel="off") : le profil peut ainsi l'allumer en direct.
     */
    public static function noelEnPage(?User $user): bool
    {
        return self::decor(self::appliquee($user)) === 'noel' || self::decor(self::enCours()) === 'noel';
    }

    private static function decor(?string $cle): ?string
    {
        return $cle === null ? null : config("saisons.{$cle}.decor");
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
     * Sans thème saisonnier appliqué : toujours « off ».
     */
    public static function habillage(?User $user): string
    {
        if (self::decor(self::appliquee($user)) !== 'noel') {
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
