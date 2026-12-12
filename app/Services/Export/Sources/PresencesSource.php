<?php

namespace App\Services\Export\Sources;

use App\Models\Adherents;
use App\Models\PresenceDay;
use App\Services\Export\ExportDemande;
use App\Services\Export\Source;
use App\Support\Situations;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Chaque passage à l'accueil (une ligne par adhérent et par jour). */
class PresencesSource extends Source
{
    public function cle(): string
    {
        return 'presences';
    }

    public function label(): string
    {
        return 'Présences';
    }

    public function description(): string
    {
        return "Chaque passage à l'accueil, jour par jour";
    }

    public function unite(): string
    {
        return 'passages';
    }

    public function pole(): string
    {
        return 'la';
    }

    public function personnel(): bool
    {
        return true;
    }

    /** Situations proposées (l'équipe est décochée par défaut). */
    public static function optionsSituations(): array
    {
        $options = [];
        foreach (array_keys(Situations::COULEURS) as $situation) {
            $options[$situation] = self::libelleSituation($situation);
        }

        return $options;
    }

    public static function libelleSituation(?string $situation): string
    {
        return $situation === 'MDNI' ? 'Équipe MDNI' : (string) $situation;
    }

    public static function filtreSituations(): array
    {
        $options = self::optionsSituations();

        return self::chips('situations', 'Situation', $options, array_values(array_diff(array_keys($options), ['MDNI'])));
    }

    public function filtres(): array
    {
        return [
            self::filtreSituations(),
            self::select('adherent', 'Adhérent', 'Tous les adhérents', Adherents::query()->orderBy('nom_adh')->pluck('nom_adh', 'id')->all()),
        ];
    }

    public function colonnes(): array
    {
        return [
            'Général' => [
                'date' => ['Date', true],
                'adherent' => ['Adhérent', true],
                'situation' => ['Situation', true],
                'heure' => ["Heure d'arrivée", true],
                'source' => ['Source du pointage', false],
            ],
        ];
    }

    /** Situations décochées : on écarte celles-ci (une situation inconnue de la liste reste incluse). */
    public static function situationsEcartees(ExportDemande $d): array
    {
        return array_values(array_diff(array_keys(self::optionsSituations()), $d->cochees('situations')));
    }

    /** Présences de la période, adhérent joint. */
    public static function requete(ExportDemande $d): Builder
    {
        $q = PresenceDay::query()
            ->join('adherents', 'adherents.id', '=', 'presence_days.adherent_id')
            ->where('presence_days.date', '>=', $d->jourDebut())
            ->where('presence_days.date', '<', $d->jourFinExclu())
            ->select('presence_days.*', 'adherents.nom_adh as nom_adh', 'adherents.situation_adh as situation_adh')
            ->orderBy('presence_days.date')->orderBy('adherents.nom_adh');

        if ($ecartees = self::situationsEcartees($d)) {
            $q->whereNotIn('adherents.situation_adh', $ecartees);
        }
        if (($adherent = $d->choix('adherent')) !== null) {
            $q->where('presence_days.adherent_id', (int) $adherent);
        }

        return $q;
    }

    public function produire(ExportDemande $d): array
    {
        /** @var Collection<int, PresenceDay> $jours */
        $jours = self::requete($d)->get();

        $lignes = $jours->map(fn (PresenceDay $p) => [
            'date' => $d->jour(Carbon::parse($p->date)),
            'adherent' => $p->nom_adh,
            'situation' => self::libelleSituation($p->situation_adh),
            'heure' => $p->first_checkin_at ? $p->first_checkin_at->format('H:i') : '',
            'source' => (string) $p->source,
        ])->all();

        return ['lignes' => $lignes];
    }
}
