<?php

namespace Tests\Feature;

use App\Models\Adherents;
use App\Models\User;
use App\Support\NomsAdherents;
use App\Support\Situations;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Habillage « borne d'accueil » du Floppy Là : mêmes emplacements qu'avant (barre, équipe à gauche, présents à droite,
 * bouton « Se connecter »), compteurs, état des cartes, et le même balisage au chargement et à la synchronisation.
 */
class FloppyLaAffichageTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function adherent(array $attributs): Adherents
    {
        return Adherents::create(array_merge([
            'nom_adh' => 'DUPONT Jean',
            'situation_adh' => 'Étudiant',
            'dom_adh' => 'Calais',
            'date_adh' => now()->addYear(),
            'isCGU' => true,
            'isPresent' => false,
        ], $attributs));
    }

    public function test_la_page_garde_ses_elements_et_affiche_les_compteurs(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-20 10:00:00'));   // hors période de Noël
        $user = User::factory()->create();
        $this->adherent(['nom_adh' => 'Camille MARTIN', 'situation_adh' => 'MDNI', 'isPresent' => true]);
        $this->adherent(['nom_adh' => 'Théo BONNET', 'situation_adh' => 'MDNI', 'isPresent' => false]);
        $this->adherent(['nom_adh' => 'Adèle DURAND', 'isPresent' => true]);
        $this->adherent(['nom_adh' => 'Farid HENRY', 'isPresent' => true, 'date_adh' => now()->subDay()]);
        $this->adherent(['nom_adh' => 'Lina CHEVALIER', 'isPresent' => false]);

        $html = $this->actingAs($user)->get('/presence')->assertOk()->getContent();

        // Les actions et conteneurs utilisés par le script sont toujours là.
        foreach (['btnSignatureReglement', 'btnAddAdherent', 'btnResetAll', 'btnStats', 'btnOpenAbsents',
                  'teamContainer', 'presentContainer', 'absentsList', 'adherentModal', 'statsModal', 'resetModal', 'signatureReglementModal'] as $id) {
            $this->assertStringContainsString('id="'.$id.'"', $html, $id);
        }

        // Compteurs : 1 membre de l'équipe sur 2, 2 coworkers présents.
        $this->assertMatchesRegularExpression('#<b id="flNbEquipe">1</b> / <span id="flTotalEquipe">2</span>#', $html);
        $this->assertMatchesRegularExpression('#<b id="flNbPresents">2</b> <span id="flLibPresents">personnes</span>#', $html);

        // Tuile d'un présent dont l'adhésion est expirée : contour rouge (classe is-expire).
        $this->assertMatchesRegularExpression('#class="fl-tuile adh-card is-present is-expire"[^>]*data-nom="Farid HENRY"#', $html);
        // Ligne d'équipe présente / absente.
        $this->assertMatchesRegularExpression('#class="fl-equipe adh-card is-present"[^>]*data-nom="Camille MARTIN"#', $html);
        $this->assertMatchesRegularExpression('#class="fl-equipe adh-card"[^>]*data-nom="Théo BONNET"#', $html);
        // Absent dans le tiroir.
        $this->assertMatchesRegularExpression('#class="fl-absent adh-card"[^>]*data-nom="Lina CHEVALIER"#', $html);

        // État des membres de l'équipe : « Présent » / « Absent », sans écriture inclusive.
        $this->assertStringContainsString('.fl-equipe.is-present .fl-etat::after { content: "Présent"; }', $html);
        $this->assertStringContainsString('.fl-etat::after { content: "Absent"; }', $html);
        $this->assertStringNotContainsString('Absent·e', $html);

        // Cadre photo des tuiles fixe (4:3 par padding-top, image en absolu) : une photo en portrait n'agrandit plus la ligne.
        $this->assertStringContainsString('.fl-tuile-photo { position: relative; display: block; height: 0; padding-top: 75%; overflow: hidden;', $html);
        $this->assertStringNotContainsString('aspect-ratio: 4 / 3', $html);

        // Mention vie privée dans la fenêtre d'export.
        $this->assertStringContainsString('Les présences sont conservées 2 ans', $html);
    }

    public function test_la_synchronisation_renvoie_le_meme_balisage(): void
    {
        $user = User::factory()->create();
        $this->adherent(['nom_adh' => 'Adèle DURAND', 'isPresent' => true]);
        $this->adherent(['nom_adh' => 'Camille MARTIN', 'situation_adh' => 'MDNI', 'isPresent' => true]);

        $json = $this->actingAs($user)->getJson('/presence/partials')->assertOk()->json();

        $this->assertStringContainsString('class="fl-tuile adh-card is-present"', $json['presents']);
        $this->assertStringNotContainsString('depuis', $json['presents'], "pas d'heure d'arrivée sur les tuiles");
        $this->assertStringContainsString('class="fl-equipe adh-card is-present"', $json['team']);
        $this->assertStringContainsString('Aucun absent', $json['absents']);
    }

    public function test_pendant_les_fetes_l_accent_prend_la_couleur_de_noel(): void
    {
        $user = User::factory()->create();

        Carbon::setTestNow(Carbon::parse('2026-12-10 10:00:00'));
        $html = $this->actingAs($user)->get('/presence')->getContent();
        $this->assertStringContainsString('--tblr-primary: #c92a2a !important;', $html);

        $user->update(['theme_saison' => 'classique']);
        $html = $this->actingAs($user->fresh())->get('/presence')->getContent();
        $this->assertStringNotContainsString('--tblr-primary: #c92a2a !important;', $html);
    }

    public function test_initiales_et_couleur_par_situation(): void
    {
        $this->assertSame('CM', Situations::initiales('Camille MARTIN'));
        $this->assertSame('ÉL', Situations::initiales('  élodie de la LANDE '));
        $this->assertSame('T', Situations::initiales('Théo'));
        $this->assertSame('?', Situations::initiales(''));
        $this->assertSame(Situations::COULEURS['Étudiant'], Situations::couleur('Étudiant'));
        $this->assertSame(Situations::COULEUR_DEFAUT, Situations::couleur('Inconnue'));
        $this->assertSame(Situations::COULEUR_DEFAUT, Situations::couleur(null));
    }

    public function test_sans_photo_les_initiales_remplacent_l_avatar_par_defaut(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-20 10:00:00'));
        $user = User::factory()->create();
        $this->adherent(['nom_adh' => 'Adèle DURAND', 'isPresent' => true]);
        $this->adherent(['nom_adh' => 'Lina CHEVALIER', 'situation_adh' => 'Bénévole', 'isPresent' => false]);

        $html = $this->actingAs($user)->get('/presence')->assertOk()->getContent();

        $this->assertStringNotContainsString('default-avatar', $html);
        $etudiant = preg_quote(Situations::couleur('Étudiant'), '#');
        $benevole = preg_quote(Situations::couleur('Bénévole'), '#');
        $this->assertMatchesRegularExpression('#<span class="fl-tuile-img fl-initiales" style="background: '.$etudiant.';" aria-hidden="true">AD</span>#', $html);
        $this->assertMatchesRegularExpression('#<span class="fl-av fl-initiales" style="background: '.$benevole.';" aria-hidden="true">LC</span>#', $html);

        // Texte d'accueil à la place du nom de l'outil.
        $this->assertStringContainsString('Bienvenue à la MDNI', $html);
        $this->assertStringContainsString('Ravis de vous voir parmi nous !', $html);
        $this->assertStringNotContainsString('Bonjour, ravis', $html);
        $this->assertStringNotContainsString('fl-marque-nom', $html);

        // Synchronisation : même rendu.
        $json = $this->actingAs($user)->getJson('/presence/partials')->assertOk()->json();
        $this->assertStringContainsString('fl-initiales', $json['presents']);
        $this->assertStringContainsString('data-photo=""', $json['absents']);
    }

    public function test_le_tiroir_est_range_par_premiere_lettre_du_nom(): void
    {
        $this->assertSame('M', NomsAdherents::lettre('Camille MARTIN'));
        $this->assertSame('D', NomsAdherents::lettre('DUPONT Jean'));
        $this->assertSame('E', NomsAdherents::lettre('Zoé ÉVRARD'));
        $this->assertSame('#', NomsAdherents::lettre(''));

        $user = User::factory()->create();
        foreach (['Zoé ÉVRARD', 'Lina CHEVALIER', 'Marc BLANC', 'Nina BERTIN'] as $nom) {
            $this->adherent(['nom_adh' => $nom, 'isPresent' => false]);
        }

        $page = $this->actingAs($user)->get('/presence')->getContent();
        $tiroir = substr($page, strpos($page, 'id="absentsList"'));
        foreach ([$tiroir, $this->actingAs($user)->getJson('/presence/partials')->json('absents')] as $html) {
            preg_match_all('#<li class="fl-lettre"[^>]*>(.)</li>|data-nom="([^"]+)"#u', $html, $m, PREG_SET_ORDER);
            $suite = array_map(fn ($x) => ($x[1] ?? '') !== '' ? '['.$x[1].']' : $x[2], $m);
            $this->assertSame(['[B]', 'Nina BERTIN', 'Marc BLANC', '[C]', 'Lina CHEVALIER', '[E]', 'Zoé ÉVRARD'], array_slice($suite, 0, 7));
        }
    }

    public function test_la_situation_est_un_mini_badge_a_sa_couleur_sur_les_tuiles(): void
    {
        $user = User::factory()->create();
        $this->adherent(['nom_adh' => 'Hugo PETIT', 'situation_adh' => "Chef d'entreprise", 'isPresent' => true]);

        foreach ([$this->actingAs($user)->get('/presence')->getContent(),
                  $this->actingAs($user)->getJson('/presence/partials')->json('presents')] as $html) {
            $this->assertMatchesRegularExpression(
                '#<span class="fl-sit" style="--sit: '.preg_quote(Situations::couleur("Chef d'entreprise"), '#').';">Chef d(&\#039;|\')entreprise</span>\s*<span class="fl-sous">Calais</span>#',
                $html
            );
        }
    }

    public function test_le_floppy_la_propose_de_retablir_le_plein_ecran_apres_15_s_sans_interaction(): void
    {
        $user = User::factory()->create();

        $html = $this->actingAs($user)->get('/presence')->assertOk()->getContent();

        // Avis masqué au chargement, script d'armement sur 15 s, déclenché par un geste (exigence des navigateurs).
        $this->assertMatchesRegularExpression('#<div class="fl-plein-ecran" id="fl-plein-ecran"[^>]*hidden>#', $html);
        $this->assertStringContainsString('Plein écran désactivé', $html);
        $this->assertStringContainsString('const DELAI_MS = 15000;', $html);
        $this->assertStringContainsString('racine.requestFullscreen()', $html);
        $this->assertStringContainsString("document.addEventListener('pointerup', surGeste, true);", $html);
    }

    public function test_le_plein_ecran_automatique_ne_concerne_que_le_floppy_la(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/dashboard')->assertOk()->assertDontSee('fl-plein-ecran', false);
    }
}
