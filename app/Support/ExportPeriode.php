<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * Périodes proposées par la page Exporter. Calcul côté serveur, fuseau Europe/Paris.
 * Une période est toujours bornée par deux jours inclus (début 00:00:00, fin 23:59:59).
 */
class ExportPeriode
{
    public const FUSEAU = 'Europe/Paris';

    public const IDS = ['semaine', 'mois', 'mois_prec', 'trimestre', 'scolaire', 'civile', 'perso'];

    /**
     * @return array{id: string, label: string, debut: CarbonImmutable, fin: CarbonImmutable, texte: string}
     */
    public static function resoudre(string $id, ?string $du = null, ?string $au = null, ?CarbonImmutable $maintenant = null): array
    {
        $now = ($maintenant ?? CarbonImmutable::now(self::FUSEAU))->setTimezone(self::FUSEAU);

        switch ($id) {
            case 'semaine':
                $debut = $now->startOfWeek(CarbonImmutable::MONDAY);
                $fin = $now->endOfWeek(CarbonImmutable::SUNDAY);
                $label = 'Cette semaine';
                break;
            case 'mois':
                $debut = $now->startOfMonth();
                $fin = $now->endOfMonth();
                $label = 'Ce mois-ci';
                break;
            case 'mois_prec':
                $debut = $now->startOfMonth()->subMonthNoOverflow();
                $fin = $debut->endOfMonth();
                $label = 'Mois précédent';
                break;
            case 'trimestre':
                $debut = $now->firstOfQuarter()->startOfDay();
                $fin = $now->lastOfQuarter()->endOfDay();
                $label = 'Trimestre en cours';
                break;
            case 'scolaire':
                $anneeDebut = $now->month >= 9 ? $now->year : $now->year - 1;
                $debut = $now->setDate($anneeDebut, 9, 1)->startOfDay();
                $fin = $now->setDate($anneeDebut + 1, 8, 31)->endOfDay();
                $label = 'Année scolaire '.$anneeDebut.'-'.($anneeDebut + 1);
                break;
            case 'civile':
                $debut = $now->setDate($now->year, 1, 1)->startOfDay();
                $fin = $now->setDate($now->year, 12, 31)->endOfDay();
                $label = 'Année '.$now->year;
                break;
            case 'perso':
                $debut = self::date($du);
                $fin = self::date($au);
                if (!$debut || !$fin || $fin->lt($debut)) {
                    throw new InvalidArgumentException('Dates personnalisées invalides.');
                }
                $debut = $debut->startOfDay();
                $fin = $fin->endOfDay();
                $label = 'Dates personnalisées';
                break;
            default:
                throw new InvalidArgumentException('Période inconnue.');
        }

        return ['id' => $id, 'label' => $label, 'debut' => $debut, 'fin' => $fin, 'texte' => self::texte($debut, $fin)];
    }

    /** « du 01/11 au 30/11/2026 » ; l'année figure aux deux dates quand la période en chevauche deux. */
    public static function texte(CarbonImmutable $debut, CarbonImmutable $fin): string
    {
        if ($debut->year === $fin->year) {
            return 'du '.$debut->format('d/m').' au '.$fin->format('d/m/Y');
        }

        return 'du '.$debut->format('d/m/Y').' au '.$fin->format('d/m/Y');
    }

    /** Libellés et textes de toutes les périodes (pour les pastilles de la page). */
    public static function catalogue(?CarbonImmutable $maintenant = null): array
    {
        $now = $maintenant ?? CarbonImmutable::now(self::FUSEAU);
        $liste = [];

        foreach (self::IDS as $id) {
            if ($id === 'perso') {
                $liste[] = ['id' => 'perso', 'label' => 'Dates personnalisées…', 'texte' => ''];

                continue;
            }
            $p = self::resoudre($id, null, null, $now);
            $liste[] = ['id' => $id, 'label' => $p['label'], 'texte' => $p['texte']];
        }

        return $liste;
    }

    private static function date(?string $valeur): ?CarbonImmutable
    {
        if (!$valeur || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $valeur)) {
            return null;
        }

        try {
            return CarbonImmutable::createFromFormat('!Y-m-d', $valeur, self::FUSEAU) ?: null;
        } catch (\Throwable) {
            return null;
        }
    }
}
