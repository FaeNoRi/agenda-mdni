<?php

namespace App\Services\Export\Sources;

use App\Models\Adherents;
use App\Services\Export\ExportDemande;
use App\Services\Export\Source;
use App\Support\NomsAdherents;

/** Liste des adhérents (la période ne s'applique pas : c'est l'état actuel du fichier). */
class AdherentsSource extends Source
{
    public function cle(): string
    {
        return 'adherents';
    }

    public function label(): string
    {
        return 'Adhérents';
    }

    public function description(): string
    {
        return "Liste, situation, date d'adhésion, CGU";
    }

    public function unite(): string
    {
        return 'adhérents';
    }

    public function pole(): string
    {
        return 'la';
    }

    public function personnel(): bool
    {
        return true;
    }

    public function periodeApplicable(): bool
    {
        return false;
    }

    public function filtres(): array
    {
        return [
            PresencesSource::filtreSituations(),
            self::chips('cgu', 'CGU', ['signees' => 'CGU signées', 'non_signees' => 'CGU non signées']),
        ];
    }

    public function colonnes(): array
    {
        return [
            'Général' => [
                'nom' => ['Nom', true],
                'situation' => ['Situation', true],
                'adhesion' => ["Date d'adhésion", true],
                'cgu' => ['CGU signées', true],
                'reglement' => ['Règlement signé', false],
                'present' => ["Présent aujourd'hui", false],
            ],
        ];
    }

    public function produire(ExportDemande $d): array
    {
        $q = Adherents::query();

        if ($ecartees = PresencesSource::situationsEcartees($d)) {
            $q->whereNotIn('situation_adh', $ecartees);
        }

        $cgu = $d->cochees('cgu');
        if (!in_array('signees', $cgu, true)) {
            $q->where('isCGU', false);
        }
        if (!in_array('non_signees', $cgu, true)) {
            $q->where('isCGU', true);
        }

        $lignes = $q->get()->sortBy(fn (Adherents $a) => NomsAdherents::cleTri($a->nom_adh).'|'.$a->id)->values()
            ->map(fn (Adherents $a) => [
                'nom' => $a->nom_adh,
                'situation' => PresencesSource::libelleSituation($a->situation_adh),
                'adhesion' => $d->jour($a->date_adh),
                'cgu' => $a->isCGU ? 'Oui' : 'Non',
                'reglement' => $a->isSigned ? 'Oui' : 'Non',
                'present' => $a->isPresent ? 'Oui' : 'Non',
            ])->all();

        return ['lignes' => $lignes];
    }
}
