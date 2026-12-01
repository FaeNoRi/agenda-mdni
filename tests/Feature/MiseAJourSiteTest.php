<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\VersionSite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class MiseAJourSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_page_porte_sa_version_et_l_encart_est_cache(): void
    {
        VersionSite::oublier();
        $html = $this->actingAs(User::factory()->create())->get('/dashboard')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/id="miseAJour"[^>]*data-version="' . VersionSite::actuelle() . '" hidden/', $html);
        $this->assertStringContainsString('Site mis à jour', $html);
        $this->assertStringContainsString('Actualiser', $html);
    }

    public function test_le_serveur_donne_la_version_en_ligne(): void
    {
        VersionSite::oublier();

        $this->getJson('/version-site')->assertOk()
            ->assertExactJson(['version' => VersionSite::actuelle()])
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_la_version_change_quand_un_fichier_est_envoye(): void
    {
        $dossier = storage_path('framework/testing/version-' . uniqid());
        File::ensureDirectoryExists($dossier);
        File::put("{$dossier}/a.php", 'a');
        touch("{$dossier}/a.php", 1_700_000_000);

        $avant = VersionSite::calculer([$dossier]);
        $this->assertSame($avant, VersionSite::calculer([$dossier]), 'stable tant que rien ne change');

        touch("{$dossier}/a.php", 1_700_000_500);   // fichier remplacé par FTP
        $apres = VersionSite::calculer([$dossier]);
        $this->assertNotSame($avant, $apres);

        File::put("{$dossier}/b.php", 'b');          // fichier ajouté
        touch("{$dossier}/b.php", 1_600_000_000);
        $this->assertNotSame($apres, VersionSite::calculer([$dossier]));

        File::deleteDirectory($dossier);
    }
}
