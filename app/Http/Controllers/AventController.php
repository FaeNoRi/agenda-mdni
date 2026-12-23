<?php

namespace App\Http\Controllers;

use App\Models\AventOuverture;
use App\Services\AventBilan;
use App\Support\Saison;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Calendrier de l'avent : la page (visible du 1er décembre au 9 janvier) et l'ouverture d'une case.
 * Le contenu d'une case n'est jamais envoyé avant son jour : la page ne contient que les titres des cases déjà ouvertes.
 */
class AventController extends Controller
{
    /** Couleurs des catégories (pastilles et légende). */
    public const COULEURS = [
        'Raccourci' => '#4299e1',
        'Le saviez-vous ?' => '#ae3ec9',
        'Astuce' => '#2fb344',
        'Bilan' => '#d63939',
    ];

    /** Aperçu de la case 24 avant l'heure, réservé au compte config('avent.apercu_user_id') : rien n'est enregistré. */
    public function apercu(Request $request): View
    {
        abort_unless($this->peutPrevisualiser($request), 404);

        return $this->index($request, true);
    }

    private function peutPrevisualiser(Request $request): bool
    {
        $id = config('avent.apercu_user_id');

        return $id !== null && (int) $request->user()->id === (int) $id;
    }

    public function index(Request $request, bool $apercu = false): View
    {
        abort_unless(Saison::aventVisible(), 404);

        $user = $request->user();
        $aujourdhui = Saison::jourAvent();
        $dernier = Saison::dernierJourOuvrable();
        $ouverts = Saison::joursOuverts($user);
        $contenus = config('avent.cases');

        $cases = collect(range(1, 24))->map(function (int $jour) use ($dernier, $ouverts, $aujourdhui, $contenus, $apercu) {
            $ouvert = in_array($jour, $ouverts, true) && $jour <= $dernier;
            $etat = match (true) {
                $apercu && $jour === 24 && !$ouvert => 'a-ouvrir',
                $jour > $dernier => 'futur',
                $ouvert => 'ouvert',
                $jour === $aujourdhui => 'jour',
                default => 'a-ouvrir',
            };

            return [
                'jour' => $jour,
                'etat' => $etat,
                'estAujourdhui' => $jour === $aujourdhui,
                // Titre et catégorie seulement pour une case déjà ouverte (pas de divulgâchage dans le code de la page).
                'categorie' => $ouvert ? $contenus[$jour]['categorie'] : null,
                'titre' => $ouvert ? $contenus[$jour]['titre'] : null,
                'couleur' => $ouvert ? (self::COULEURS[$contenus[$jour]['categorie']] ?? '#667382') : null,
            ];
        });

        return view('avent.index', [
            'cases' => $cases,
            'nbOuvertes' => count(array_filter($ouverts, fn ($j) => $j <= $dernier)),
            'dernier' => $dernier,
            'annee' => Saison::annee(),
            'apercu' => $apercu,
        ]);
    }

    /** Ouvre une case (enregistrée pour l'utilisateur) et renvoie son contenu. */
    public function ouvrir(Request $request, int $jour): JsonResponse
    {
        abort_unless(Saison::aventVisible() && $jour >= 1 && $jour <= 24, 404);

        $apercu = $jour === 24 && $request->boolean('apercu') && $this->peutPrevisualiser($request);

        if (!$apercu && $jour > Saison::dernierJourOuvrable()) {
            return response()->json(['message' => "Patience ! Cette case s'ouvre le {$jour} décembre."], 403);
        }

        $user = $request->user();
        $annee = Saison::annee();

        if (!$apercu) {
            AventOuverture::firstOrCreate(['user_id' => $user->id, 'annee' => $annee, 'jour' => $jour]);
        }

        $case = config("avent.cases.{$jour}");
        $bilan = $case['categorie'] === 'Bilan' ? (new AventBilan($annee))->pour($user) : null;

        return response()->json([
            'jour' => $jour,
            'categorie' => $case['categorie'],
            'titre' => $case['titre'],
            'couleur' => self::COULEURS[$case['categorie']] ?? '#667382',
            'html' => view('avent._case', [
                'jour' => $jour,
                'case' => $case,
                'annee' => $annee,
                'bilan' => $bilan,
                'message' => config('avent.message'),
                'signature' => config('avent.signature'),
            ])->render(),
        ]);
    }
}
