<?php

namespace App\Services\Export\Sources;

use App\Enums\TacheStatut;
use App\Models\Projet;
use App\Models\Tache;
use App\Models\User;
use App\Services\Export\ExportDemande;
use App\Services\Export\Source;

/** Tâches des projets, sur leur échéance. Réservé aux utilisateurs qui ont accès au module Projets & tâches. */
class ProjetsSource extends Source
{
    public function cle(): string
    {
        return 'projets';
    }

    public function label(): string
    {
        return 'Projets et tâches';
    }

    public function description(): string
    {
        return 'Avancement, responsables et échéances';
    }

    public function unite(): string
    {
        return 'tâches';
    }

    public function pole(): string
    {
        return 'bord';
    }

    public function autorisee(User $user): bool
    {
        return $user->accedeProjetsTaches();
    }

    public function filtres(): array
    {
        $etats = [];
        foreach (TacheStatut::cases() as $statut) {
            $etats[$statut->value] = $statut->label();
        }

        return [
            self::select('projet', 'Projet', 'Tous les projets', Projet::query()->orderBy('nom')->pluck('nom', 'id')->all()),
            self::chips('etat', 'État', $etats),
        ];
    }

    public function colonnes(): array
    {
        return [
            'Général' => [
                'projet' => ['Projet', true],
                'tache' => ['Tâche', true],
                'responsables' => ['Responsables', true],
                'echeance' => ['Échéance', true],
                'etat' => ['État', true],
                'details' => ['Détails', false],
            ],
        ];
    }

    public function produire(ExportDemande $d): array
    {
        $q = Tache::query()->with(['projet:id,nom', 'responsables:id,name'])
            // taches.date_limite est obligatoire : toute tâche a une échéance, la période porte dessus.
            ->where('date_limite', '>=', $d->jourDebut())->where('date_limite', '<', $d->jourFinExclu())
            ->orderBy('date_limite')->orderBy('id');

        if (($projet = $d->choix('projet')) !== null) {
            $q->where('projet_id', (int) $projet);
        }

        $etats = $d->cochees('etat');
        if (array_diff(array_map(fn ($s) => $s->value, TacheStatut::cases()), $etats)) {
            $q->whereIn('statut', $etats);
        }

        $lignes = $q->get()->map(fn (Tache $t) => [
            'projet' => $t->projet?->nom ?? '',
            'tache' => $t->titre,
            'responsables' => $t->responsables->pluck('name')->join(', '),
            'echeance' => $d->jour($t->date_limite),
            'etat' => $t->statut->label(),
            'details' => (string) $t->details,
        ])->all();

        return ['lignes' => $lignes];
    }
}
