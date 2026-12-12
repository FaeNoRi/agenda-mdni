<?php

namespace App\Services\Export\Sources;

use App\Models\PresenceDay;
use App\Services\Export\ExportDemande;
use App\Services\Export\Source;
use App\Support\NomsAdherents;
use Carbon\Carbon;

/** Nombre de venues par adhérent (et par mois si la colonne « Mois » est cochée). */
class FrequentationSource extends Source
{
    public function cle(): string
    {
        return 'frequentation';
    }

    public function label(): string
    {
        return 'Fréquentation';
    }

    public function description(): string
    {
        return 'Nombre de venues par adhérent et par mois';
    }

    public function unite(): string
    {
        return 'lignes';
    }

    public function pole(): string
    {
        return 'la';
    }

    public function personnel(): bool
    {
        return true;
    }

    public function filtres(): array
    {
        return [
            PresencesSource::filtreSituations(),
            self::select('venues_min', 'Venues minimum', 'Au moins 1 venue', [2 => 'Au moins 2 venues', 3 => 'Au moins 3 venues', 5 => 'Au moins 5 venues', 10 => 'Au moins 10 venues']),
        ];
    }

    public function colonnes(): array
    {
        return [
            'Général' => [
                'adherent' => ['Adhérent', true],
                'situation' => ['Situation', true],
                'mois' => ['Mois', true],
                'venues' => ['Nombre de venues', true],
                'derniere' => ['Dernière venue', true],
            ],
        ];
    }

    public function produire(ExportDemande $d): array
    {
        $parMois = in_array('mois', $d->colonnes, true);
        $minimum = (int) ($d->choix('venues_min') ?? 1);

        $groupes = PresencesSource::requete($d)->get()->groupBy(
            fn (PresenceDay $p) => $p->adherent_id.'|'.($parMois ? Carbon::parse($p->date)->format('Y-m') : '')
        );

        $lignes = $groupes->filter(fn ($g) => $g->count() >= $minimum)->map(function ($g) use ($d, $parMois) {
            $premier = $g->first();
            $derniere = $g->map(fn ($p) => Carbon::parse($p->date))->max();

            return [
                'tri' => NomsAdherents::cleTri($premier->nom_adh).'|'.$premier->adherent_id.'|'.Carbon::parse($premier->date)->format('Y-m'),
                'adherent' => $premier->nom_adh,
                'situation' => PresencesSource::libelleSituation($premier->situation_adh),
                'mois' => $parMois ? EvenementsSource::mois(Carbon::parse($premier->date)) : '',
                'venues' => $g->count(),
                'derniere' => $d->jour($derniere),
            ];
        })->sortBy('tri')->values()->map(function ($l) {
            unset($l['tri']);

            return $l;
        })->all();

        return ['lignes' => $lignes];
    }
}
