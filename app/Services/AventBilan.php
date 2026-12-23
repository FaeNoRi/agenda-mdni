<?php

namespace App\Services;

use App\Models\Adherents;
use App\Models\AventOuverture;
use App\Models\Evenements;
use App\Models\PresenceDay;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Chiffres de l'année pour la case 24 du calendrier de l'avent : ceux de toute l'équipe et ceux de la personne
 * connectée. Événements annulés exclus. Aucun classement entre collègues : chacun ne voit que ses propres chiffres.
 * Chaque tuile : ['label', 'valeur', 'detail'] ; une tuile sans donnée n'est pas affichée.
 */
class AventBilan
{
    private const ATELIERS = ['Atelier', 'FN-Atelier'];

    public function __construct(private int $annee)
    {
    }

    /** @return array{equipe: array<int, array>, perso: array<int, array>} */
    public function pour(User $user): array
    {
        $evenements = Evenements::query()
            ->whereYear('date_heure_debut', $this->annee)
            ->whereNotIn('type_event', ['Annule', 'Annulé'])
            ->with(['users:id,name', 'salles:id,nom_salle'])
            ->orderBy('date_heure_debut')
            ->get();

        $miens = $evenements->filter(fn (Evenements $e) => $e->users->contains('id', $user->id))->values();

        return [
            'equipe' => array_values(array_filter($this->equipe($evenements))),
            'perso' => array_values(array_filter($this->perso($user, $miens, $evenements))),
        ];
    }

    private function equipe(Collection $evenements): array
    {
        $nb = $evenements->count();
        $ateliers = $evenements->whereIn('type_event', self::ATELIERS)->count();
        $heures = $this->heures($evenements);

        $salle = $this->plusFrequent($evenements->flatMap(fn ($e) => $e->salles->reject->estFictive()->pluck('nom_salle')));
        $habitue = $this->habitue($evenements);
        $mois = $this->plusFrequent($evenements->map(fn ($e) => $e->date_heure_debut->format('m')));

        $passages = PresenceDay::whereYear('date', $this->annee)->count();
        $nouveaux = Adherents::whereYear('date_adh', $this->annee)->count();
        $nouveautes = config('avent.nouveautes');

        return [
            $nb ? ['label' => 'Événements', 'valeur' => $this->nombre($nb), 'detail' => $ateliers ? "dont {$this->nombre($ateliers)} ateliers" : 'tous types confondus'] : null,
            $heures ? ['label' => "Heures d'animation", 'valeur' => $this->nombre($heures) . ' h', 'detail' => $heures >= 48 ? "l'équivalent de " . $this->nombre(intdiv($heures, 24)) . ' jours sans s\'arrêter' : 'passées avec les publics'] : null,
            $salle ? ['label' => 'Salle star', 'valeur' => $salle[0], 'detail' => $this->nombre($salle[1]) . ' événements dans l\'année'] : null,
            $mois ? ['label' => 'Mois le plus chargé', 'valeur' => ucfirst(Carbon::create($this->annee, (int) $mois[0], 1)->locale('fr')->translatedFormat('F')), 'detail' => $this->nombre($mois[1]) . ' événements en un mois'] : null,
            $passages ? ['label' => 'Passages (Floppy là)', 'valeur' => $this->nombre($passages), 'detail' => 'pointages d\'adhérents enregistrés'] : null,
            $nouveaux ? ['label' => 'Nouveaux adhérents', 'valeur' => $this->nombre($nouveaux), 'detail' => 'bienvenue à eux !'] : null,
            ($nouveautes['annee'] ?? null) === $this->annee ? ['label' => 'Évolution des outils Floppy', 'valeur' => $this->nombre($nouveautes['nombre']), 'detail' => "changements et ajouts de fonctionnalités, des outils qui évoluent avec l'association !"] : null,
            $habitue ? ['label' => 'Habitué de l\'année', 'valeur' => $habitue[0], 'detail' => $this->nombre($habitue[1]) . ' ' . Str::plural('réservation', $habitue[1]) . ' avec nous, record à battre !'] : null,
            ...$this->clinsDOeil($evenements),
        ];
    }

