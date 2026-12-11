<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\Evenements;
use App\Models\EvenementSerie;
use App\Models\Salles;
use App\Models\User;
use App\Models\Materiels;
use App\Models\Objets;
use App\Models\Conge;
use App\Models\ChangementHoraire;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Services\NotificationsEvenements;
use App\Services\SendEventEmailService;

class EvenementController extends Controller
{

    private const EVENT_TYPE_COLORS = [
        'RDV'          => 'warning',
        'Location'     => 'danger',
        'Permanence'   => 'danger',
        'Atelier'      => 'success',
        'Ateliers - Scolaires' => 'success',
        'Interne'      => 'warning',
        'Information'  => 'secondary',
        'Réunion'      => 'warning',
        'Exceptionnel' => 'danger',
        'FN-RDV'       => 'info',
        'FN-Atelier'   => 'info',
        'Annulé'       => 'dark',
        'Fonctionnement' => 'purple',
    ];

    private function normalizeEventType(?string $type): string
    {
        $type = trim((string) $type);

        return match ($type) {
            'Annule' => 'Annulé',
            default => $type,
        };
    }

    private function typeColorName(?string $type): string
    {
        $type = $this->normalizeEventType($type);

        return self::EVENT_TYPE_COLORS[$type] ?? 'secondary';
    }

    private function typeColorHex(?string $type): string
    {
        return match ($this->typeColorName($type)) {
            'primary'   => '#206bc4',
            'secondary' => '#667382',
            'success'   => '#2fb344',
            'info'      => '#4299e1',
            'warning'   => '#f76707',
            'danger'    => '#d63939',
            'dark'      => '#182433',
            'purple'    => '#ae3ec9',
            default     => '#667382',
        };
    }

    private function typeColorLightHex(?string $type): string
    {
        return match ($this->typeColorName($type)) {
            'primary'   => '#dbeafe',
            'secondary' => '#e5e7eb',
            'success'   => '#dcfce7',
            'info'      => '#dff2ff',
            'warning'   => '#ffedd5',
            'danger'    => '#fee2e2',
            'dark'      => '#d1d5db',
            'purple'    => '#f3e1f9',
            default     => '#e5e7eb',
        };
    }

    private function applyEventColors(Evenements $event): Evenements
    {
        $event->setAttribute('type_color', $this->typeColorName($event->type_event));
        $event->setAttribute('type_color_hex', $this->typeColorHex($event->type_event));

        return $event;
    }

    private function applyEventColorsToCollection($events)
    {
        return $events->each(function (Evenements $event) {
            $this->applyEventColors($event);
        });
    }

    private function formatHoraireNotification(ChangementHoraire $c): array
    {
        try {
            $newStart = Carbon::parse($c->new_start);
            $newEnd   = Carbon::parse($c->new_end);

            if ($c->type_chgmt === 'add') {
                $newSameDay = $newStart->isSameDay($newEnd);

                $summary = $newSameDay
                    ? 'Le <strong>' . $newStart->translatedFormat('d F Y') . '</strong>, de <strong>'
                        . $newStart->format('H:i') . '</strong> à <strong>' . $newEnd->format('H:i') . '</strong>'
                    : 'Du <strong>' . $newStart->translatedFormat('d F Y \à H:i') . '</strong> au <strong>'
                        . $newEnd->translatedFormat('d F Y \à H:i') . '</strong>';

                $badge = 'Ajout';
                $dates = $this->dateRangeArray($newStart, $newEnd);

            } elseif ($c->type_chgmt === 'change') {
                $oldStart = Carbon::parse($c->old_start);
                $oldEnd   = Carbon::parse($c->old_end);

                $oldSameDay = $oldStart->isSameDay($oldEnd);
                $newSameDay = $newStart->isSameDay($newEnd);

                if ($oldSameDay && $newSameDay) {
                    // Cas le plus fréquent : on ne met en gras que ce qui change réellement
                    $dateChanged = !$oldStart->isSameDay($newStart);
                    $timeChanged = $oldStart->format('H:i') !== $newStart->format('H:i')
                        || $oldEnd->format('H:i') !== $newEnd->format('H:i');

                    $wrap = fn (string $text, bool $bold) => $bold ? "<strong>{$text}</strong>" : $text;

                    $avantDate = $wrap($oldStart->translatedFormat('d F Y'), $dateChanged);
                    $apresDate = $wrap($newStart->translatedFormat('d F Y'), $dateChanged);

                    $avantHeures = $wrap($oldStart->format('H:i'), $timeChanged) . ' à ' . $wrap($oldEnd->format('H:i'), $timeChanged);
                    $apresHeures = $wrap($newStart->format('H:i'), $timeChanged) . ' à ' . $wrap($newEnd->format('H:i'), $timeChanged);

                    $summary = '<em>Avant</em> : Le ' . $avantDate . ', de ' . $avantHeures
                        . '<br><em>Après</em> : Le ' . $apresDate . ', de ' . $apresHeures;

                } else {
                    // Changement chevauchant plusieurs jours : bloc entier en gras,
                    // pas de distinction fine (voir note dans le message).
                    $formatPeriod = function (Carbon $s, Carbon $e): string {
                        return $s->isSameDay($e)
                            ? $s->translatedFormat('d F Y') . ', de ' . $s->format('H:i') . ' à ' . $e->format('H:i')
                            : 'du ' . $s->translatedFormat('d F Y \à H:i') . ' au ' . $e->translatedFormat('d F Y \à H:i');
                    };

                    $summary = '<em>Avant</em> : <strong>' . $formatPeriod($oldStart, $oldEnd) . '</strong>'
                        . '<br><em>Après</em> : <strong>' . $formatPeriod($newStart, $newEnd) . '</strong>';
                }

                $badge = 'Changement';
                $dates = array_values(array_unique(array_merge(
                    $this->dateRangeArray($oldStart, $oldEnd),
                    $this->dateRangeArray($newStart, $newEnd)
                )));

            } else {
                $summary = 'Le <strong>' . $newStart->translatedFormat('d F Y \à H:i') . '</strong>';
                $badge   = 'Inconnu';
                $dates   = [$newStart->toDateString()];
            }
        } catch (\Exception $e) {
            $summary = 'Dates invalides';
            $badge   = 'Erreur';
            $dates   = [];
        }

        return [
            'type'        => 'horaire',
            'user_id'     => $c->user_id ?? $c->user?->id,
            'user_name'   => $c->user->name ?? 'Utilisateur inconnu',
            'badge_label' => $badge,
            'summary'     => $summary,
            'dates'       => $dates,
        ];
    }

