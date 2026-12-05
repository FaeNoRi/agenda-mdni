<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ThemeSaisonTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function html(User $user, string $date): string
    {
        Carbon::setTestNow(Carbon::parse($date . ' 10:00:00'));

        return $this->actingAs($user)->get('/dashboard')->assertOk()->getContent();
    }

    public function test_le_decor_de_noel_suit_le_calendrier(): void
    {
        $user = User::factory()->create();

        $this->assertDoesNotMatchRegularExpression('/<html[^>]*data-noel=/', $this->html($user, '2026-11-30'));
        $this->assertStringNotContainsString('noel-guirlande', $this->html($user, '2026-11-30'));

        $html = $this->html($user, '2026-12-01');
        $this->assertMatchesRegularExpression('/<html[^>]*data-noel="complet"/', $html, 'habillage complet par défaut');
        $this->assertStringContainsString('class="noel-guirlande"', $html);
        $this->assertStringContainsString('id="noelNeige"', $html);
        $this->assertStringContainsString('Sapin de Noël et cadeaux en pixels', $html);
        $this->assertStringContainsString('class="noel-flocons-nav"', $html, 'flocons dans la barre de navigation');
        $this->assertStringNotContainsString('noel-flocons-nav', $this->html($user, '2026-11-30'));

        $this->assertMatchesRegularExpression('/<html[^>]*data-noel=/', $this->html($user, '2027-01-06'), 'jusqu\'au 6 janvier');
        $this->assertDoesNotMatchRegularExpression('/<html[^>]*data-noel=/', $this->html($user, '2027-01-07'));
    }

    public function test_la_guirlande_en_pixel_art_et_pas_de_liseré_vert(): void
    {
        $html = $this->html(User::factory()->create(), '2026-12-10');

        $this->assertStringContainsString('<canvas id="noelGuirlande"', $html, 'guirlande dessinée en pixel art');
        $this->assertMatchesRegularExpression('/data-reglages=\'\{[^\']*"graine":402[^\']*\}\'/', $html, "tirage retenu sur la planche d'essais");
        $this->assertStringNotContainsString('nav.bg-primary { border-bottom', $html, 'plus de ligne verte sous la barre');
    }

    public function test_les_couleurs_de_noel_remplacent_la_couleur_choisie_pendant_les_fetes(): void
    {
        $user = User::factory()->create(['theme' => 'menthe']);

        $html = $this->html($user, '2026-12-10');
        $this->assertStringContainsString('id="theme-noel"', $html);
        $this->assertMatchesRegularExpression('/html\[data-noel\]:not\(\[data-noel="off"\]\):root:root \{\s*--tblr-primary: #c92a2a !important;/', $html);
        $this->assertStringContainsString('--tblr-primary: #a9dfb0 !important;', $html, 'la couleur choisie reste en dessous, pour « Classique »');

        $this->assertStringNotContainsString('id="theme-noel"', $this->html($user, '2027-02-01'), 'hors fêtes : la couleur de l\'utilisateur');
    }

    public function test_le_theme_classique_coupe_le_decor(): void
    {
        $user = User::factory()->create(['theme_saison' => 'classique', 'habillage_saison' => 'complet']);

        $this->assertMatchesRegularExpression('/<html[^>]*data-noel="off"/', $this->html($user, '2026-12-10'));
    }

    public function test_l_habillage_choisi_est_pose_sur_la_page(): void
    {
        $user = User::factory()->create(['habillage_saison' => 'fixe']);
        $this->assertMatchesRegularExpression('/<html[^>]*data-noel="fixe"/', $this->html($user, '2026-12-10'));

        $user->update(['habillage_saison' => 'discret']);
        $this->assertMatchesRegularExpression('/<html[^>]*data-noel="discret"/', $this->html($user, '2026-12-10'));
    }

    public function test_enregistrer_le_theme_du_site(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-10 10:00:00'));
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/user/saison', ['theme_saison' => 'auto', 'habillage_saison' => 'fixe'])
            ->assertOk()->assertJson(['habillage' => 'fixe']);
        $this->assertSame('fixe', $user->fresh()->habillage_saison);

        $this->actingAs($user)->postJson('/user/saison', ['theme_saison' => 'classique', 'habillage_saison' => 'fixe'])
            ->assertOk()->assertJson(['habillage' => 'off']);
        $this->assertSame('classique', $user->fresh()->theme_saison);
    }

    public function test_un_choix_inconnu_est_refuse(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/user/saison', ['theme_saison' => 'halloween', 'habillage_saison' => 'complet'])->assertUnprocessable();
        $this->actingAs($user)->postJson('/user/saison', ['theme_saison' => 'auto', 'habillage_saison' => 'paillettes'])->assertUnprocessable();
        $this->assertSame('auto', $user->fresh()->theme_saison);
    }

    public function test_un_invite_ne_peut_pas_changer_le_theme(): void
    {
        $this->postJson('/user/saison', ['theme_saison' => 'auto', 'habillage_saison' => 'complet'])->assertUnauthorized();
    }

    public function test_le_profil_propose_le_theme_du_site(): void
    {
        $user = User::factory()->create(['habillage_saison' => 'discret']);

        $this->actingAs($user)->get('/profile')->assertOk()
            ->assertSee('Thème du site')
            ->assertSee('data-theme-saison="auto" aria-pressed="true"', false)
            ->assertSee('data-habillage-saison="discret" aria-pressed="true"', false)
            ->assertSee('Habillage de la saison');
    }

    public function test_le_floppy_la_a_le_meme_decor_pendant_les_fetes(): void
    {
        $user = User::factory()->create();

        Carbon::setTestNow(Carbon::parse('2026-12-10 10:00:00'));
        $html = $this->actingAs($user)->get('/presence')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<html[^>]*data-noel="complet"/', $html);
        $this->assertStringContainsString('<canvas id="noelGuirlande"', $html, 'guirlande sous la barre');
        $this->assertStringContainsString('class="noel-flocons-nav"', $html, 'flocons dans la barre');
        $this->assertStringContainsString('noel-bas noel-bas--fixe', $html, 'sapin et sol enneigé en bandeau fixe');
        $this->assertStringContainsString('id="noelNeige"', $html, 'neige qui tombe');

        // Hors saison, ou avec le thème « Classique » : aucun décor.
        Carbon::setTestNow(Carbon::parse('2026-11-30 10:00:00'));
        $this->assertStringNotContainsString('noelGuirlande', $this->actingAs($user)->get('/presence')->getContent());
        Carbon::setTestNow(Carbon::parse('2026-12-10 10:00:00'));
        $user->update(['theme_saison' => 'classique']);
        $this->assertStringNotContainsString('noelGuirlande', $this->actingAs($user->fresh())->get('/presence')->getContent());
    }
}
