<?php

namespace App\Services\Export\Sources;

use App\Models\Evenements;
use App\Models\User;
use App\Services\Export\ExportDemande;
use App\Services\Export\Source;

/** Bilan des ateliers : événements regroupés selon les colonnes de regroupement cochées (mois, type, public, animateur). */
class AteliersSource extends Source
{
    public const TYPES = ['Atelier', 'Ateliers - Scolaires', 'FN-Atelier'];

    private const REGROUPEMENT = ['mois', 'type', 'type_public', 'animateur'];

    public function cle(): string
    {
        return 'ateliers';
    }

    public function label(): string
    {
        return 'Bilan des ateliers';
    }

    public function description(): string
    {
        return 'Ateliers et participants regroupés, prêt pour un rapport';
    }

    public function unite(): string
    {
        return 'lignes de bilan';
    }

    public function pole(): string
    {
        return 'bord';
    }

    public function filtres(): array
    {
        return [
            self::chips('types', "Type d'atelier", array_combine(self::TYPES, self::TYPES)),
            self::chips('publics', 'Type de public', array_combine(EvenementsSource::PUBLICS, EvenementsSource::PUBLICS)),
            self::select('animateur', 'Animateur', 'Tous les animateurs', User::query()->personnes()->orderBy('name')->pluck('name', 'id')->all()),
        ];
    }

    public function colonnes(): array
    {
        return [
            'Regroupement (une ligne par combinaison)' => [
                'mois' => ['Mois', true],
                'type' => ['Type', true],
                'type_public' => ['Type de public', true],
                'animateur' => ['Animateur', false],
            ],
            'Chiffres' => [
                'nb_ateliers' => ["Nombre d'ateliers", true],
                'participants' => ['Participants', true],
                'moyenne' => ['Moyenne par atelier', true],
                'heures' => ['Heures animées', false],
            ],
        ];
    }

    public function produire(ExportDemande $d): array
    {
        $evenements = EvenementsSource::requete($d, self::TYPES, true, true)->with('users:id,name')->get();
        $groupes = array_values(array_intersect(self::REGROUPEMENT, $d->colonnes));

        // Une ligne par événement et par animateur quand la colonne Animateur est demandée (un événement à deux
        // animateurs compte alors pour chacun) ; sinon une ligne par événement.
        $unites = collect();
        foreach ($evenements as $e) {
            $animateurs = in_array('animateur', $groupes, true)
                ? ($e->users->isNotEmpty() ? $e->users->map(fn ($u) => $u->id === 0 ? "Toute l'équipe" : $u->name)->all() : ['—'])
                : [''];
            foreach ($animateurs as $a) {
                $unites->push([$e, $a]);
            }
        }

        $cle = fn (array $u) => implode("\x01", array_map(fn ($g) => match ($g) {
            'mois' => $u[0]->date_heure_debut->format('Y-m'),
            'type' => $u[0]->type_event,
            'type_public' => EvenementsSource::publicDe($u[0]),
            'animateur' => $u[1],
        }, $groupes));

        $lignes = $unites->groupBy($cle)->sortKeys()->map(function ($g) use ($groupes) {
            /** @var Evenements $premier */
            $premier = $g->first()[0];
            $nb = $g->count();
            $part = (int) $g->sum(fn ($u) => (int) $u[0]->nbpart);
            $minutes = $g->sum(function ($u) {
                $e = $u[0];
                if ($e->estJourneeEntiere()) {
                    return 0;
                }
                $m = $e->date_heure_debut->diffInMinutes($e->date_heure_fin, false);

                return $m > 0 && $m <= 12 * 60 ? $m : 0;
            });

            return [
                'mois' => in_array('mois', $groupes, true) ? EvenementsSource::mois($premier->date_heure_debut) : '',
                'type' => in_array('type', $groupes, true) ? $premier->type_event : '',
                'type_public' => in_array('type_public', $groupes, true) ? (EvenementsSource::publicDe($premier) ?: '—') : '',
                'animateur' => in_array('animateur', $groupes, true) ? $g->first()[1] : '',
                'nb_ateliers' => $nb,
                'participants' => $part,
                'moyenne' => $nb ? round($part / $nb, 1) : 0,
                'heures' => round($minutes / 60, 1),
            ];
        })->values()->all();

        return ['lignes' => $lignes];
    }
}