    private function formatCongeNotification(Conge $c): array
    {
        try {
            $start = Carbon::parse($c->start);
            $end   = Carbon::parse($c->end);

            $sameDay = $start->isSameDay($end);
            $fullDay = $start->format('H:i') === '00:00' && $end->format('H:i') === '00:00';

            if ($sameDay && $fullDay) {
                // Le 21 juillet 2026 — Journée entière
                $summary = 'Le <strong>' . $start->translatedFormat('d F Y') . '</strong> — <em>Journée entière</em>';

            } elseif (!$sameDay && $fullDay) {
                // Du 21 juillet au 23 juillet 2026 — Journée entière
                $summary = 'Du <strong>' . $start->translatedFormat('d F') . '</strong> au <strong>'
                    . $end->translatedFormat('d F Y') . '</strong> — <em>Journée entière</em>';

            } elseif ($sameDay && !$fullDay) {
                // Le 21 juillet 2026, de 09:00 à 12:00 — Demi-journée
                $summary = 'Le <strong>' . $start->translatedFormat('d F Y') . '</strong>, de <strong>'
                    . $start->format('H:i') . '</strong> à <strong>' . $end->format('H:i')
                    . '</strong> — <em>Demi-journée</em>';

            } else {
                // Cas non couvert par vos 3 règles : plusieurs jours avec horaires
                // précis (ex: du 21/07 14:00 au 23/07 10:00). Voir remarque à ce sujet.
                $summary = 'Du <strong>' . $start->translatedFormat('d F Y \à H:i') . '</strong> au <strong>'
                    . $end->translatedFormat('d F Y \à H:i') . '</strong>';
            }

            // Jours couverts (fin effective exclusive : journées entières incluses jusqu'à la date de fin).
            $dates = $this->dateRangeArray($start, $c->finEffective()->subSecond()->max($start));
            $conflicts = $this->congeConflicts($c);
        } catch (\Exception $e) {
            $summary = 'Dates inconnues';
            $dates   = [];
            $conflicts = [];
        }

        return [
            'type'        => 'conge',
            'user_id'     => $c->user_id ?? $c->user?->id,
            'user_name'   => $c->user->name ?? 'Utilisateur inconnu',
            'badge_label' => 'Congé',
            'summary'     => $summary,
            'dates'       => $dates,
            'start'       => $c->start,
            'end'         => $c->end,
            // Événements en conflit, par jour : [ 'Y-m-d' => [ ['nom' => …, 'horaire' => …], … ] ].
            'conflicts'   => $conflicts,
        ];
    }

    /**
     * Événements auxquels la personne en congé est affectée nommément et dont les horaires
     * chevauchent réellement le congé, regroupés par jour de chevauchement.
     *
     * Calculé sur tous les événements (et non sur les seules cartes affichées) : un filtre
     * du tableau de bord (type, salle, pastilles…) ne doit ni masquer ni inventer un conflit.
     * Les événements annulés, ceux de type « Fonctionnement » et ceux de « Toute l'équipe » (id 0) sont ignorés.
     */
    private function congeConflicts(Conge $c): array
    {
        if (!$c->user_id) {
            return [];
        }

        // Journées entières (début et fin à 00:00) : la date de fin est incluse.
        $start = $c->debutEffectif();
        $end   = $c->finEffective();

        $conflicts = [];

        // (événements « Journée entière » : 00:00 → 00:00, date de fin incluse, voir Evenements::finEffective)
        Evenements::whereNotIn('type_event', Evenements::TYPES_SANS_CONFLIT)
            ->candidatsPour($start, $end)
            ->whereHas('users', fn ($q) => $q->where('users.id', $c->user_id))
            ->orderBy('date_heure_debut')
            ->get(['id', 'nom_event', 'date_heure_debut', 'date_heure_fin'])
            ->filter(fn (Evenements $e) => $e->chevauche($start, $end))
            ->each(function (Evenements $e) use ($start, $end, &$conflicts) {
                $evStart = $e->date_heure_debut;
                $evEnd   = $e->finEffective();

                $horaire = match (true) {
                    $e->estJourneeEntiere() && $evStart->isSameDay($e->date_heure_fin) => 'journée entière',
                    $e->estJourneeEntiere() => 'du ' . $evStart->format('d/m') . ' au ' . $e->date_heure_fin->format('d/m'),
                    $evStart->isSameDay($evEnd) => $evStart->format('H:i') . '–' . $evEnd->format('H:i'),
                    default => $evStart->format('d/m H:i') . ' – ' . $evEnd->format('d/m H:i'),
                };

                // Jours réellement concernés par le chevauchement (fin exclusive).
                // (max/min renvoient l'une des deux instances : on copie avant de modifier.)
                $overlapStart = $evStart->max($start)->copy();
                $overlapEnd   = $evEnd->min($end)->copy()->subSecond();

                foreach ($this->dateRangeArray($overlapStart, $overlapEnd) as $day) {
                    $conflicts[$day][] = ['nom' => $e->nom_event, 'horaire' => $horaire];
                }
            });

        return $conflicts;
    }

    private function buildNotifications($changementsHoraires, $conges)
    {
        $notifications = collect();

        foreach ($changementsHoraires as $c) {
            $notifications->push($this->formatHoraireNotification($c));
        }

        foreach ($conges as $c) {
            $notifications->push($this->formatCongeNotification($c));
        }

        return $notifications
            ->sortBy('sort_date')
            ->values()
            // sort_date ne sert qu'au tri, inutile côté vue / JSON
            ->map(fn ($n) => collect($n)->except('sort_date')->toArray());
    }

    private function notificationsForDateRange(string $from, string $to)
    {
        $fromDate = Carbon::parse($from)->startOfDay();
        $toDate   = Carbon::parse($to)->endOfDay();

        $changements = ChangementHoraire::with('user')->get()->filter(function ($c) use ($fromDate, $toDate) {
            $newOverlap = Carbon::parse($c->new_start)->lte($toDate) && Carbon::parse($c->new_end)->gte($fromDate);

            $oldOverlap = $c->old_start && $c->old_end
                && Carbon::parse($c->old_start)->lte($toDate)
                && Carbon::parse($c->old_end)->gte($fromDate);

            return $newOverlap || $oldOverlap;
        });

        $conges = Conge::with('user')->get()->filter(function ($c) use ($fromDate, $toDate) {
            return Carbon::parse($c->start)->lte($toDate) && Carbon::parse($c->end)->gte($fromDate);
        });

        $notifications = collect();

        foreach ($changements as $c) {
            $notifications->push($this->formatHoraireNotification($c));
        }

        foreach ($conges as $c) {
            $notifications->push($this->formatCongeNotification($c));
        }

        return $notifications->values();
    }

    private function dateRangeArray(Carbon $start, Carbon $end): array
    {
        $days = [];
        $cursor = $start->copy()->startOfDay();
        $endDay = $end->copy()->startOfDay();

        while ($cursor->lte($endDay)) {
            $days[] = $cursor->toDateString();
            $cursor->addDay();
        }

        return $days;
    }

