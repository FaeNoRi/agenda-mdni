<?php

namespace App\Support;

/**
 * Situations professionnelles des adhérents (Floppy Là) : couleur d'avatar par situation et initiales,
 * pour les adhérents sans photo. Un seul endroit à modifier pour ajuster les couleurs (reprises côté JS).
 */
class Situations
{
    /**
     * Couleur par situation, prise dans la charte graphique MDNI (bleu principal #1d71b8 + couleurs associées).
     * Couleurs de la charte non attribuées (trop claires sous des initiales blanches) : #f39b9a, #89cbc0, #72c7d6.
     * Le texte des mini-badges est assombri côté CSS (même teinte) pour rester lisible sur le fond clair.
     */
    public const COULEURS = [
        'MDNI' => '#1d71b8',
        'Étudiant' => '#44a1c6',
        'Bénévole' => '#54b265',
        'Porteur de projet' => '#797eb3',
        "Chef d'entreprise" => '#eb5b50',
        'Salarié' => '#25a1b1',
        'Particulier' => '#e680b2',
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
