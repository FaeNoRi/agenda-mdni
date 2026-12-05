<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Tri et regroupement alphabétique des adhérents (Floppy Là) par nom de famille.
 * Même règle que nameSortKey() (JS, presence.blade.php) : le nom de famille est la suite de majuscules en fin de nom
 * (« Camille MARTIN » → « martin »), sinon le nom entier (« DUPONT Jean » → « dupont jean »).
 */
class NomsAdherents
{
    public static function cleTri(?string $nom): string
    {
        $nom = (string) $nom;
        $base = preg_match("/[A-ZÀÂÄÇÉÈÊËÎÏÔÖÙÛÜŸÆŒ' -]{2,}$/u", $nom, $m) ? $m[0] : $nom;

        return mb_strtolower(Str::ascii(trim($base)));
    }

    /** Lettre de rubrique du tiroir : A à Z, « # » pour le reste. */
    public static function lettre(?string $nom): string
    {
        $c = strtoupper(substr(self::cleTri($nom), 0, 1));

        return preg_match('/^[A-Z]$/', $c) ? $c : '#';
    }
}