    public function index()
    {
        $evenements = Evenements::with(['users', 'salles', 'materiels', 'objets'])->orderByDesc('id')->get();
        return view('evenements.index', compact('evenements'));
    }

    public function show($id)
    {
        abort(404); // temporairement, on empêche tout accès direct
    }

    public function create()
    {
        $debut = now(); // ou une date par défaut
        $fin = now()->addHours(2);

        $animateurs = collect();
        $salles = collect();
        $materiels = collect();
        $objets = collect();

        $formData = [
            'nom_event' => '',
            'commanditaire_event' => '',
            'nbpart' => 0,
            'type_event' => '',
            'type_public' => 'Autres',
            'desc_event' => '',
            'devis' => 'Non',
            'numdevis' => '',
            'facture' => 'Non',
            'numfact' => '',
            'reglement' => 'Non',
            'type_reglement' => '',
            'num_reglement' => '',
            'objet' => 'Non',
            'prendre_photos' => false,
            'date_heure_debut' => $debut->format('Y-m-d\TH:i'),
            'date_heure_fin'   => $fin->format('Y-m-d\TH:i'),
            ...$this->champsDateEtRecurrence(null),

            'animateurs' => $animateurs->pluck('id')->toArray() ?: [],

            'salles' => $salles->map(fn($s) => [
                'id' => $s->id
            ])->toArray(),

            'materiels' => $materiels->map(fn($m) => [
                'id' => $m->id,
                'quantite' => $m->pivot->quantite
            ])->toArray(),

            'objets' => $objets->map(fn($o) => [
                'id' => $o->id,
                'etat' => $o->pivot->etat
            ])->toArray(),
        ];

        return view('evenements._form', [
            'route' => route('evenements.store'),
            'evenement' => null,
            'users' => User::orderByRaw('id = 16 desc')->orderBy('is_equipe')->orderBy('name')->get()
            ->groupBy(function ($user) {
                return $user->is_equipe ? 'Équipe' : 'Autres';
            }),
            'salles' => Salles::orderByRaw('id = 0 desc')->orderBy('type_salle')->orderBy('nom_salle')->get()->groupBy('type_salle'),
            'materiels' => Materiels::orderBy('nom_mat')->get(),
            'objets' => Objets::orderBy('nom_obj')->get(),
            'formData' => $formData,
        ]);

    }

    /** Validation commune à la création et à la modification, + valeurs normalisées. */
    private function validateEvent(Request $request): array
    {
        $data = $request->validate([
            'nom_event' => 'required|string|max:255',
            'commanditaire_event' => 'nullable|string',
            'nbpart' => 'nullable|integer',
            'type_event' => 'required|string',
            'type_public' => 'nullable|string',
            'devis' => 'nullable|in:Oui,Non,A faire',
            'numdevis' => 'nullable|string',
            'facture' => 'nullable|in:Oui,Non,A faire',
            'numfact' => 'nullable|string',
            'reglement' => 'nullable|in:Oui,Non,A faire',
            'type_reglement' => 'nullable|string',
            'num_reglement' => 'nullable|string',
            'desc_event' => 'nullable|string',
            'date_heure_debut' => 'required|date_format:Y-m-d\TH:i',
            'date_heure_fin'   => 'required|date_format:Y-m-d\TH:i|after_or_equal:date_heure_debut',
            'objet' => 'nullable|in:Oui,Non,A faire',
            'prendre_photos' => 'nullable|boolean',
            'users' => 'nullable|array',
            'users.*' => 'nullable|integer',
            'salles' => 'nullable|array',
            'salles.*' => 'nullable|integer',
            'materiels' => 'nullable|array',
            'materiels.*' => 'nullable|integer',
            'quantites' => 'nullable|array',
            'quantites.*' => 'nullable|integer|min:1',
            'objets' => 'nullable|array',
            'objets.*' => 'nullable|integer',
            'etat' => 'nullable|array',
            'etat.*' => 'nullable|in:A faire,Fait',
            'journee_entiere' => 'nullable|boolean',
            'recurrent' => 'nullable|boolean',
            'frequence' => 'nullable|required_if:recurrent,1|in:' . implode(',', array_keys(EvenementSerie::FREQUENCES)),
            'recurrence_fin' => 'nullable|required_if:recurrent,1|date_format:Y-m-d|after:date_heure_debut',
            'portee' => 'nullable|in:occurrence,suivantes',
        ], [
            'frequence.required_if' => 'Choisissez la fréquence de la récurrence.',
            'recurrence_fin.required_if' => 'Indiquez jusqu\'à quand l\'événement se répète.',
            'recurrence_fin.after' => 'La fin de la récurrence doit être postérieure à la première date.',
        ]);

        // « Journée entière » : une seule date, enregistrée 00:00 → 00:00 (convention de l'application,
        // voir Evenements::estJourneeEntiere). Le formulaire l'envoie déjà ainsi ; on le garantit ici.
        $data['journee_entiere'] = $request->boolean('journee_entiere');
        if ($data['journee_entiere']) {
            $jour = Carbon::parse($data['date_heure_debut'])->format('Y-m-d');
            $data['date_heure_debut'] = $jour . 'T00:00';
            $data['date_heure_fin'] = $jour . 'T00:00';
        }

        $data['recurrent'] = $request->boolean('recurrent');
        $data['portee'] = $data['portee'] ?? 'occurrence';

        if ($data['recurrent']
            && Carbon::parse($data['recurrence_fin'])->gt(Carbon::parse($data['date_heure_debut'])->addYears(EvenementSerie::DUREE_MAX_ANNEES))) {
            throw ValidationException::withMessages([
                'recurrence_fin' => 'Une récurrence ne peut pas dépasser ' . EvenementSerie::DUREE_MAX_ANNEES . ' ans.',
            ]);
        }

        // Champs facultatifs à l'écran mais NOT NULL en base : un champ vidé ne doit pas faire échouer l'enregistrement.
        $data['nbpart'] = $data['nbpart'] ?? 0;
        $data['desc_event'] = $data['desc_event'] ?? '';
        $data['commanditaire_event'] = $data['commanditaire_event'] ?? '';

        $data['objet'] = ($data['objet'] ?? 'Non') === 'Oui' ? 'Oui' : 'Non';
        $data['prendre_photos'] = $request->boolean('prendre_photos');
        $data['auteur'] = Auth::user()?->name;

        return $data;
    }

    /** Retire les lignes vides et les doublons d'une liste d'identifiants (l'id 0 est valide). */
    private function cleanIds(array $ids): array
    {
        return array_values(array_unique(array_filter($ids, fn ($id) => $id !== null && $id !== '')));
    }

    /** Matériels : lignes vides ignorées, quantité 1 par défaut, doublons additionnés. */
    private function materielPivotData(array $materiels, array $quantites): array
    {
        $rows = [];

        foreach ($materiels as $i => $id) {
            if ($id === null || $id === '') {
                continue;
            }
            $quantite = max(1, (int) ($quantites[$i] ?? 1));
            $rows[$id] = ['quantite' => ($rows[$id]['quantite'] ?? 0) + $quantite];
        }

        return $rows;
    }

