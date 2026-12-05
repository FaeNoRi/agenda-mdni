<?php

namespace App\Support;

/**
 * Situations professionnelles des adhérents (Floppy Là) : couleur d'avatar par situation et initiales,
 * pour les adhérents sans photo. Un seul endroit à modifier pour ajuster les couleurs (reprises côté JS).
 */
class Situations
{
    /**
     * Couleur par situation — palette provisoire dérivée du bleu MDNI (#0000ff) et du cyan du logo,
     * à remplacer par les codes exacts de la charte. Texte blanc dessus : contraste ≥ 4,5:1 pour chacune.
     */
    public const COULEURS = [
        'MDNI' => '#0000ff',
        'Étudiant' => '#0369a1',
        'Bénévole' => '#0f766e',
        'Porteur de projet' => '#6d28d9',
        "Chef d'entreprise" => '#1e3a8a',
        'Salarié' => '#4338ca',
        'Particulier' => '#0e7490',
    ];

    public const COULEUR_DEFAUT = '#475467';

    public static function couleur(?string $situation): string
    {
        return self::COULEURS[$situation ?? ''] ?? self::COULEUR_DEFAUT;
    }

    /** Initiales : première lettre du premier et du dernier mot (« Jean DUPONT » → « JD »). */
    public static function initiales(?string $nom): string
    {
        $mots = preg_split('/\s+/u', trim((string) $nom), -1, PREG_SPLIT_NO_EMPTY);
        if (!$mots) {
            return '?';
        }
        $premier = mb_substr($mots[0], 0, 1);
        $dernier = count($mots) > 1 ? mb_substr(end($mots), 0, 1) : '';

        return mb_strtoupper($premier.$dernier);
    }
}
