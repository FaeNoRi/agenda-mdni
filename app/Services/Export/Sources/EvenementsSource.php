<?php

namespace App\Services\Export\Sources;

use App\Models\Evenements;
use App\Models\User;
use App\Services\Export\ExportDemande;
use App\Services\Export\Source;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

class EvenementsSource extends Source
{
    public const TYPES = ['Atelier', 'Ateliers - Scolaires', 'FN-Atelier', 'FN-RDV', 'RDV', 'Permanence', 'Location', 'Réunion', 'Interne', 'Information', 'Exceptionnel', 'Fonctionnement'];

    public const PUBLICS = ['École Primaire', 'Collège', 'Lycée', 'Post-bac', 'CLSH', 'Grand Public', 'Autres'];

    public const ANNULES = ['Annule', 'Annulé'];

    public function cle(): string
    {
        return 'evenements';
    }

    public function label(): string
    {
        return 'Événements';
    }

    public function description(): string
    {
        return 'Dates, salles, animateurs, participants, facturation';
    }

    public function unite(): string
    {
        return 'événements';
    }

    public function pole(): string
    {
        return 'bord';
    }

    public function synthese(): bool
    {
        return true;
    }

    public function filtres(): array
    {
        return [
            self::chips('types', "Type d'événement", array_combine(self::TYPES, self::TYPES)),
            self::chips('publics', 'Type de public (ateliers)', array_combine(self::PUBLICS, self::PUBLICS)),
            self::select('animateur', 'Animateur', 'Tous les animateurs', User::query()->personnes()->orderBy('name')->pluck('name', 'id')->all()),
            self::chips('annules', 'Événements annulés', ['exclure' => 'Exclure les annulés'], null, true),
        ];
    }

    public function colonnes(): array
    {
        return [
            'Général' => [
                'date_debut' => ['Date de début', true],
                'date_fin' => ['Date de fin', true],
                'nom' => ["Nom de l'événement", true],
                'type' => ['Type', true],
                'type_public' => ['Type de public', true],
                'description' => ['Description', false],
                'commanditaire' => ['Commanditaire', true],
                'auteur' => ['Auteur', false],
            ],
            'Équipe et lieu' => [
                'animateurs' => ['Animateurs', true],
                'salles' => ['Salles', true],
                'materiels' => ['Matériels', false],
                'objets' => ['Objets à remettre', false],
            ],
            'Participation et facturation' => [
                'participants' => ['Participants', true],
                'devis' => ['Devis (n°)', false],
                'facture' => ['Facture (n°)', false],
                'reglement' => ['Règlement', false],
                'photos' => ['Photos à prendre', false],
            ],
        ];
    }

    /**
     * Requête commune aux sources « Événements » et « Bilan des ateliers ».
     *
     * @param  list<string>  $typesPossibles  types proposés par le filtre
     * @param  bool  $restreindreTypes  toujours limiter aux types cochés (même tous cochés)
     */
    public static function requete(ExportDemande $d, array $typesPossibles, bool $restreindreTypes, bool $exclureAnnules): Builder
    {
        $q = Evenements::query()
            ->where('date_heure_debut', '>=', $d->debutSql())
            ->where('date_heure_debut', '<=', $d->finSql());

        $types = $d->cochees('types');
        if ($restreindreTypes || array_diff($typesPossibles, $types)) {
            $q->where(function (Builder $w) use ($types, $exclureAnnules) {
                $w->whereIn('type_event', $types);
                if (!$exclureAnnules) {
                    $w->orWhereIn('type_event', self::ANNULES);
                }
            });
        }

        if ($exclureAnnules) {
            $q->whereNotIn('type_event', self::ANNULES);
        }

        $publics = $d->cochees('publics');
        if (array_diff(self::PUBLICS, $publics)) {
            // Le public ne concerne que les ateliers : les autres types ne sont pas écartés par ce filtre.
            $q->where(fn (Builder $w) => $w->whereNotIn('type_event', Source::TYPES_ATELIER)->orWhereIn('type_public', $publics));
        }

        if (($animateur = $d->choix('animateur')) !== null) {
            $q->whereHas('users', fn ($u) => $u->where('users.id', (int) $animateur));
        }

        return $q->orderBy('date_heure_debut')->orderBy('id');
    }