    /** Objets : lignes vides ignorées ; si un même objet est saisi deux fois, "A faire" l'emporte. */
    private function objetPivotData(array $objets, array $etats): array
    {
        $rows = [];

        foreach ($objets as $i => $id) {
            if ($id === null || $id === '') {
                continue;
            }
            $enAttente = ($rows[$id]['etat'] ?? null) === 'A faire' || ($etats[$i] ?? 'A faire') !== 'Fait';
            $rows[$id] = ['etat' => $enAttente ? 'A faire' : 'Fait'];
        }

        return $rows;
    }

    /**
     * Synchronise animateurs, salles, matériels et objets (objets vidés si "Objets à remettre" ≠ Oui).
     * Renvoie true si au moins une relation a changé (ajout, retrait, quantité ou état modifié).
     */
    private function syncRelations(Evenements $evenement, array $data): bool
    {
        $resultats = [
            $evenement->users()->sync($this->cleanIds($data['users'] ?? [])),
            $evenement->salles()->sync($this->cleanIds($data['salles'] ?? [])),
            $evenement->materiels()->sync($this->materielPivotData($data['materiels'] ?? [], $data['quantites'] ?? [])),
            $evenement->objets()->sync(
                $data['objet'] === 'Oui' ? $this->objetPivotData($data['objets'] ?? [], $data['etat'] ?? []) : []
            ),
        ];

        foreach ($resultats as $r) {
            if ($r['attached'] || $r['detached'] || $r['updated']) {
                return true;
            }
        }

        return false;
    }

    /** Champs « Journée entière » / « Événement récurrent » du formulaire. */
    private function champsDateEtRecurrence(?Evenements $evenement, bool $copie = false): array
    {
        $debut = $evenement?->date_heure_debut ?? now();
        $serie = (!$copie && $evenement) ? $evenement->serie : null;

        return [
            // Une seule date à l'écran : uniquement pour une journée entière sur un seul jour
            // (une journée entière sur plusieurs jours garde ses deux champs).
            'journee_entiere' => $evenement
                && $evenement->estJourneeEntiere()
                && $evenement->date_heure_debut->isSameDay($evenement->date_heure_fin),
            'date_jour' => $debut->format('Y-m-d'),
            'recurrent' => (bool) $serie,
            'en_serie' => (bool) $serie,
            'serie_libelle' => $serie?->libelle(),
            'portee' => 'occurrence',
            'frequence' => $serie->frequence ?? 'semaine',
            'recurrence_fin' => $serie?->date_fin->format('Y-m-d') ?? '',
        ];
    }

    /**
     * Crée ou met à jour les occurrences qui suivent $modele dans $serie (mêmes informations,
     * animateurs, salles, matériels et objets ; même horaire et même durée), en réutilisant
     * dans l'ordre les occurrences $existantes. Renvoie [toutes les occurrences, y compris $modele ;
     * occurrences existantes devenues superflues (à supprimer)].
     */
    private function propagerSerie(Evenements $modele, EvenementSerie $serie, Collection $existantes, array $data): array
    {
        $duree = $modele->date_heure_debut->diff($modele->date_heure_fin);
        $debuts = array_slice(EvenementSerie::debuts($modele->date_heure_debut, $serie->frequence, $serie->date_fin), 1);
        $champs = Arr::except(Arr::only($data, $modele->getFillable()), ['date_heure_debut', 'date_heure_fin', 'serie_id']);

        $occurrences = collect([$modele]);

        foreach (array_values($debuts) as $i => $debut) {
            $occurrence = $existantes->get($i) ?? new Evenements();

            // Objets : à préparer pour chaque occurrence, sauf ceux déjà prêts pour celle-ci.
            $etatsAvant = $occurrence->exists
                ? $occurrence->objets->mapWithKeys(fn ($o) => [$o->id => $o->pivot->etat])
                : collect();
            $etats = array_map(
                fn ($id) => ($etatsAvant[$id] ?? null) === 'Fait' ? 'Fait' : 'A faire',
                $data['objets'] ?? []
            );

            $occurrence->fill($champs);
            $occurrence->date_heure_debut = $debut;
            $occurrence->date_heure_fin = $debut->copy()->add($duree);
            $occurrence->serie_id = $serie->id;
            $occurrence->save();

            $this->syncRelations($occurrence, array_merge($data, ['etat' => $etats]));
            $occurrences->push($occurrence);
        }

        return [$occurrences, $existantes->slice(count($debuts))->values()];
    }

    /**
     * Supprime des événements (relations comprises) après avoir retiré des agendas ceux qui
     * n'étaient pas déjà annulés : un seul e-mail récapitulatif par personne.
     */
    private function supprimerEvenements(Collection $evenements, ?\App\Models\User $par): void
    {
        $actifs = $evenements->reject(fn (Evenements $e) => $e->isCancelled())->values();

        if ($actifs->isNotEmpty()) {
            app(SendEventEmailService::class)->send($actifs->first(), SendEventEmailService::CANCELLED, null, $actifs);
            app(NotificationsEvenements::class)->envoyer($actifs->first(), SendEventEmailService::CANCELLED, null, $par, $actifs);
        }

        $seriesIds = $evenements->pluck('serie_id')->filter()->unique();

        DB::transaction(function () use ($evenements, $seriesIds) {
            foreach ($evenements as $evenement) {
                $evenement->users()->detach();
                $evenement->salles()->detach();
                $evenement->materiels()->detach();
                $evenement->objets()->detach();
                $evenement->delete();
            }

            // Série vidée de toutes ses occurrences : plus rien à rattacher.
            EvenementSerie::whereIn('id', $seriesIds)->whereDoesntHave('evenements')->delete();
        });
    }

    public function store(Request $request)
    {
        $data = $this->validateEvent($request);

        try {
            $evenement = null; // ➜ à rendre accessible hors de la transaction
            $occurrences = null;

            DB::transaction(function () use ($data, &$evenement, &$occurrences) {
                $evenement = Evenements::create($data);
                $this->syncRelations($evenement, $data);
                $occurrences = collect([$evenement]);

                // Événement récurrent : chaque occurrence est créée comme un événement à part entière.
                if ($data['recurrent']) {
                    $serie = EvenementSerie::create([
                        'frequence' => $data['frequence'],
                        'date_fin' => $data['recurrence_fin'],
                        'created_by' => $data['auteur'],
                    ]);
                    $evenement->update(['serie_id' => $serie->id]);
                    [$occurrences] = $this->propagerSerie($evenement, $serie, collect(), $data);
                }
            });

            // ✅ Envoi d’email une fois la transaction réussie (un seul récapitulatif pour une série)
            app(SendEventEmailService::class)->send($evenement, SendEventEmailService::CREATED, null, $occurrences);
            app(NotificationsEvenements::class)->envoyer($evenement, SendEventEmailService::CREATED, null, $request->user(), $occurrences);

        } catch (\Throwable $e) {
            Log::error("Erreur store() Evenement: " . $e->getMessage());
            return back()->withErrors('Impossible de sauvegarder l\'événement.');
        }

        if ($request->input('source') === 'dashboard') {
            $dateFiltre = Carbon::parse($data['date_heure_debut'])->toDateString();

            return redirect()
                ->route('dashboard', [
                    'from' => $dateFiltre,
                    'to' => $dateFiltre,
                ])
                ->with('success', 'Événement créé avec succès.');
        }

        return redirect()->back()->with('success', 'Événement créé avec succès.');
    }

