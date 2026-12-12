<?php

namespace App\Services\Export;

use Carbon\CarbonInterface;

/**
 * Demande d'export déjà validée et normalisée (voir ExportRegistre::normaliser()) :
 * toutes les valeurs ont été vérifiées contre les listes blanches de la source.
 */
class ExportDemande
{
    /**
     * @param  array{id: string, label: string, debut: \Carbon\CarbonImmutable, fin: \Carbon\CarbonImmutable, texte: string}  $periode
     * @param  array<string, array<int, string>|string|null>  $filtres  chips : liste des valeurs cochées ; select : valeur ou null
     * @param  list<string>  $colonnes
     */
    public function __construct(
        public readonly Source $source,
        public readonly array $periode,
        public readonly array $filtres,
        public readonly array $colonnes,
        public readonly string $format,
        public readonly bool $synthese,
        public readonly bool $datesFr,
    ) {
    }

    /** Valeur cochée dans un filtre à pastilles. */
    public function coche(string $filtre, string $valeur): bool
    {
        return in_array($valeur, (array) ($this->filtres[$filtre] ?? []), true);
    }

    /** @return list<string> */
    public function cochees(string $filtre): array
    {
        return array_values((array) ($this->filtres[$filtre] ?? []));
    }

    /** Valeur d'une liste déroulante (null = « tous »). */
    public function choix(string $filtre): ?string
    {
        $v = $this->filtres[$filtre] ?? null;

        return is_string($v) && $v !== '' ? $v : null;
    }

    /** Bornes « Y-m-d H:i:s » pour comparer à une colonne datetime (portable MySQL / SQLite). */
    public function debutSql(): string
    {
        return $this->periode['debut']->format('Y-m-d H:i:s');
    }

    public function finSql(): string
    {
        return $this->periode['fin']->format('Y-m-d H:i:s');
    }

    /** Bornes « Y-m-d » pour une colonne date : comparer avec >= début et < lendemain de la fin (stockage « date » ou « date 00:00:00 »). */
    public function jourDebut(): string
    {
        return $this->periode['debut']->toDateString();
    }

    public function jourFinExclu(): string
    {
        return $this->periode['fin']->addDay()->toDateString();
    }

    /**
     * Paramètres à conserver (modèle, historique). $figee : la période relative est remplacée par ses dates du jour
     * (« Refaire » refait exactement le même export).
     */
    public function spec(bool $figee = false): array
    {
        $relative = !$figee && $this->periode['id'] !== 'perso';

        return [
            'source' => $this->source->cle(),
            'periode' => $relative ? $this->periode['id'] : 'perso',
            'du' => $relative ? null : $this->periode['debut']->toDateString(),
            'au' => $relative ? null : $this->periode['fin']->toDateString(),
            'filtres' => $this->filtres,
            'colonnes' => $this->colonnes,
            'format' => $this->format,
            'synthese' => $this->synthese,
            'dates_fr' => $this->datesFr,
        ];
    }

    public function jour(?CarbonInterface $date): string
    {
        if (!$date) {
            return '';
        }

        return $date->format($this->datesFr ? 'd/m/Y' : 'Y-m-d');
    }

    public function dateHeure(?CarbonInterface $date): string
    {
        if (!$date) {
            return '';
        }

        return $date->format($this->datesFr ? 'd/m/Y H:i' : 'Y-m-d H:i');
    }
}
