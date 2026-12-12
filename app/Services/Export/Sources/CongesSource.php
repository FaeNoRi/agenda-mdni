<?php

namespace App\Services\Export\Sources;

use App\Models\ChangementHoraire;
use App\Models\Conge;
use App\Models\User;
use App\Services\Export\ExportDemande;
use App\Services\Export\Source;
use Carbon\Carbon;

class CongesSource extends Source
{
    public function cle(): string
    {
        return 'conges';
    }

    public function label(): string
    {
        return 'Congés et horaires';
    }

    public function description(): string
    {
        return "Absences et changements d'horaires de l'équipe";
    }

    public function unite(): string
    {
        return 'lignes';
    }

    public function pole(): string
    {
        return 'bord';
    }

    public function filtres(): array
    {
        return [
            self::select('personne', 'Personne', "Toute l'équipe", User::query()->personnes()->orderBy('name')->pluck('name', 'id')->all()),
            self::chips('inclure', 'Inclure', ['conges' => 'Congés', 'horaires' => "Changements d'horaires"]),
        ];
    }

    public function colonnes(): array
    {
        return [
            'Général' => [
                'personne' => ['Personne', true],
                'type' => ['Type', true],
                'du' => ['Du', true],
                'au' => ['Au', true],
                'jours' => ['Nombre de jours', true],
                'detail' => ['Détail', false],
            ],
        ];
    }

    /** Jours du congé compris dans la période exportée (les dates Du et Au restent celles du congé). */
    private function joursDansPeriode(Carbon $debut, Carbon $fin, ExportDemande $d): int
    {
        $a = $debut->copy()->startOfDay()->max(Carbon::parse($d->periode['debut'])->startOfDay());
        $b = $fin->copy()->startOfDay()->min(Carbon::parse($d->periode['fin'])->startOfDay());

        return $b->lt($a) ? 0 : (int) round($a->diffInDays($b)) + 1;
    }

    public function produire(ExportDemande $d): array
    {
        $personne = $d->choix('personne');
        $lignes = [];

        if ($d->coche('inclure', 'conges')) {
            $q = Conge::query()->with('user:id,name')
                ->where('start', '<=', $d->finSql())
                ->where('end', '>=', $d->debutSql())
                ->orderBy('start');
            if ($personne !== null) {
                $q->where('user_id', (int) $personne);
            }

            foreach ($q->get() as $c) {
                $debut = Carbon::parse($c->start);
                $fin = Carbon::parse($c->end);
                $entiere = $c->estJourneeEntiere();
                $lignes[] = [
                    'tri' => $debut->format('Y-m-d H:i'),
                    'personne' => $c->user?->name ?? '',
                    'type' => 'Congé',
                    'du' => $entiere ? $d->jour($debut) : $d->dateHeure($debut),
                    'au' => $entiere ? $d->jour($fin) : $d->dateHeure($fin),
                    'jours' => $this->joursDansPeriode($debut, $fin, $d),
                    'detail' => '',
                ];
            }
        }

        if ($d->coche('inclure', 'horaires')) {
            $q = ChangementHoraire::query()->with('user:id,name')
                ->where('new_start', '>=', $d->debutSql())
                ->where('new_start', '<=', $d->finSql())
                ->orderBy('new_start');
            if ($personne !== null) {
                $q->where('user_id', (int) $personne);
            }

            foreach ($q->get() as $h) {
                $debut = Carbon::parse($h->new_start);
                $fin = Carbon::parse($h->new_end);
                $nouveau = $d->dateHeure($debut).' → '.$d->dateHeure($fin);
                $detail = match ($h->type_chgmt) {
                    'add' => 'Ajout : '.$nouveau,
                    'change' => 'Avant : '.$d->dateHeure(Carbon::parse($h->old_start)).' → '.$d->dateHeure(Carbon::parse($h->old_end)).' ; après : '.$nouveau,
                    default => $h->type_chgmt.' : '.$nouveau,
                };
                $lignes[] = [
                    'tri' => $debut->format('Y-m-d H:i'),
                    'personne' => $h->user?->name ?? '',
                    'type' => "Changement d'horaire",
                    'du' => $d->dateHeure($debut),
                    'au' => $d->dateHeure($fin),
                    'jours' => '',
                    'detail' => $detail,
                ];
            }
        }

        usort($lignes, fn ($a, $b) => [$a['tri'], $a['personne']] <=> [$b['tri'], $b['personne']]);

        return ['lignes' => array_map(function ($l) {
            unset($l['tri']);

            return $l;
        }, $lignes)];
    }
}