    public function edit(Evenements $evenement)
    {
        $animateurs = $evenement?->users ?? collect();
        $salles = $evenement?->salles ?? collect();
        $materiels = $evenement?->materiels ?? collect();
        $objets = $evenement?->objets ?? collect();

        $formData = [
            'nom_event' => $evenement->nom_event ?? '',
            'commanditaire_event' => $evenement->commanditaire_event ?? '',
            'nbpart' => $evenement->nbpart ?? '',
            'type_event' => $evenement->type_event ?? '',
            'type_public' => $evenement->type_public ?? 'Autres',
            'desc_event' => $evenement->desc_event ?? '',
            'devis' => $evenement->devis ?? 'Non',
            'numdevis' => $evenement->numdevis ?? '',
            'facture' => $evenement->facture ?? 'Non',
            'numfact' => $evenement->numfact ?? '',
            'reglement' => $evenement->reglement ?? 'Non',
            'type_reglement' => $evenement->type_reglement ?? '',
            'num_reglement' => $evenement->num_reglement ?? '',
            'objet' => $evenement->objet ?? 'Non',
            'prendre_photos' => (bool) $evenement->prendre_photos,
            'date_heure_debut' => optional($evenement->date_heure_debut)
                                    ->format('Y-m-d\TH:i') ?? '',
            'date_heure_fin'   => optional($evenement->date_heure_fin)
                                    ->format('Y-m-d\TH:i') ?? '',
            ...$this->champsDateEtRecurrence($evenement),

            'animateurs' => $animateurs->pluck('id')->toArray() ?: [],

            'salles' => $salles->map(fn($s) => [
                'id' => $s->id
            ])->toArray(),

            'materiels' => $materiels->map(fn($m) => [
                'id' => $m->id,
                'quantite' => $m->pivot->quantite
            ])->toArray(),

            'objets' => $objets->map(fn($o) => [
                'id' => $o->id,
                'etat' => $o->pivot->etat
            ])->toArray(),
        ];

        return view('evenements._form', [
            'route' => route('evenements.update', $evenement),
            'evenement' => $evenement->load('users', 'salles', 'materiels', 'objets'),
            'users' => User::orderByRaw('id = 16 desc')->orderBy('is_equipe')->orderBy('name')->get()
            ->groupBy(function ($user) {
                return $user->is_equipe ? 'Équipe' : 'Autres';
            }),
            'salles' => Salles::orderByRaw('id = 0 desc')->orderBy('type_salle')->orderBy('nom_salle')->get()->groupBy('type_salle'),
            'materiels' => Materiels::orderBy('nom_mat')->get(),
            'objets' => Objets::orderBy('nom_obj')->get(),
            'formData' => $formData,
        ]);
    }

    public function update(Request $request, Evenements $evenement)
    {
        $data = $this->validateEvent($request);

        // État avant modification : sert à savoir qui est ajouté/retiré et ce qui a changé (mail).
        $before = app(SendEventEmailService::class)->snapshot($evenement);

        // Occurrence d'une série : « cet événement uniquement » ou « cet événement et les suivants ».
        $portee = $evenement->serie_id ? $data['portee'] : 'occurrence';
        $occurrences = collect([$evenement]);
        $superflues = collect();

        try {
            DB::transaction(function () use ($evenement, $data, $before, $portee, &$occurrences, &$superflues) {
                // « Dernière modification par / le » : uniquement si quelque chose a réellement changé,
                // y compris une simple relation (animateur, salle, matériel, état d'un objet), qui ne
                // touche aucune colonne de l'événement et ne mettait donc pas updated_at à jour.
                $evenement->fill(Arr::except($data, ['auteur']));
                $relationsModifiees = $this->syncRelations($evenement, $data);

                if ($evenement->isDirty() || $relationsModifiees) {
                    $evenement->auteur = $data['auteur'];
                    // save() n'écrit rien si seules les relations ont changé (même auteur) : touch() date la modification
                    $evenement->isDirty() ? $evenement->save() : $evenement->touch();
                }

                [$occurrences, $superflues] = $this->appliquerRecurrence($evenement, $data, $before, $portee);
            });

            app(SendEventEmailService::class)->send($evenement, SendEventEmailService::UPDATED, $before, $occurrences);
            app(NotificationsEvenements::class)->envoyer($evenement, SendEventEmailService::UPDATED, $before, $request->user(), $occurrences);

            // Occurrences qui n'ont plus lieu d'être (récurrence raccourcie ou retirée).
            if ($superflues->isNotEmpty()) {
                $this->supprimerEvenements($superflues, $request->user());
            }

        } catch (\Throwable $e) {
            Log::error("Erreur update() Evenement: " . $e->getMessage());
            return back()->withErrors('Impossible de modifier l\'événement.');
        }

        if ($request->input('source') === 'dashboard') {
            $dateFiltre = Carbon::parse($data['date_heure_debut'])->toDateString();

            return redirect()
                ->route('dashboard', [
                    'from' => $dateFiltre,
                    'to' => $dateFiltre,
                ])
                ->with('success', 'Événement modifié avec succès.');
        }

        return redirect()->back()->with('success', 'Événement modifié avec succès.');
    }

