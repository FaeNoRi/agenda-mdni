<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExportRequest;
use App\Models\ExportHistorique;
use App\Models\ExportModele;
use App\Services\BrevoMailer;
use App\Services\Export\ExportDemande;
use App\Services\Export\ExportRegistre;
use App\Services\Export\ExportService;
use App\Support\ExportPeriode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\Response;

/** Page Exporter : exports tout prêts, modèles de l'équipe, historique et export sur mesure (aperçu, fichier, e-mail). */
class ExportController extends Controller
{
    public function __construct(private ExportService $service)
    {
    }

    public function index(Request $request)
    {
        $user = $request->user();

        $sources = array_values(array_map(fn ($s) => $s->pourVue(), ExportRegistre::sourcesPour($user)));
        $accessibles = array_column($sources, 'cle');

        $prets = [];
        foreach (ExportRegistre::prets() as $cle => $p) {
            if (in_array($p['source'], $accessibles, true)) {
                $prets[] = ['cle' => $cle] + $p + ['format_label' => ExportRegistre::FORMATS[$p['format']][0], 'url' => route('export.pret', $cle)];
            }
        }

        $modeles = ExportModele::with('auteur:id,name')->orderBy('nom')->get()
            ->filter(fn (ExportModele $m) => in_array($m->parametres['source'] ?? null, $accessibles, true))
            ->map(fn (ExportModele $m) => $this->modeleVue($m))->values();

        $historique = $this->historiqueVue($user);

        $config = [
            'sources' => $sources,
            'periodes' => ExportPeriode::catalogue(),
            'formats' => collect(ExportRegistre::FORMATS)->map(fn ($f, $cle) => ['cle' => $cle, 'label' => $f[0], 'desc' => $f[1]])->values(),
            'prets' => $prets,
            'modeles' => $modeles,
            'historique' => $historique,
            'peutEnvoyer' => !$user->is_civique,
            'peutGererModeles' => !$user->is_civique,
            'destinataire' => (string) config('services.brevo.export_destinataire'),
            'routes' => [
                'apercu' => route('export.apercu'),
                'telecharger' => route('export.telecharger'),
                'envoyer' => route('export.envoyer'),
                'historique' => route('export.historique'),
                'modeles' => route('export.modeles.store'),
            ],
        ];

        return view('export.index', compact('config'));
    }

    public function apercu(ExportRequest $request): JsonResponse
    {
        $demande = $this->demande($request);
        $t = $this->service->tableau($demande, false);

        return response()->json([
            'nombre' => count($t['lignes']),
            'unite' => $demande->source->unite(),
            'entetes' => $t['entetes'],
            'lignes' => array_slice($t['lignes'], 0, 4),
            'periode' => $demande->source->periodeApplicable() ? $demande->periode['texte'] : 'Toute la liste',
            'personnel' => $demande->source->personnel(),
        ])->header('Cache-Control', 'no-store');
    }

    public function telecharger(ExportRequest $request): Response
    {
        $demande = $this->demande($request);

        return $this->fichier($request, $demande, $demande->source->label().' (sur mesure)');
    }

    public function envoyer(ExportRequest $request, BrevoMailer $brevo): JsonResponse
    {
        $demande = $this->demande($request);
        // Destinataire fixe : toute adresse présente dans la requête est ignorée.
        $destinataire = (string) config('services.brevo.export_destinataire');

        try {
            $fichier = $this->service->generer($demande);
            $titre = $demande->source->label();
            $periode = $demande->source->periodeApplicable() ? ' — '.$demande->periode['texte'] : '';
            $html = '<p>Bonjour,</p><p>Veuillez trouver en pièce jointe l\'export « '.e($titre).' »'.e($periode).' ('.$fichier['lignes'].' ligne'.($fichier['lignes'] > 1 ? 's' : '').').</p>'
                .($demande->source->personnel() ? '<p><strong>Ce fichier contient des données personnelles d\'adhérents : ne le diffusez pas en dehors de l\'association.</strong></p>' : '')
                .'<p>— Floppy Bord</p>';

            $brevo->envoyer($destinataire, "Export — {$titre}{$periode}", $html, $fichier['nom'], $fichier['contenu']);
        } catch (\Throwable $e) {
            Log::warning('Export par e-mail impossible : '.$e->getMessage());

            return response()->json(['success' => false, 'message' => "L'e-mail n'a pas pu être envoyé. Téléchargez le fichier, ou réessayez plus tard."], 502);
        }

        $this->noter($request, $demande, $titre.' (envoyé par e-mail)', $fichier['lignes']);

        return response()->json(['success' => true, 'message' => "Export envoyé à {$destinataire}."]);
    }

    /** Export tout prêt : la période est la seule chose que l'utilisateur choisit (le reste est figé dans le registre). */
    public function pret(Request $request, string $cle): Response
    {
        $periode = $request->validate([
            'periode' => ['required', 'in:'.implode(',', ExportPeriode::IDS)],
            'du' => ['nullable', 'date_format:Y-m-d', 'required_if:periode,perso'],
            'au' => ['nullable', 'date_format:Y-m-d', 'required_if:periode,perso', 'after_or_equal:du'],
        ]);

        $spec = ExportRegistre::specPret($cle, $periode['periode'], $periode['du'] ?? null, $periode['au'] ?? null);
        abort_if($spec === null, 404);

        $demande = ExportRegistre::normaliser($spec, $request->user());

        return $this->fichier($request, $demande, ExportRegistre::prets()[$cle]['titre']);
    }