    public static function publicDe(Evenements $e): string
    {
        return in_array($e->type_event, Source::TYPES_ATELIER, true) ? (string) $e->type_public : '';
    }

    public static function typeDe(Evenements $e): string
    {
        return in_array($e->type_event, self::ANNULES, true) ? 'Annulé' : (string) $e->type_event;
    }

    /** Devis, facture, règlement : « Oui » suivi des précisions, « A faire », ou « Non » (aussi si rien n'est renseigné). */
    private static function etat(?string $etat, ?string ...$precisions): string
    {
        return $etat === 'Oui' ? implode(' ', array_filter(['Oui', ...$precisions], 'filled')) : ($etat ?: 'Non');
    }

    public static function mois(CarbonInterface $date): string
    {
        return ucfirst($date->copy()->locale('fr')->translatedFormat('F Y'));
    }

    public function produire(ExportDemande $d): array
    {
        $evenements = self::requete($d, self::TYPES, false, $d->coche('annules', 'exclure'))
            ->with(['users:id,name', 'salles:id,nom_salle', 'materiels:id,nom_mat', 'objets:id,nom_obj'])
            ->get();

        $lignes = $evenements->map(function (Evenements $e) use ($d) {
            return [
                'date_debut' => $d->dateHeure($e->date_heure_debut),
                'date_fin' => $d->dateHeure($e->date_heure_fin),
                'nom' => $e->nom_event,
                'type' => self::typeDe($e),
                'type_public' => self::publicDe($e),
                'description' => $e->desc_event === '...' ? '' : $e->desc_event,
                'commanditaire' => $e->commanditaire_event,
                'auteur' => $e->auteur,
                'animateurs' => $e->users->pluck('name')->join(', '),
                'salles' => $e->salles->pluck('nom_salle')->join(', '),
                'materiels' => $e->materiels->map(fn ($m) => $m->nom_mat.((int) $m->pivot->quantite > 1 ? ' ×'.$m->pivot->quantite : ''))->join(', '),
                'objets' => $e->objet === 'Oui' ? $e->objets->pluck('nom_obj')->join(', ') : '',
                'participants' => (int) $e->nbpart,
                'devis' => self::etat($e->devis, $e->numdevis),
                'facture' => self::etat($e->facture, $e->numfact),
                'reglement' => self::etat($e->reglement, $e->type_reglement, $e->num_reglement),
                'photos' => $e->prendre_photos ? 'Oui' : 'Non',
            ];
        })->all();

        return ['lignes' => $lignes, 'synthese' => $d->synthese ? $this->synthetiser($evenements) : null];
    }

    private function synthetiser($evenements): array
    {
        $parType = $evenements->groupBy(fn (Evenements $e) => self::typeDe($e))->map(fn ($g, $t) => [$t, $g->count(), (int) $g->sum('nbpart')])->sortKeys()->values()->all();
        $parMois = $evenements->groupBy(fn (Evenements $e) => $e->date_heure_debut->format('Y-m'))->sortKeys()
            ->map(fn ($g) => [self::mois($g->first()->date_heure_debut), $g->count(), (int) $g->sum('nbpart')])->values()->all();

        return ['titre' => 'Synthèse', 'blocs' => [
            ['titre' => 'Par type', 'entetes' => ['Type', 'Événements', 'Participants'], 'lignes' => $parType],
            ['titre' => 'Par mois', 'entetes' => ['Mois', 'Événements', 'Participants'], 'lignes' => $parMois],
        ]];
    }
}