    /**
     * Récurrence après modification de $evenement (déjà enregistré). Renvoie
     * [occurrences concernées (pour l'e-mail récapitulatif), occurrences à supprimer].
     */
    private function appliquerRecurrence(Evenements $evenement, array $data, array $before, string $portee): array
    {
        $rien = [collect([$evenement]), collect()];
        $serie = $evenement->serie;

        // Événement simple
        if (!$serie) {
            if (!$data['recurrent']) {
                return $rien;
            }
            $serie = EvenementSerie::create([
                'frequence' => $data['frequence'],
                'date_fin' => $data['recurrence_fin'],
                'created_by' => $data['auteur'],
            ]);
            $evenement->update(['serie_id' => $serie->id]);

            return $this->propagerSerie($evenement, $serie, collect(), $data);
        }

        // « Cet événement uniquement » : la série ne change pas ; décocher « récurrent » l'en détache.
        if ($portee === 'occurrence') {
            if (!$data['recurrent']) {
                $evenement->update(['serie_id' => null]);
            }

            return $rien;
        }

        // « Cet événement et les suivants »
        $suivantes = Evenements::with('objets')
            ->where('serie_id', $serie->id)
            ->where('id', '!=', $evenement->id)
            ->where('date_heure_debut', '>', $before['start'])
            ->orderBy('date_heure_debut')
            ->get();
        $estPremiere = !Evenements::where('serie_id', $serie->id)
            ->where('id', '!=', $evenement->id)
            ->where('date_heure_debut', '<', $before['start'])
            ->exists();

        // La partie précédente de la série s'arrête la veille.
        if (!$estPremiere) {
            $serie->update(['date_fin' => $before['start']->copy()->subDay()->toDateString()]);
        }

        if (!$data['recurrent']) {
            $evenement->update(['serie_id' => null]);
            if ($estPremiere) {
                $serie->delete();
            }

            return [collect([$evenement]), $suivantes];
        }

        $attributs = ['frequence' => $data['frequence'], 'date_fin' => $data['recurrence_fin']];
        if ($estPremiere) {
            $serie->update($attributs);
        } else {
            $serie = EvenementSerie::create($attributs + ['created_by' => $data['auteur']]);
            $evenement->update(['serie_id' => $serie->id]);
        }

        return $this->propagerSerie($evenement, $serie, $suivantes, $data);
    }

    public function destroy(Request $request, Evenements $evenement)
    {

        $dateFiltre = Carbon::parse($evenement->date_heure_debut)->toDateString();

        // Occurrence d'une série : « cet événement et les suivants » supprime aussi les occurrences suivantes.
        $cibles = $evenement->serie_id && $request->input('portee') === 'suivantes'
            ? Evenements::where('serie_id', $evenement->serie_id)
                ->where('date_heure_debut', '>=', $evenement->date_heure_debut)
                ->orderBy('date_heure_debut')
                ->get()
            : collect([$evenement]);

        // Avant suppression (les animateurs sont encore rattachés) : retire les événements des agendas
        // (sauf ceux déjà passés au type "Annulé" : l'annulation a déjà été envoyée).
        $this->supprimerEvenements($cibles, $request->user());

        if ($evenement->serie_id && $request->input('portee') === 'suivantes' && $evenement->serie) {
            $evenement->serie->update(['date_fin' => $evenement->date_heure_debut->copy()->subDay()->toDateString()]);
        }

        if ($request->input('source') === 'dashboard') {
            return redirect()
                ->route('dashboard', [
                    'from' => $dateFiltre,
                    'to' => $dateFiltre,
                ])
                ->with('success', 'Événement supprimé avec succès.');
        }

        return redirect()->back()->with('success', 'Événement supprimé avec succès.');
    }

    public function data()
    {
        return DataTables::of(\App\Models\Evenements::query())
            // Formatage de date déjà en place…
            ->editColumn('date_heure_debut', fn($e) =>
                Carbon::parse($e->date_heure_debut)->translatedFormat('d F Y H:i'))
            ->editColumn('date_heure_fin', fn($e) =>
                Carbon::parse($e->date_heure_fin)->translatedFormat('d F Y H:i'))
            ->editColumn('commanditaire_event', function($evenement) {
                return e($evenement->commanditaire_event);
            })
            ->editColumn('type_event', function($evenement) {
                $type  = $evenement->type_event;
                $color = $this->typeColorName($type);

                return '<span class="badge bg-'.e($color).' text-white">'.e($type).'</span>';
            })
            ->addColumn('actions', function(\App\Models\Evenements $evenement) {
                return view('evenements.partials.actions', compact('evenement'))->render();
            })
            ->rawColumns(['type_event', 'actions'])
            ->make(true);
    }

    public function disponibilites(Request $request)
    {
        $debutInput = $request->input('debut');
        $finInput = $request->input('fin');

        if (!$debutInput || !$finInput) {
            return response()->json([
                'users' => (object) [],
                'salles' => (object) [],
            ]);
        }

        try {
            // Normalisation indispensable : le champ datetime-local du formulaire envoie
            // un format "Y-m-dTH:i", incompatible en comparaison directe (chaîne) avec le
            // format "Y-m-d H:i:s" stocké en base (particulièrement sur SQLite).
            $debut = Carbon::parse($debutInput)->format('Y-m-d H:i:s');
            $fin = Carbon::parse($finInput)->format('Y-m-d H:i:s');
        } catch (\Exception $e) {
            return response()->json([
                'users' => (object) [],
                'salles' => (object) [],
            ]);
        }

        $userReasons = [];
        $salleReasons = [];

        // Autres événements chevauchant le créneau (occupation ferme). En modification,
        // l'événement édité est exclu : il ne doit pas se déclarer "occupé" par lui-même.
        // Annulés et « Fonctionnement » ne rendent ni une personne ni une salle occupée.
        // « Journée entière » (00:00 → 00:00, date de fin incluse), pour le créneau demandé
        // comme pour les événements existants : sinon durée nulle, jamais de chevauchement.
        $debutC = Carbon::parse($debut);
        $finC = Carbon::parse($fin);
        if ($debutC->format('H:i:s') === '00:00:00' && $finC->format('H:i:s') === '00:00:00') {
            $finC->addDay();
            $fin = $finC->format('Y-m-d H:i:s');
        }

        $evenements = Evenements::whereNotIn('type_event', Evenements::TYPES_SANS_CONFLIT)
            ->when($request->integer('exclude'), fn ($q, $id) => $q->where('id', '!=', $id))
            ->candidatsPour($debutC, $finC)
            ->with(['users', 'salles'])
            ->get()
            ->filter(fn (Evenements $e) => $e->chevauche($debutC, $finC));

        $equipe = User::where('is_equipe', 1)->where('id', '!=', 0)->where('name', '!=', 'Non')->get(['id']);

        foreach ($evenements as $evenement) {
            $periode = $evenement->estJourneeEntiere()
                ? $evenement->date_heure_debut->format('d/m') . ' journée entière'
                : Carbon::parse($evenement->date_heure_debut)->format('d/m H:i')
                    . '–' . Carbon::parse($evenement->date_heure_fin)->format('H:i');
            $reason = 'Occupé : ' . ($evenement->nom_event ?: 'Événement') . " ({$periode})";

            foreach ($evenement->users as $user) {
                if ($user->name === 'Non') {
                    continue;   // « Non » n'est pas une personne : jamais « occupé »
                }
                $userReasons[$user->id][] = $reason;
            }

            // « Toute l'équipe » (id 0) engage chaque membre de l'équipe, et inversement :
            // le membre d'un événement rend « Toute l'équipe » occupée.
            if ($evenement->users->contains('id', 0)) {
                foreach ($equipe as $membre) {
                    if (! $evenement->users->contains('id', $membre->id)) {
                        $userReasons[$membre->id][] = $reason;
                    }
                }
            } elseif ($evenement->users->contains(fn ($u) => $u->is_equipe && $u->id !== 0 && $u->name !== 'Non')) {
                $userReasons[0][] = $reason;
            }
            foreach ($evenement->salles as $salle) {
                if ($salle->estFictive()) {
                    continue;   // « En extérieur » : emplacement fictif, jamais « occupé »
                }
                $salleReasons[$salle->id][] = $reason;
            }
        }

        // Congés chevauchant le créneau (alerte indicative)
        // (journées entières : date de fin incluse, voir Conge::finEffective)
        $conges = Conge::candidatsPour(Carbon::parse($debut), Carbon::parse($fin))->get()
            ->filter(fn (Conge $c) => $c->chevauche(Carbon::parse($debut), Carbon::parse($fin)));

        foreach ($conges as $conge) {
            $sameDay = Carbon::parse($conge->start)->isSameDay(Carbon::parse($conge->end));
            $periode = $sameDay
                ? Carbon::parse($conge->start)->format('d/m')
                : Carbon::parse($conge->start)->format('d/m') . '–' . Carbon::parse($conge->end)->format('d/m');

            $userReasons[$conge->user_id][] = "En congé ({$periode})";
        }

        // Changements d'horaires chevauchant le créneau (alerte indicative)
        $changements = ChangementHoraire::where('new_start', '<', $fin)->where('new_end', '>', $debut)->get();

        foreach ($changements as $c) {
            $periode = Carbon::parse($c->new_start)->format('d/m H:i')
                . '–' . Carbon::parse($c->new_end)->format('H:i');

            $userReasons[$c->user_id][] = "Horaire modifié ({$periode})";
        }

        // Cast en objet pour garantir un objet JSON même si les clés (ids) sont numériques et séquentielles
        return response()->json([
            'users' => (object) $userReasons,
            'salles' => (object) $salleReasons,
        ]);
    }

