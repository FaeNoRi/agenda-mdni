<?php

namespace Tests\Feature;

use App\Models\Projet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Premier affichage sans « saut » visuel :
 *  - rien n'est écrit avant <!DOCTYPE html> (sinon la page passe en mode quirks) ;
 *  - les boutons repris par le dock sont masqués dès le <head>, sans attendre les scripts de fin de page ;
 *  - le dock est placé avant les scripts externes (bloquants).
 */
class ChargementSansFlashTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config(['features.projets_taches' => true]);
        $this->admin = User::factory()->create(['is_admin' => true]);
    }

    public function test_les_pages_commencent_par_le_doctype(): void
    {
        $projet = Projet::factory()->create();

        foreach (['/dashboard', '/projets', '/taches', "/projets/{$projet->id}", '/evenements', '/profile'] as $url) {
            $html = $this->actingAs($this->admin)->get($url)->assertOk()->getContent();

            $this->assertStringStartsWith('<!DOCTYPE html>', ltrim($html), "$url : du contenu précède le doctype (mode quirks).");
        }
    }

    public function test_les_styles_du_tableau_de_bord_et_des_projets_sont_dans_le_head(): void
    {
        foreach (['/dashboard' => '#dayNavGroup', '/projets' => '.pt-kpi'] as $url => $selecteur) {
            $html = $this->actingAs($this->admin)->get($url)->getContent();
            $head = strstr($html, '</head>', true);

            $this->assertStringContainsString($selecteur, $head, "$url : styles de la page absents du <head>.");
        }
    }

    public function test_les_boutons_du_dock_sont_masques_des_le_head(): void
    {
        $html = $this->actingAs($this->admin)->get('/dashboard')->getContent();
        $head = strstr($html, '</head>', true);

        $this->assertStringContainsString("document.documentElement.classList.add('js')", $head);
        $this->assertStringContainsString('html.js [data-dock-plus], html.js [data-dock-filtres], html.js .js-nav-bell { display: none !important; }', $head);
        $this->assertStringContainsString('[x-cloak] { display: none !important; }', $head);
    }

    public function test_le_dock_precede_les_scripts_externes(): void
    {
        $html = $this->actingAs($this->admin)->get('/dashboard')->getContent();

        $dock = strpos($html, 'id="dock"');
        $jquery = strpos($html, 'code.jquery.com/jquery');

        $this->assertNotFalse($dock);
        $this->assertNotFalse($jquery);
        $this->assertLessThan($jquery, $dock, 'Le dock doit être rendu avant les scripts externes.');
    }
}