    public function modeleTelecharger(Request $request, ExportModele $modele): Response
    {
        $demande = ExportRegistre::normaliser($modele->parametres, $request->user(), true);

        return $this->fichier($request, $demande, $modele->nom);
    }

    public function modeleStore(ExportRequest $request): JsonResponse
    {
        $demande = $this->demande($request);
        $nom = $this->nomModele($request);

        $modele = ExportModele::create(['nom' => $nom, 'parametres' => $demande->spec(), 'user_id' => $request->user()->id]);

        return response()->json(['success' => true, 'message' => "Modèle « {$modele->nom} » enregistré pour toute l'équipe.", 'modele' => $this->modeleVue($modele->load('auteur:id,name'))]);
    }

    public function modeleUpdate(ExportRequest $request, ExportModele $modele): JsonResponse
    {
        $this->verifierAcces($request, $modele);
        $demande = $this->demande($request);
        $modele->update(['nom' => $this->nomModele($request), 'parametres' => $demande->spec()]);

        return response()->json(['success' => true, 'message' => "Modèle « {$modele->nom} » mis à jour.", 'modele' => $this->modeleVue($modele->load('auteur:id,name'))]);
    }

    public function modeleDestroy(Request $request, ExportModele $modele): JsonResponse
    {
        $this->verifierAcces($request, $modele);
        $nom = $modele->nom;
        $modele->delete();

        return response()->json(['success' => true, 'message' => "Modèle « {$nom} » supprimé."]);
    }

    /** « Refaire » : même export, mêmes dates ; seul l'historique de l'utilisateur est accessible. */
    public function refaire(Request $request, ExportHistorique $historique): Response
    {
        abort_unless($historique->user_id === $request->user()->id, 404);

        $demande = ExportRegistre::normaliser($historique->parametres, $request->user(), true);

        return $this->fichier($request, $demande, $historique->libelle);
    }

    /** Liste « Mes derniers exports » (rafraîchie par la page après un téléchargement). */
    public function historique(Request $request): JsonResponse
    {
        return response()->json($this->historiqueVue($request->user()))->header('Cache-Control', 'no-store');
    }

    private function historiqueVue($user)
    {
        return ExportHistorique::where('user_id', $user->id)->orderByDesc('id')->limit(ExportHistorique::MAX_PAR_UTILISATEUR)->get()
            ->map(fn (ExportHistorique $h) => [
                'id' => $h->id,
                'libelle' => $h->libelle,
                'periode' => $h->periode_texte,
                'date' => $h->created_at->timezone(ExportPeriode::FUSEAU)->format('d/m/Y \à H:i'),
                'url' => route('export.historique.refaire', $h),
            ])->values();
    }

    private function modeleVue(ExportModele $m): array
    {
        return [
            'id' => $m->id,
            'nom' => $m->nom,
            'source' => ExportRegistre::source($m->parametres['source'])?->label() ?? '—',
            'periode' => $this->libellePeriode($m->parametres),
            'format' => ExportRegistre::FORMATS[$m->parametres['format'] ?? 'xlsx'][0] ?? '',
            'auteur' => $m->auteur?->name ?? '—',
            'parametres' => $m->parametres,
            'url' => route('export.modeles.telecharger', $m),
            'url_maj' => route('export.modeles.update', $m),
            'url_suppr' => route('export.modeles.destroy', $m),
        ];
    }

    /** Modifier ou supprimer un modèle suppose d'avoir accès à sa source. */
    private function verifierAcces(Request $request, ExportModele $modele): void
    {
        $source = ExportRegistre::source((string) ($modele->parametres['source'] ?? ''));
        abort_if($source !== null && !$source->autorisee($request->user()), 403);
    }

    private function demande(ExportRequest $request): ExportDemande
    {
        return ExportRegistre::normaliser($request->validated(), $request->user());
    }

    private function nomModele(Request $request): string
    {
        return trim(Validator::make($request->all(), ['nom' => ['required', 'string', 'max:100']], [], ['nom' => 'nom du modèle'])->validate()['nom']);
    }

    private function fichier(Request $request, ExportDemande $demande, string $libelle): Response
    {
        $fichier = $this->service->generer($demande);
        $this->noter($request, $demande, $libelle, $fichier['lignes']);

        return response($fichier['contenu'], 200, [
            'Content-Type' => $fichier['mime'],
            'Content-Disposition' => 'attachment; filename="'.$fichier['nom'].'"',
            'Cache-Control' => 'no-store',
        ]);
    }

    private function noter(Request $request, ExportDemande $demande, string $libelle, int $lignes): void
    {
        ExportHistorique::noter(
            $request->user(),
            $libelle,
            $demande->source->periodeApplicable() ? $demande->periode['texte'] : 'Toute la liste',
            $demande->spec(true),
            $lignes,
        );
    }

    private function libellePeriode(array $p): string
    {
        $periode = $p['periode'] ?? '';
        if (ExportRegistre::source($p['source'] ?? '')?->periodeApplicable() === false) {
            return '—';
        }
        try {
            return $periode === 'perso'
                ? ExportPeriode::resoudre('perso', $p['du'] ?? null, $p['au'] ?? null)['texte']
                : ExportPeriode::resoudre($periode)['label'];
        } catch (\Throwable) {
            return '—';
        }
    }
}