    public function dashboard(Request $request)
    {

        $from = $request->query('from', today()->toDateString());
        $to = $request->query('to', $from);

        // Lien d'une notification : « ?evenement=12 » ou « ?evenement=12,15 » limite l'affichage à ces événements.
        $ciblesIds = collect(explode(',', (string) $request->query('evenement', '')))
            ->map(fn ($id) => (int) trim($id))->filter(fn ($id) => $id > 0)->unique()->values();

        $requete = fn () => Evenements::with(['users','salles','materiels','objets'])
            ->whereDate('date_heure_debut', '>=', $from)
            ->whereDate('date_heure_debut', '<=', $to)
            ->orderByRaw("CASE WHEN type_event IN ('Annulé', 'Annule') THEN 1 ELSE 0 END")
            ->orderBy('type_event')
            ->orderBy('date_heure_debut');

        $events = $ciblesIds->isNotEmpty() ? $requete()->whereIn('id', $ciblesIds)->get() : collect();

        // Événement supprimé ou hors période : on retombe sur l'affichage normal plutôt que sur une page vide.
        $ciblesEvenements = $events;
        if ($events->isEmpty()) {
            $events = $requete()->get();
            $ciblesEvenements = collect();
        }

        $this->applyEventColorsToCollection($events);

        // listes pour l'Offcanvas
        $typesDisponibles       = Evenements::distinct()
                                           ->pluck('type_event')
                                           ->sort();
        $sallesDisponibles      = Salles::orderBy('nom_salle')
                                        ->get(['id','nom_salle']);
        // "Toute l'équipe" (id 0) et l'entrée "Non" ne sont pas des personnes filtrables
        $animateursDisponibles  = User::personnes()->orderBy('name')
                                     ->get(['id','name']);
        $typeColors = $typesDisponibles->mapWithKeys(fn ($t) => [$t => $this->typeColorHex($t)]);

        $changementsHoraires = ChangementHoraire::with('user')
            ->whereDate('new_end', '>=', today())
            ->orderBy('new_start')
            ->take(10)
            ->get();

        $conges = Conge::with('user')
            ->whereDate('end', '>=', today())
            ->orderBy('start')
            ->take(10)
            ->get();
        $notifications = $this->notificationsForDateRange($from, $to);

        $eventsForCalendar = $events->map(function ($e) {
            return [
                'id'              => $e->id,
                'title'           => $e->nom_event,
                'start'           => $e->date_heure_debut,
                'end'             => $e->date_heure_fin,
                'backgroundColor' => $e->type_color_hex,
                'borderColor'     => $e->type_color_hex,
                'textColor'       => '#ffffff',
            ];
        })->values();

        return view('dashboard.dashboard', compact(
            'events',
            'typesDisponibles',
            'sallesDisponibles',
            'animateursDisponibles',
            'typeColors',
            'notifications',
            'eventsForCalendar',
            'ciblesEvenements'
        ));

    }

    public function filter(Request $request)
    {
        $query = Evenements::with(['users','salles','materiels','objets']);

        if (! $request->filled('from') && ! $request->filled('to')) {
            $query->whereDate('date_heure_debut', today());
        } else {
            if ($request->filled('from')) {
                $query->whereDate('date_heure_debut', '>=', $request->from);
            }
            if ($request->filled('to')) {
                $query->whereDate('date_heure_fin', '<=', $request->to);
            }
        }

        if ($request->has('type') && is_array($request->type)) {
            $query->whereIn('type_event', $request->type);
        }

        if ($request->has('salle') && is_array($request->salle)) {
            $query->whereHas('salles', fn($q) =>
                $q->whereIn('salles.id', $request->salle)
            );
        }

        if ($request->has('user') && is_array($request->user)) {
            $query->whereHas('users', fn($q) =>
                $q->whereIn('users.id', $request->user)
            );
        }

        $events = $query
            ->orderByRaw("CASE WHEN type_event IN ('Annulé', 'Annule') THEN 1 ELSE 0 END")
            ->orderBy('type_event')
            ->orderBy('date_heure_debut', 'asc')
            ->get();

        $this->applyEventColorsToCollection($events);

        $from = $request->filled('from') ? $request->from : today()->toDateString();
        $to   = $request->filled('to')   ? $request->to   : $from;

        $notifications = $this->notificationsForDateRange($from, $to);

        return view('dashboard.partials.cards', compact('events', 'notifications'))->render();
    }