    /** Tuiles plus légères, sous les chiffres de l'équipe. */
    private function clinsDOeil(Collection $evenements): array
    {
        // Effectifs saisis à la main : les valeurs aberrantes (négatives, 999…) sont écartées.
        $public = (int) $evenements->whereIn('type_event', self::ATELIERS)->whereBetween('nbpart', [1, 200])->sum('nbpart');
        $bus = intdiv($public, 50);

        $matin = $evenements->filter(fn ($e) => $e->date_heure_debut->hour >= 5 && $e->date_heure_debut->hour < 9)->count();
        $weekend = $evenements->filter(fn ($e) => $e->date_heure_debut->isWeekend())->count();
        $folle = $this->plusFrequent($evenements->map(fn ($e) => $e->date_heure_debut->format('Y-m-d')));

        return [
            $public ? ['label' => 'Public des ateliers', 'valeur' => $this->nombre($public), 'detail' => $bus >= 2 ? 'participants, de quoi remplir ' . $this->nombre($bus) . ' bus' : 'participants accueillis'] : null,
            $folle && $folle[1] > 1 ? ['label' => 'Journée la plus folle', 'valeur' => Carbon::parse($folle[0])->locale('fr')->isoFormat('D MMMM'), 'detail' => $this->nombre($folle[1]) . ' événements le même jour, on a survécu !'] : null,
            $matin ? ['label' => 'Club des lève-tôt', 'valeur' => $this->nombre($matin), 'detail' => ($matin > 1 ? 'événements commencés' : 'événement commencé') . ' avant 9 h, merci le café'] : null,
            $weekend ? ['label' => 'Même le week-end', 'valeur' => $this->nombre($weekend), 'detail' => ($weekend > 1 ? 'événements' : 'événement') . ' un samedi ou un dimanche'] : null,
        ];
    }

    /**
     * [nom, réservations] du commanditaire extérieur le plus présent, ou null. Le champ est un texte libre : « DCRH ? »,
     * « DCRH » et « DCRH - Charles » comptent ensemble, « Mme Dupont » et « DUPONT » aussi. Sont exclus la MDNI et l'EDL
     * (structures_internes), l'équipe (noms, prénoms, initiales), la vie interne, les permanences
     * (créneaux réguliers, pas des réservations) et commanditaires_exclus (config/avent.php).
     */
    private function habitue(Collection $evenements): ?array
    {
        $noms = User::where('id', '>', 0)->pluck('name')->map(fn ($n) => $this->mots($n));
        $motsEquipe = $noms->flatten()->unique()->all();
        $initiales = $noms->filter(fn ($m) => count($m) === 2)->flatMap(fn ($m) => [$m[0][0] . $m[1][0], $m[1][0] . $m[0][0]])->all();
        $exclus = config('avent.commanditaires_exclus', []);
        $internes = config('avent.structures_internes', []);

        $groupes = $evenements->whereNotIn('type_event', ['Interne', 'Fonctionnement', 'Permanence'])
            ->map(function (Evenements $e) use ($motsEquipe, $initiales, $exclus, $internes) {
                $brut = (string) $e->commanditaire_event;
                $nom = trim(preg_split('/\s+-\s+/u', $brut)[0], " \t\n\r?-.,;:");
                $mots = $this->mots($nom);
                $cle = implode(' ', $mots);

                if ($cle === '' || array_intersect($this->mots($brut), $internes) !== [] || in_array($cle, $exclus, true)
                    || in_array($cle, $initiales, true) || array_diff($mots, $motsEquipe) === []) {
                    return null;
                }

                sort($mots); // « Sylvie Dupont » = « DUPONT Sylvie »

                return ['cle' => implode(' ', $mots), 'nom' => $nom];
            })->filter()->groupBy('cle')->sortByDesc(fn ($g) => $g->count());

        return $groupes->isEmpty() ? null : [$this->plusFrequent($groupes->first()->pluck('nom'))[0], $groupes->first()->count()];
    }

    /** Mots d'un nom en minuscules, sans accent, ponctuation ni civilité. */
    private function mots(string $texte): array
    {
        $mots = preg_split('/[^a-z0-9]+/', Str::lower(Str::ascii($texte)), -1, PREG_SPLIT_NO_EMPTY);

        return array_values(array_diff($mots, ['m', 'mr', 'mme', 'mlle', 'monsieur', 'madame']));
    }

