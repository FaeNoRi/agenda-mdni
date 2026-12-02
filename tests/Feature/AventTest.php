<?php

namespace Tests\Feature;

use App\Models\AventOuverture;
use App\Models\Evenements;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AventTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create(['name' => 'Camille']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function le(string $date): void
    {
        Carbon::setTestNow(Carbon::parse($date . ' 10:00:00'));
    }

    public function test_la_page_n_existe_qu_en_decembre(): void
    {
        $this->le('2026-11-30');
        $this->actingAs($this->user)->get('/avent')->assertNotFound();

        $this->le('2027-01-02');
        $this->actingAs($this->user)->get('/avent')->assertNotFound();

        $this->le('2026-12-01');
        $this->actingAs($this->user)->get('/avent')->assertOk()->assertSee("Le calendrier de l'avent du Floppy Bord", false)
            ->assertSee('id="avRetour"', false)
            ->assertDontSee("Fil d'Ariane", false)
            ->assertSee('<canvas id="avLampes">', false) // guirlande lumineuse en pixel art
            ->assertDontSee('av-legende', false); // pas de légende des catégories : elle dévoilerait le contenu des cases
    }

    public function test_un_invite_est_redirige(): void
    {
        $this->le('2026-12-05');
        $this->get('/avent')->assertRedirect('/login');
    }

    public function test_aucun_contenu_n_est_divulgue_dans_la_page(): void
    {
        $this->le('2026-12-09');
        AventOuverture::create(['user_id' => $this->user->id, 'annee' => 2026, 'jour' => 3]);

        $html = $this->actingAs($this->user)->get('/avent')->assertOk()->getContent();

        $this->assertStringContainsString(config('avent.cases.3.titre'), $html, 'une case ouverte montre son titre');
        $this->assertStringNotContainsString(config('avent.cases.4.titre'), $html, 'une case passée non ouverte reste cachée');
        $this->assertStringNotContainsString(config('avent.cases.10.titre'), $html, 'une case future reste cachée');
        $this->assertStringContainsString('data-jour="9" data-etat="jour"', $html);
        $this->assertStringContainsString('data-jour="10" data-etat="futur"', $html);
        $this->assertStringContainsString('data-jour="4" data-etat="a-ouvrir"', $html);
    }

    public function test_ouvrir_une_case_l_enregistre_et_renvoie_son_contenu(): void
    {
        $this->le('2026-12-09');

        $this->actingAs($this->user)->postJson('/avent/9/ouvrir')->assertOk()
            ->assertJson(['jour' => 9, 'categorie' => 'Raccourci', 'titre' => config('avent.cases.9.titre')])
            ->assertJsonPath('html', fn ($html) => str_contains($html, 'av-kbd'));

        // Deux fois la même case : une seule ligne.
        $this->actingAs($this->user)->postJson('/avent/9/ouvrir')->assertOk();
        $this->assertSame(1, AventOuverture::where('user_id', $this->user->id)->count());

        // Rattraper une case passée est permis.
        $this->actingAs($this->user)->postJson('/avent/2/ouvrir')->assertOk();
    }

    public function test_un_service_civique_peut_ouvrir_les_cases_et_choisir_son_theme(): void
    {
        $this->le('2026-12-02');
        $civique = User::factory()->create(['is_civique' => true]);

        $this->actingAs($civique)->get('/avent')->assertOk();
        $this->actingAs($civique)->postJson('/avent/2/ouvrir')->assertOk()->assertJson(['jour' => 2]);
        $this->assertSame(1, AventOuverture::where('user_id', $civique->id)->count());

        $this->actingAs($civique)->postJson('/user/saison', ['theme_saison' => 'classique', 'habillage_saison' => 'fixe'])->assertOk();
        $this->assertSame('classique', $civique->fresh()->theme_saison);
    }

    public function test_une_case_future_reste_fermee(): void
    {
        $this->le('2026-12-09');

        $this->actingAs($this->user)->postJson('/avent/10/ouvrir')->assertForbidden()
            ->assertJsonMissing(['titre' => config('avent.cases.10.titre')]);
        $this->actingAs($this->user)->postJson('/avent/25/ouvrir')->assertNotFound();
        $this->assertSame(0, AventOuverture::count());
    }

    public function test_les_cases_d_un_collegue_ne_comptent_pas(): void
    {
        $this->le('2026-12-09');
        $collegue = User::factory()->create();
        AventOuverture::create(['user_id' => $collegue->id, 'annee' => 2026, 'jour' => 9]);

        $html = $this->actingAs($this->user)->get('/avent')->getContent();

        $this->assertStringContainsString('data-jour="9" data-etat="jour"', $html);
    }

    public function test_le_bilan_du_24_decembre(): void
    {
        $this->le('2026-12-24');
        $binome = User::factory()->create(['name' => 'Sam']);

        foreach (['2026-03-14 09:00', '2026-03-14 14:00', '2026-06-02 10:00'] as $i => $debut) {
            $e = Evenements::create([
                'nom_event' => "Atelier {$i}", 'type_event' => 'Atelier', 'type_public' => 'Autres', 'desc_event' => 'x',
                'commanditaire_event' => 'MDNI', 'nbpart' => 4, 'facture' => 'Non', 'devis' => 'Non', 'objet' => 'Non', 'auteur' => 'T',
                'date_heure_debut' => $debut, 'date_heure_fin' => Carbon::parse($debut)->addHours(2),
            ]);
            $e->users()->attach([$this->user->id, $binome->id]);
        }
        // Un événement annulé ne compte pas.
        Evenements::create([
            'nom_event' => 'Annulé', 'type_event' => 'Annule', 'type_public' => 'Autres', 'desc_event' => 'x',
            'commanditaire_event' => 'MDNI', 'nbpart' => 4, 'facture' => 'Non', 'devis' => 'Non', 'objet' => 'Non', 'auteur' => 'T',
            'date_heure_debut' => '2026-05-05 10:00', 'date_heure_fin' => '2026-05-05 12:00',
        ])->users()->attach($this->user->id);

        $html = $this->actingAs($this->user)->postJson('/avent/24/ouvrir')->assertOk()
            ->assertJson(['categorie' => 'Bilan'])->json('html');

        $this->assertStringContainsString("Toute l'équipe en 2026", $html);
        $this->assertStringContainsString('Rien que pour toi', $html);
        $this->assertMatchesRegularExpression('/Tes événements<\/span><span class="avb-valeur">3</', $html);
        $this->assertMatchesRegularExpression('/Heures d&#039;animation<\/span><span class="avb-valeur">6 h</', $html);
        $this->assertStringContainsString('Sam', $html, 'le binôme de l\'année');
        $this->assertStringContainsString('14 mars', $html, 'la journée record');
        $this->assertStringContainsString('1 / 24', $html, 'les cases ouvertes');
    }

    public function test_le_mot_de_fin_d_annee_n_apparait_que_s_il_est_ecrit(): void
    {
        $this->le('2026-12-24');

        $html = $this->actingAs($this->user)->postJson('/avent/24/ouvrir')->json('html');
        $this->assertStringNotContainsString("Le petit mot de fin d'année", $html);

        config(['avent.message' => 'Merci à toutes et à tous !', 'avent.signature' => 'Clément']);
        $html = $this->actingAs($this->user)->postJson('/avent/24/ouvrir')->json('html');
        $this->assertStringContainsString("Le petit mot de fin d'année", $html);
        $this->assertStringContainsString('Merci à toutes et à tous !', $html);
    }

    public function test_le_bouton_avent_du_menu_et_sa_pastille(): void
    {
        $this->le('2026-11-30');
        $html = $this->actingAs($this->user)->get('/dashboard')->getContent();
        $this->assertStringNotContainsString('id="dockAvent"', $html);

        $this->le('2026-12-09');
        $html = $this->actingAs($this->user)->get('/dashboard')->getContent();
        $this->assertMatchesRegularExpression('/id="dockAvent"[^>]*data-avent-attente/', $html);
        $this->assertStringContainsString('id="sdAvent"', $html, 'aussi dans le speed dial');
        $this->assertStringContainsString('<span class="dock-cap" style="font-weight: 700;">Calendrier de l\'Avent</span>', $html, 'libellé en toutes lettres');

        $this->actingAs($this->user)->postJson('/avent/9/ouvrir')->assertOk();
        $html = $this->actingAs($this->user)->get('/dashboard')->getContent();
        $this->assertDoesNotMatchRegularExpression('/id="dockAvent"[^>]*data-avent-attente/', $html);

        // Après le 24 : le bouton reste (pour relire), sans pastille.
        $this->le('2026-12-28');
        $html = $this->actingAs($this->user)->get('/dashboard')->getContent();
        $this->assertStringContainsString('id="dockAvent"', $html);
        $this->assertDoesNotMatchRegularExpression('/id="dockAvent"[^>]*data-avent-attente/', $html);
    }
}