    public function cards(Request $request)
    {
        $query = Evenements::with(['users','salles','materiels','objets']);

        // Arrivée depuis une notification : « evenement=12,15 » limite l'affichage à ces événements
        // (ignoré s'ils n'existent plus : on retombe sur l'affichage normal).
        $ciblesIds = collect(explode(',', (string) $request->query('evenement', '')))
            ->map(fn ($id) => (int) trim($id))->filter(fn ($id) => $id > 0)->unique()->values();
        if ($ciblesIds->isNotEmpty() && Evenements::whereIn('id', $ciblesIds)->exists()) {
            $query->whereIn('id', $ciblesIds);
        }

        if (! $request->filled('from') && ! $request->filled('to')) {
            $query->whereDate('date_heure_debut', today());
        } else {
            if ($request->filled('from')) {
                $query->whereDate('date_heure_debut', '>=', $request->from);
            }
            if ($request->filled('to')) {
                $query->whereDate('date_heure_fin', '<=', $request->to);
            }
        }

        $types = (array) $request->query('type', []);
        if (count($types)) {
            $query->whereIn('type_event', $types);
        }

        // multi‐salle
        $salles = (array) $request->query('salle', []);
        if (count($salles)) {
            // UN SEUL whereHas : fait un OR interne (whereIn)

            $query->whereHas('salles', function($q) use ($salles) {
                $q->whereIn('salles.id', $salles);
            });
        }

        // multi‐user
        $users = (array) $request->query('user', []);
        $teamId        = '0';
        if (count($users)) {
            $query->whereHas('users', function($q) use($users, $teamId) {
                $q->whereIn('users.id', $users)
                ->orWhere('users.id', $teamId);
            });
        }

        // filtres rapides : vous participez / objets à faire / photos à prendre
        $query->withFlags((array) $request->query('flag', []), $request->user());

            $events = $query
                ->orderByRaw("CASE WHEN type_event IN ('Annulé', 'Annule') THEN 1 ELSE 0 END")
                ->orderBy('type_event')
                ->orderBy('date_heure_debut')
                ->get();

            $this->applyEventColorsToCollection($events);

        $from = $request->filled('from') ? $request->from : today()->toDateString();
        $to   = $request->filled('to')   ? $request->to   : $from;

        $notifications = $this->notificationsForDateRange($from, $to);

        return view('dashboard.partials.cards', compact('events', 'notifications'))->render();

    }

    public function showDetails(Evenements $evenement)
    {
        $evenement->load(['users','salles','materiels','objets']);

        $this->applyEventColors($evenement);

        return view('dashboard.partials.modal', [
            'event' => $evenement,
        ]);
    }

    public function duplicate(Evenements $evenement)
    {
        $evenement->load(['users', 'salles', 'materiels', 'objets']);

        $formData = [
            'nom_event' => $evenement->nom_event ?? '',
            'commanditaire_event' => $evenement->commanditaire_event ?? '',
            'nbpart' => $evenement->nbpart ?? '',
            'type_event' => $evenement->type_event ?? '',
            'type_public' => $evenement->type_public ?? 'Autres',
            'desc_event' => $evenement->desc_event ?? '',

            'devis' => $evenement->devis ?? 'Non',
            'numdevis' => $evenement->numdevis ?? '',

            'facture' => $evenement->facture ?? 'Non',
            'numfact' => $evenement->numfact ?? '',

            'reglement' => $evenement->reglement ?? 'Non',
            'type_reglement' => $evenement->type_reglement ?? '',
            'num_reglement' => $evenement->num_reglement ?? '',

            'objet' => $evenement->objet ?? 'Non',
            'prendre_photos' => (bool) $evenement->prendre_photos,

            'date_heure_debut' => optional($evenement->date_heure_debut)->format('Y-m-d\TH:i') ?? '',
            'date_heure_fin' => optional($evenement->date_heure_fin)->format('Y-m-d\TH:i') ?? '',
            // Une copie est un événement simple : elle ne rejoint pas la série de l'original.
            ...$this->champsDateEtRecurrence($evenement, copie: true),

            'animateurs' => $evenement->users->pluck('id')->toArray(),

            'salles' => $evenement->salles->map(fn ($s) => [
                'id' => $s->id,
            ])->toArray(),

            'materiels' => $evenement->materiels->map(fn ($m) => [
                'id' => $m->id,
                'quantite' => $m->pivot->quantite,
            ])->toArray(),

            // Une copie est un nouvel événement : ses objets restent à préparer.
            'objets' => $evenement->objets->map(fn ($o) => [
                'id' => $o->id,
                'etat' => 'A faire',
            ])->toArray(),
        ];

        return view('evenements._form', [
            'route' => route('evenements.store'),
            'evenement' => null,

            'users' => User::orderByRaw('id = 16 desc')
                ->orderBy('is_equipe')
                ->orderBy('name')
                ->get()
                ->groupBy(fn ($user) => $user->is_equipe ? 'Équipe' : 'Autres'),

            'salles' => Salles::orderByRaw('id = 0 desc')
                ->orderBy('type_salle')
                ->orderBy('nom_salle')
                ->get()
                ->groupBy('type_salle'),

            'materiels' => Materiels::orderBy('nom_mat')->get(),
            'objets' => Objets::orderBy('nom_obj')->get(),

            'formData' => $formData,
            'mode' => 'duplicate',
        ]);
    }

    public function calendarData(Request $request)
    {
        $query = Evenements::with(['users', 'salles']);

        $query->withFlags((array) $request->query('flag', []), $request->user());

        // 🎯 Filtre type_event uniquement si sélection présente
        if ($request->has('type') && count($request->type)) {
            $query->whereIn('type_event', $request->type);
        }

        // 🎯 Filtre salle uniquement si sélection présente
        if ($request->has('salle') && count($request->salle)) {
            $query->whereHas('salles', fn($q) =>
                $q->whereIn('salles.id', $request->salle)
            );
        }

        // 🎯 Filtre user uniquement si sélection présente
        if ($request->has('user') && count($request->user)) {
            $query->whereHas('users', fn($q) =>
                $q->whereIn('users.id', array_merge($request->user, [0]))
            );
        }

        // 🎯 Filtre sur la période visible dans le calendrier
        if ($request->filled('start') && $request->filled('end')) {
            $query->where('date_heure_debut', '<', $request->end)
                ->where('date_heure_fin', '>', $request->start);
        }

        return $query->get()->map(function ($e) {
            $start = Carbon::parse($e->date_heure_debut);
            $end   = Carbon::parse($e->date_heure_fin);

            $isAllDay = $start->format('H:i') === '00:00'
                && $end->format('H:i') === '00:00';

            $color = $this->typeColorHex($e->type_event);
            $lightColor = $this->typeColorLightHex($e->type_event);

            return [
                'id'              => $e->id,
                'title'           => $e->nom_event,
                'start'           => $start->toIso8601String(),
                'end'             => ($isAllDay ? $end->copy()->addDay() : $end)->toIso8601String(),
                'allDay'          => $isAllDay,

                // Rendu outline / light
                'backgroundColor' => $lightColor,
                'borderColor'     => $color,
                'textColor'       => '#374151',

                // Classe CSS optionnelle pour affiner le rendu
                'classNames'      => ['fc-event-outline'],
            ];
        });
    }
}