    private function perso(User $user, Collection $miens, Collection $tous): array
    {
        $nb = $miens->count();
        $cases = AventOuverture::where('user_id', $user->id)->where('annee', $this->annee)->count();
        $tuileCases = ['label' => 'Cases ouvertes', 'valeur' => $cases . ' / 24', 'detail' => $cases >= 24 ? 'un sans-faute, bravo !' : 'dans ce calendrier de l\'avent'];

        if ($nb === 0) {
            return [$tuileCases];
        }

        $ateliers = $miens->whereIn('type_event', self::ATELIERS)->count();
        $heures = $this->heures($miens);
        $heuresTotal = $this->heures($tous);

        $salle = $this->plusFrequent($miens->flatMap(fn ($e) => $e->salles->reject->estFictive()->pluck('nom_salle')));
        $binome = $this->plusFrequent($miens->flatMap(fn ($e) => $e->users->reject(fn ($u) => $u->id === $user->id || $u->id === 0)->pluck('name')));
        $jourSemaine = $this->plusFrequent($miens->map(fn ($e) => $e->date_heure_debut->locale('fr')->isoFormat('dddd')));
        $record = $this->plusFrequent($miens->map(fn ($e) => $e->date_heure_debut->format('Y-m-d')));
        $type = $this->plusFrequent($miens->pluck('type_event'));
        $premier = $miens->first();

        return [
            ['label' => 'Tes événements', 'valeur' => $this->nombre($nb), 'detail' => $ateliers ? "dont {$this->nombre($ateliers)} ateliers" : 'tous types confondus'],
            $heures ? ['label' => "Tes heures d'animation", 'valeur' => $this->nombre($heures) . ' h', 'detail' => $heuresTotal ? 'soit ' . round($heures * 100 / $heuresTotal) . ' % du total de l\'équipe' : ''] : null,
            $salle ? ['label' => 'Ta salle vedette', 'valeur' => $salle[0], 'detail' => 'tu y as passé ' . $this->nombre($salle[1]) . ' événements'] : null,
            $binome ? ['label' => 'Ton binôme de l\'année', 'valeur' => $binome[0], 'detail' => $this->nombre($binome[1]) . ' événements animés ensemble'] : null,
            $jourSemaine ? ['label' => 'Ton jour préféré', 'valeur' => ucfirst($jourSemaine[0]), 'detail' => 'le jour où tu as le plus animé'] : null,
            $record && $record[1] > 1 ? ['label' => 'Ta journée record', 'valeur' => (string) $record[1], 'detail' => 'événements le ' . Carbon::parse($record[0])->locale('fr')->isoFormat('D MMMM') . ', bravo !'] : null,
            $type ? ['label' => 'Ton type favori', 'valeur' => $type[0], 'detail' => round($type[1] * 100 / $nb) . ' % de tes événements'] : null,
            ['label' => 'Ta première fois de l\'année', 'valeur' => $premier->date_heure_debut->locale('fr')->isoFormat('D MMM'), 'detail' => '« ' . $premier->nom_event . ' »'],
            $tuileCases,
        ];
    }

    /** Heures d'animation (les événements « Journée entière » et ceux de plus de 12 h ne comptent pas). */
    private function heures(Collection $evenements): int
    {
        $minutes = $evenements->reject->estJourneeEntiere()->sum(function (Evenements $e) {
            $m = $e->date_heure_debut->diffInMinutes($e->date_heure_fin, false);

            return $m > 0 && $m <= 12 * 60 ? $m : 0;
        });

        return (int) round($minutes / 60);
    }

    /** [valeur, occurrences] la plus fréquente, ou null. */
    private function plusFrequent(Collection $valeurs): ?array
    {
        $comptes = $valeurs->filter(fn ($v) => $v !== null && $v !== '')->countBy()->sortDesc();

        return $comptes->isEmpty() ? null : [$comptes->keys()->first(), $comptes->first()];
    }

    private function nombre(int $n): string
    {
        return number_format($n, 0, ',', "\u{202F}");
    }
}
