<?php

namespace Tests\Feature;

use App\Models\Adherents;
use App\Models\ChangementHoraire;
use App\Models\Conge;
use App\Models\Evenements;
use App\Models\ExportHistorique;
use App\Models\ExportModele;
use App\Models\PresenceDay;
use App\Models\Projet;
use App\Models\Tache;
use App\Models\User;
use App\Services\Export\ExportRegistre;
use App\Services\Export\ExportService;
use App\Support\ExportPeriode;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Page Exporter : registre en liste blanche, périodes, exports tout prêts, modèles, historique, e-mail. */
class ExportPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Vendredi 11 décembre 2026.
        $this->travelTo(CarbonImmutable::parse('2026-12-11 10:00:00', 'Europe/Paris'));
    }

    // ---------- Aides ----------

    private function user(array $attrs = []): User
    {
        return User::factory()->create($attrs);
    }

    private function evenement(array $o = []): Evenements
    {
        return Evenements::create(array_merge([
            'nom_event' => 'Atelier test', 'type_event' => 'Atelier', 'type_public' => 'Grand Public',
            'desc_event' => 'x', 'commanditaire_event' => 'MDNI', 'nbpart' => 5,
            'facture' => 'Non', 'devis' => 'Non', 'objet' => 'Non', 'auteur' => 'T',
            'date_heure_debut' => '2026-11-10 10:00:00', 'date_heure_fin' => '2026-11-10 12:00:00',
        ], $o));
    }

    private function adherent(string $nom, string $situation = 'Étudiant', array $o = []): Adherents
    {
        return Adherents::create(array_merge([
            'nom_adh' => $nom, 'situation_adh' => $situation, 'dom_adh' => 'Calais',
            'date_adh' => '2026-09-14', 'isCGU' => true, 'isPresent' => false,
        ], $o));
    }

    private function presence(Adherents $a, string $date, string $heure = '09:15:00'): void
    {
        PresenceDay::create(['adherent_id' => $a->id, 'date' => $date, 'first_checkin_at' => "{$date} {$heure}", 'source' => 'presence_ui']);
    }

    /** Tableau (en-têtes et lignes) d'un export tout prêt, calculé sans passer par le fichier. */
    private function lignesDuPret(string $cle, string $periode = 'mois_prec'): array
    {
        $spec = ExportRegistre::specPret($cle, $periode, null, null);
        $demande = ExportRegistre::normaliser($spec, $this->user());

        return app(ExportService::class)->tableau($demande);
    }

    private function corps(array $o = []): array
    {
        return array_merge(['source' => 'evenements', 'periode' => 'mois_prec', 'format' => 'csv'], $o);
    }

    // ---------- Accès ----------

    public function test_toutes_les_routes_d_export_exigent_une_connexion(): void
    {
        $this->get('/export')->assertRedirect('/login');
        $this->postJson('/export/apercu', $this->corps())->assertUnauthorized();
        $this->post('/export/telecharger', $this->corps())->assertRedirect('/login');
        $this->postJson('/export/envoyer', $this->corps())->assertUnauthorized();
        $this->get('/export/prets/locations?periode=mois')->assertRedirect('/login');
        $this->postJson('/export/modeles', $this->corps(['nom' => 'x']))->assertUnauthorized();
        $this->get('/export/historique')->assertRedirect('/login');
        // Les anciennes routes génériques n'existent plus.
        $this->get('/export/columns/User')->assertNotFound();
        $this->post('/export', ['model' => 'User', 'columns' => ['password']])->assertStatus(405);
    }

    public function test_la_page_s_affiche_avec_les_deux_poles_et_les_cartes(): void
    {
        $reponse = $this->actingAs($this->user())->get('/export')->assertOk();

        $reponse->assertSee('Exports tout prêts');
        $reponse->assertSee("Modèles de l'équipe", false);
        $reponse->assertSee('Mes derniers exports');
        $reponse->assertSee('Export sur mesure');
        $reponse->assertSee('function exportPage', false);
        $reponse->assertSee('fracture-numerique', false);
        $reponse->assertSee('var(--tblr-primary)', false);
    }

    // ---------- Liste blanche ----------

    public function test_une_source_inconnue_est_refusee(): void
    {
        $u = $this->user();
        foreach (['users', 'User', 'evenements; DROP TABLE users', '../.env', ''] as $source) {
            $this->actingAs($u)->postJson('/export/apercu', $this->corps(['source' => $source]))->assertStatus(422);
        }
    }

    public function test_une_colonne_inconnue_est_refusee(): void
    {
        $this->actingAs($this->user())->postJson('/export/apercu', $this->corps(['colonnes' => ['nom', 'password']]))
            ->assertStatus(422)->assertJsonValidationErrors('colonnes');
        $this->actingAs($this->user())->postJson('/export/apercu', $this->corps(['colonnes' => []]))
            ->assertStatus(422)->assertJsonValidationErrors('colonnes');
    }

    public function test_un_filtre_ou_une_valeur_de_filtre_inconnu_est_refuse(): void
    {
        $u = $this->user();
        $this->actingAs($u)->postJson('/export/apercu', $this->corps(['filtres' => ['nom_event' => 'x']]))
            ->assertStatus(422)->assertJsonValidationErrors('filtres');
        $this->actingAs($u)->postJson('/export/apercu', $this->corps(['filtres' => ['types' => ["Atelier' OR '1'='1"]]]))
            ->assertStatus(422)->assertJsonValidationErrors('filtres.types');
        $this->actingAs($u)->postJson('/export/apercu', $this->corps(['filtres' => ['animateur' => '1 OR 1=1']]))
            ->assertStatus(422)->assertJsonValidationErrors('filtres.animateur');
        $this->actingAs($u)->postJson('/export/apercu', $this->corps(['filtres' => ['types' => 'Atelier']]))
            ->assertStatus(422);
    }

    public function test_format_et_periode_inconnus_ou_dates_incoherentes_sont_refuses(): void
    {
        $u = $this->user();
        $this->actingAs($u)->postJson('/export/apercu', $this->corps(['format' => 'docx']))->assertStatus(422);
        $this->actingAs($u)->postJson('/export/apercu', $this->corps(['periode' => 'hier']))->assertStatus(422);
        $this->actingAs($u)->postJson('/export/apercu', $this->corps(['periode' => 'perso']))->assertStatus(422);
        $this->actingAs($u)->postJson('/export/apercu', $this->corps(['periode' => 'perso', 'du' => '2026-11-10', 'au' => '2026-11-01']))->assertStatus(422);
        $this->actingAs($u)->postJson('/export/apercu', $this->corps(['periode' => 'perso', 'du' => '10/11/2026', 'au' => '2026-11-30']))->assertStatus(422);
        $this->actingAs($u)->postJson('/export/apercu', $this->corps(['periode' => 'perso', 'du' => '2026-11-01', 'au' => '2026-11-30']))->assertOk();
    }

    public function test_les_projets_sont_reserves_a_qui_a_acces_au_module(): void
    {
        config(['features.projets_taches' => false]);

        $this->actingAs($this->user())->postJson('/export/apercu', $this->corps(['source' => 'projets']))->assertStatus(422);
        $this->actingAs($this->user(['is_admin' => true]))->postJson('/export/apercu', $this->corps(['source' => 'projets']))->assertOk();

        $page = $this->actingAs($this->user())->get('/export')->assertOk()->getContent();
        $this->assertStringNotContainsString('Projets et tâches', $page);
    }

    // ---------- Périodes ----------

    public function test_calcul_des_periodes(): void
    {
        $now = CarbonImmutable::parse('2026-12-11 10:00:00', 'Europe/Paris');
        $texte = fn (string $id) => ExportPeriode::resoudre($id, null, null, $now)['texte'];

        $this->assertSame('du 07/12 au 13/12/2026', $texte('semaine'));
        $this->assertSame('du 01/12 au 31/12/2026', $texte('mois'));
        $this->assertSame('du 01/11 au 30/11/2026', $texte('mois_prec'));
        $this->assertSame('du 01/10 au 31/12/2026', $texte('trimestre'));
        $this->assertSame('du 01/09/2026 au 31/08/2027', $texte('scolaire'));
        $this->assertSame('du 01/01 au 31/12/2026', $texte('civile'));
        $this->assertSame('Année scolaire 2026-2027', ExportPeriode::resoudre('scolaire', null, null, $now)['label']);

        // Avant septembre, l'année scolaire a commencé l'année précédente ; en janvier, « mois précédent » = décembre.
        $janvier = CarbonImmutable::parse('2027-01-15 08:00:00', 'Europe/Paris');
        $this->assertSame('du 01/09/2026 au 31/08/2027', ExportPeriode::resoudre('scolaire', null, null, $janvier)['texte']);
        $this->assertSame('du 01/12 au 31/12/2026', ExportPeriode::resoudre('mois_prec', null, null, $janvier)['texte']);

        $perso = ExportPeriode::resoudre('perso', '2026-11-03', '2026-11-20');
        $this->assertSame('du 03/11 au 20/11/2026', $perso['texte']);
        $this->assertSame('2026-11-20 23:59:59', $perso['fin']->format('Y-m-d H:i:s'));
        $this->assertSame('Europe/Paris', $perso['debut']->timezoneName);
    }

    public function test_une_periode_invalide_leve_une_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        ExportPeriode::resoudre('perso', '2026-11-20', '2026-11-03');
    }

    // ---------- Chaque source exporte dans chaque format ----------

    public static function sourcesEtFormats(): array
    {
        $cas = [];
        foreach (['evenements', 'ateliers', 'conges', 'projets', 'presences', 'frequentation', 'adherents'] as $s) {
            foreach (['xlsx', 'csv', 'pdf'] as $f) {
                $cas["$s $f"] = [$s, $f];
            }
        }

        return $cas;
    }

    private function jeuDeDonnees(): void
    {
        $anim = $this->user(['name' => 'Julie']);
        $this->evenement(['nom_event' => 'Atelier 3D', 'nbpart' => 12])->users()->attach($anim->id);
        $this->evenement(['nom_event' => 'Annulée', 'type_event' => 'Annule']);
        Conge::create(['user_id' => $anim->id, 'start' => '2026-11-02 00:00:00', 'end' => '2026-11-06 00:00:00']);
        ChangementHoraire::create(['user_id' => $anim->id, 'type_chgmt' => 'change', 'old_start' => '2026-11-13 09:00:00', 'old_end' => '2026-11-13 12:00:00', 'new_start' => '2026-11-13 14:00:00', 'new_end' => '2026-11-13 17:00:00']);
        $projet = Projet::factory()->create(['nom' => 'Fête du numérique']);
        Tache::factory()->create(['projet_id' => $projet->id, 'titre' => 'Affiches', 'date_limite' => '2026-11-27'])->responsables()->attach($anim->id);
        $marie = $this->adherent('Marie DUPONT');
        $this->presence($marie, '2026-11-02');
        $this->presence($marie, '2026-11-03');
    }

    #[DataProvider('sourcesEtFormats')]
    public function test_chaque_source_s_exporte_dans_chaque_format(string $source, string $format): void
    {
        $this->jeuDeDonnees();

        $reponse = $this->actingAs($this->user(['is_admin' => true]))->post('/export/telecharger', $this->corps(['source' => $source, 'format' => $format]))->assertOk();

        $contenu = $reponse->getContent();
        $this->assertStringContainsString('attachment; filename=', $reponse->headers->get('Content-Disposition'));
        match ($format) {
            'xlsx' => $this->assertStringStartsWith('PK', $contenu),
            'pdf' => $this->assertStringStartsWith('%PDF', $contenu),
            'csv' => $this->assertStringStartsWith("\xEF\xBB\xBF", $contenu),
        };
    }

    public function test_le_csv_est_en_francais_avec_point_virgule_et_dates_fr(): void
    {
        $this->evenement(['nom_event' => 'Atelier 3D', 'nbpart' => 12, 'type_event' => 'FN-Atelier']);

        $csv = $this->actingAs($this->user())->post('/export/telecharger', $this->corps(['colonnes' => ['date_debut', 'nom', 'type', 'participants'], 'dates_fr' => true]))->assertOk()->getContent();
        $lignes = explode("\n", trim(substr($csv, 3)));

        $this->assertSame('"Date de début";"Nom de l\'événement";Type;Participants', trim($lignes[0]));
        $this->assertSame('"10/11/2026 10:00";"Atelier 3D";FN-Atelier;12', trim($lignes[1]));

        $iso = $this->actingAs($this->user())->post('/export/telecharger', $this->corps(['colonnes' => ['date_debut'], 'dates_fr' => false]))->getContent();
        $this->assertStringContainsString('2026-11-10 10:00', $iso);
    }

    public function test_les_cellules_qui_ressemblent_a_une_formule_sont_neutralisees(): void
    {
        $this->evenement(['nom_event' => '=HYPERLINK("http://x")']);

        $csv = $this->actingAs($this->user())->post('/export/telecharger', $this->corps(['colonnes' => ['nom']]))->getContent();

        $this->assertStringContainsString("'=HYPERLINK", $csv);
    }

    public function test_la_feuille_synthese_est_ajoutee_a_l_excel(): void
    {
        $this->evenement(['nbpart' => 12]);
        $this->evenement(['type_event' => 'Location', 'nbpart' => 0]);

        $reponse = $this->actingAs($this->user())->post('/export/telecharger', $this->corps(['format' => 'xlsx', 'synthese' => true]))->assertOk();
        $fichier = tempnam(sys_get_temp_dir(), 'xl').'.xlsx';
        file_put_contents($fichier, $reponse->getContent());
        $classeur = IOFactory::load($fichier);
        unlink($fichier);

        $this->assertSame(['Données', 'Synthèse'], $classeur->getSheetNames());
        $synthese = $classeur->getSheetByName('Synthèse')->toArray();
        $this->assertSame('Par type', $synthese[0][0]);
        $this->assertContains('Novembre 2026', array_column($synthese, 0));
        $this->assertSame('Date de début', $classeur->getSheetByName('Données')->getCell('A1')->getValue());
    }

    public function test_pas_de_synthese_hors_excel(): void
    {
        $d = ExportRegistre::normaliser($this->corps(['format' => 'csv', 'synthese' => true]), $this->user());
        $this->assertFalse($d->synthese);
    }

    public function test_l_apercu_renvoie_le_nombre_de_lignes_et_les_quatre_premieres(): void
    {
        for ($i = 1; $i <= 6; $i++) {
            $this->evenement(['nom_event' => "Atelier $i", 'date_heure_debut' => "2026-11-0$i 10:00:00", 'date_heure_fin' => "2026-11-0$i 11:00:00"]);
        }
        $this->evenement(['nom_event' => 'Hors période', 'date_heure_debut' => '2026-10-31 23:00:00', 'date_heure_fin' => '2026-11-01 01:00:00']);

        $r = $this->actingAs($this->user())->postJson('/export/apercu', $this->corps(['colonnes' => ['nom', 'type']]))->assertOk();

        $r->assertJsonPath('nombre', 6)->assertJsonPath('unite', 'événements')->assertJsonPath('personnel', false);
        $this->assertCount(4, $r->json('lignes'));
        $this->assertSame(["Nom de l'événement", 'Type'], $r->json('entetes'));
        $this->assertSame('du 01/11 au 30/11/2026', $r->json('periode'));
    }

    public function test_l_apercu_signale_les_donnees_personnelles_des_sources_floppy_la(): void
    {
        $this->actingAs($this->user())->postJson('/export/apercu', $this->corps(['source' => 'presences']))->assertOk()->assertJsonPath('personnel', true);
    }

    // ---------- Filtres ----------

    public function test_les_evenements_annules_sont_exclus_sauf_si_on_les_inclut(): void
    {
        $this->evenement(['nom_event' => 'Normal']);
        $this->evenement(['nom_event' => 'Annulé un', 'type_event' => 'Annule']);
        $this->evenement(['nom_event' => 'Annulé deux', 'type_event' => 'Annulé']);
        $u = $this->user();

        $this->actingAs($u)->postJson('/export/apercu', $this->corps())->assertJsonPath('nombre', 1);
        $this->actingAs($u)->postJson('/export/apercu', $this->corps(['filtres' => ['annules' => []]]))->assertJsonPath('nombre', 3);
    }

    public function test_filtre_par_animateur_et_par_type_de_public(): void
    {
        $julie = $this->user(['name' => 'Julie']);
        $this->evenement(['nom_event' => 'A', 'type_public' => 'CLSH'])->users()->attach($julie->id);
        $this->evenement(['nom_event' => 'B', 'type_public' => 'Lycée']);
        $this->evenement(['nom_event' => 'C', 'type_event' => 'Réunion', 'type_public' => 'Autres']);
        $u = $this->user();

        $this->actingAs($u)->postJson('/export/apercu', $this->corps(['filtres' => ['animateur' => (string) $julie->id]]))->assertJsonPath('nombre', 1);
        // Le public ne restreint que les ateliers : la réunion reste.
        $r = $this->actingAs($u)->postJson('/export/apercu', $this->corps(['colonnes' => ['nom'], 'filtres' => ['publics' => ['CLSH']]]));
        $this->assertSame([['A'], ['C']], $r->json('lignes'));
    }

    public function test_presences_l_equipe_est_exclue_par_defaut(): void
    {
        $this->presence($this->adherent('Marie DUPONT'), '2026-11-02');
        $this->presence($this->adherent('Karim EQUIPE', 'MDNI'), '2026-11-02');
        $u = $this->user();

        $this->actingAs($u)->postJson('/export/apercu', $this->corps(['source' => 'presences']))->assertJsonPath('nombre', 1);
        $tout = array_keys(\App\Support\Situations::COULEURS);
        $this->actingAs($u)->postJson('/export/apercu', $this->corps(['source' => 'presences', 'filtres' => ['situations' => $tout]]))->assertJsonPath('nombre', 2);
    }

    public function test_presences_heure_d_arrivee_et_bornes_de_la_periode(): void
    {
        $a = $this->adherent('Marie DUPONT');
        $this->presence($a, '2026-11-30', '08:45:00');
        $this->presence($a, '2026-12-01');
        $this->presence($a, '2026-10-31');

        $r = $this->actingAs($this->user())->postJson('/export/apercu', $this->corps(['source' => 'presences']))->assertOk();

        $this->assertSame(1, $r->json('nombre'));
        $this->assertSame(['30/11/2026', 'Marie DUPONT', 'Étudiant', '08:45'], $r->json('lignes')[0]);
    }

    public function test_frequentation_par_mois_et_venues_minimum(): void
    {
        $a = $this->adherent('Marie DUPONT');
        $b = $this->adherent('Paul MARTIN', 'Bénévole');
        foreach (['2026-11-02', '2026-11-03', '2026-11-04'] as $j) {
            $this->presence($a, $j);
        }
        $this->presence($b, '2026-11-05');
        $u = $this->user();

        $r = $this->actingAs($u)->postJson('/export/apercu', $this->corps(['source' => 'frequentation', 'periode' => 'perso', 'du' => '2026-10-01', 'au' => '2026-11-30']))->assertOk();
        $this->assertSame(2, $r->json('nombre'));
        $this->assertSame(['Marie DUPONT', 'Étudiant', 'Novembre 2026', 3, '04/11/2026'], $r->json('lignes')[0]);

        $r = $this->actingAs($u)->postJson('/export/apercu', $this->corps(['source' => 'frequentation', 'filtres' => ['venues_min' => '2']]));
        $this->assertSame(1, $r->json('nombre'));
        $this->assertSame('Marie DUPONT', $r->json('lignes')[0][0]);
    }

    public function test_adherents_filtre_cgu_et_pas_de_periode(): void
    {
        $this->adherent('Marie DUPONT', 'Étudiant', ['date_adh' => '2020-01-01']);
        $this->adherent('Paul MARTIN', 'Bénévole', ['isCGU' => false]);
        $u = $this->user();

        $this->actingAs($u)->postJson('/export/apercu', $this->corps(['source' => 'adherents']))->assertJsonPath('nombre', 2)->assertJsonPath('periode', 'Toute la liste');
        $this->actingAs($u)->postJson('/export/apercu', $this->corps(['source' => 'adherents', 'filtres' => ['cgu' => ['signees']]]))->assertJsonPath('nombre', 1);
    }

    public function test_conges_et_horaires_projets_et_bilan(): void
    {
        $this->jeuDeDonnees();
        $this->evenement(['nom_event' => 'Scolaire', 'type_event' => 'Ateliers - Scolaires', 'type_public' => 'Collège', 'nbpart' => 24]);
        $u = $this->user(['is_admin' => true]);

        $r = $this->actingAs($u)->postJson('/export/apercu', $this->corps(['source' => 'conges']))->assertOk();
        $this->assertSame(2, $r->json('nombre'));
        $this->assertSame(['Julie', 'Congé', '02/11/2026', '06/11/2026', 5], $r->json('lignes')[0]);
        $this->actingAs($u)->postJson('/export/apercu', $this->corps(['source' => 'conges', 'filtres' => ['inclure' => ['horaires']]]))->assertJsonPath('nombre', 1);

        $r = $this->actingAs($u)->postJson('/export/apercu', $this->corps(['source' => 'projets']))->assertOk();
        $this->assertSame(['Fête du numérique', 'Affiches', 'Julie', '27/11/2026', 'À faire'], $r->json('lignes')[0]);

        $r = $this->actingAs($u)->postJson('/export/apercu', $this->corps(['source' => 'ateliers']))->assertOk();
        $this->assertSame(2, $r->json('nombre'));
        $this->assertSame(['Novembre 2026', 'Atelier', 'Grand Public', 1, 12, 12], array_slice($r->json('lignes')[0], 0, 6));
    }

    // ---------- Exports tout prêts ----------

    private function jeuAteliers(): void
    {
        $this->evenement(['nom_event' => 'GP atelier', 'type_event' => 'Atelier', 'type_public' => 'Grand Public']);
        $this->evenement(['nom_event' => 'GP scolaire', 'type_event' => 'Ateliers - Scolaires', 'type_public' => 'Grand Public']);
        $this->evenement(['nom_event' => 'CLSH atelier', 'type_event' => 'Atelier', 'type_public' => 'CLSH']);
        $this->evenement(['nom_event' => 'Primaire', 'type_event' => 'Ateliers - Scolaires', 'type_public' => 'École Primaire']);
        $this->evenement(['nom_event' => 'Lycée', 'type_event' => 'Ateliers - Scolaires', 'type_public' => 'Lycée']);
        $this->evenement(['nom_event' => 'Location salle', 'type_event' => 'Location', 'type_public' => 'Autres']);
        $this->evenement(['nom_event' => 'FN rdv', 'type_event' => 'FN-RDV', 'type_public' => 'Autres']);
        $this->evenement(['nom_event' => 'FN atelier', 'type_event' => 'FN-Atelier', 'type_public' => 'Autres']);
        $this->evenement(['nom_event' => 'Annulée', 'type_event' => 'Annule', 'type_public' => 'Grand Public']);
        $this->evenement(['nom_event' => 'Hors période', 'date_heure_debut' => '2026-09-10 10:00:00', 'date_heure_fin' => '2026-09-10 11:00:00']);
    }

    private function nomsDuPret(string $cle): array
    {
        $t = $this->lignesDuPret($cle);
        $i = array_search("Nom de l'événement", $t['entetes'], true);

        return array_column($t['lignes'], $i);
    }

    public function test_les_exports_tout_prets_appliquent_leurs_filtres(): void
    {
        $this->jeuAteliers();

        $this->assertEqualsCanonicalizing(['GP atelier', 'GP scolaire'], $this->nomsDuPret('ateliers-grand-public'));
        $this->assertSame(['CLSH atelier'], $this->nomsDuPret('ateliers-clsh'));
        $this->assertEqualsCanonicalizing(['Primaire', 'Lycée'], $this->nomsDuPret('ateliers-scolaires'));
        $this->assertSame(['Location salle'], $this->nomsDuPret('locations'));
        $this->assertEqualsCanonicalizing(['FN rdv', 'FN atelier'], $this->nomsDuPret('fracture-numerique'));

        $tous = $this->nomsDuPret('tous-evenements');
        $this->assertCount(8, $tous, 'tous les types, annulés et hors période exclus');
        $this->assertNotContains('Annulée', $tous);
        $this->assertNotContains('Hors période', $tous);
    }

    public function test_les_autres_exports_tout_prets_et_leur_format(): void
    {
        $this->jeuAteliers();

        $this->assertSame('pdf', ExportRegistre::prets()['planning']['format']);
        $this->assertSame('xlsx', ExportRegistre::prets()['bilan-ateliers']['format']);
        $this->assertSame(['Mois', 'Type', 'Type de public', "Nombre d'ateliers", 'Participants', 'Moyenne par atelier'], $this->lignesDuPret('bilan-ateliers')['entetes']);
        $this->assertSame('Date de début', $this->lignesDuPret('planning')['entetes'][0]);
        $this->assertSame(['Adhérent', 'Situation', 'Mois', 'Nombre de venues', 'Dernière venue'], $this->lignesDuPret('frequentation')['entetes']);
        $this->assertCount(9, ExportRegistre::prets());
    }

    public function test_telecharger_un_export_tout_pret_et_periode_obligatoire(): void
    {
        $this->jeuAteliers();
        $u = $this->user();

        $r = $this->actingAs($u)->get('/export/prets/locations?periode=mois_prec')->assertOk();
        $this->assertStringStartsWith('PK', $r->getContent());
        $this->assertStringContainsString('evenements_2026-11-01_au_2026-11-30.xlsx', $r->headers->get('Content-Disposition'));

        $this->actingAs($u)->get('/export/prets/planning?periode=mois_prec')->assertOk();
        $this->actingAs($u)->get('/export/prets/inconnu?periode=mois')->assertNotFound();
        $this->actingAs($u)->get('/export/prets/locations')->assertSessionHasErrors('periode');
        $this->actingAs($u)->get('/export/prets/locations?periode=perso&du=2026-11-01')->assertSessionHasErrors('au');
    }

    // ---------- Modèles ----------

    public function test_crud_des_modeles_partages(): void
    {
        $julie = $this->user(['name' => 'Julie']);
        $karim = $this->user(['name' => 'Karim']);

        $r = $this->actingAs($julie)->postJson('/export/modeles', $this->corps(['nom' => 'Bilan scolaire', 'format' => 'xlsx', 'colonnes' => ['nom', 'type']]))->assertOk();
        $id = $r->json('modele.id');
        $this->assertSame('Julie', $r->json('modele.auteur'));
        $this->assertSame('Mois précédent', $r->json('modele.periode'));
        $this->assertSame(['nom', 'type'], ExportModele::find($id)->parametres['colonnes']);

        // Visible par un collègue, qui peut le télécharger et le modifier.
        $this->actingAs($karim)->get('/export')->assertSee('Bilan scolaire');
        $this->actingAs($karim)->get("/export/modeles/{$id}")->assertOk();
        $this->actingAs($karim)->putJson("/export/modeles/{$id}", $this->corps(['nom' => 'Bilan 2', 'format' => 'csv']))->assertOk();
        $this->assertSame('Bilan 2', ExportModele::find($id)->nom);
        $this->assertSame('csv', ExportModele::find($id)->parametres['format']);

        $this->actingAs($karim)->deleteJson("/export/modeles/{$id}")->assertOk();
        $this->assertNull(ExportModele::find($id));
    }

    public function test_un_modele_exige_un_nom_et_des_parametres_valides(): void
    {
        $u = $this->user();
        $this->actingAs($u)->postJson('/export/modeles', $this->corps())->assertStatus(422)->assertJsonValidationErrors('nom');
        $this->actingAs($u)->postJson('/export/modeles', $this->corps(['nom' => 'x', 'source' => 'users']))->assertStatus(422);
        $this->assertSame(0, ExportModele::count());
    }

    public function test_le_service_civique_peut_exporter_mais_pas_creer_de_modele(): void
    {
        $civique = $this->user(['is_civique' => true]);

        $this->actingAs($civique)->get('/export')->assertOk();
        $this->actingAs($civique)->post('/export/telecharger', $this->corps())->assertOk();
        $this->actingAs($civique)->postJson('/export/modeles', $this->corps(['nom' => 'x']))->assertForbidden();
    }

    // ---------- Historique ----------

    public function test_l_historique_est_enregistre_limite_a_dix_et_personnel(): void
    {
        $julie = $this->user();
        $karim = $this->user();

        for ($i = 0; $i < 12; $i++) {
            $this->actingAs($julie)->post('/export/telecharger', $this->corps())->assertOk();
        }
        $this->actingAs($karim)->post('/export/telecharger', $this->corps(['source' => 'adherents']))->assertOk();

        $this->assertSame(10, ExportHistorique::where('user_id', $julie->id)->count());
        $this->assertSame(1, ExportHistorique::where('user_id', $karim->id)->count());

        $h = ExportHistorique::where('user_id', $julie->id)->latest('id')->first();
        $this->assertSame('Événements (sur mesure)', $h->libelle);
        $this->assertSame('du 01/11 au 30/11/2026', $h->periode_texte);
        $this->assertSame('perso', $h->parametres['periode'], 'les dates sont figées pour « Refaire »');

        $this->actingAs($julie)->getJson('/export/historique')->assertOk()->assertJsonCount(10);
    }

    public function test_refaire_rejoue_les_memes_dates_et_reste_personnel(): void
    {
        $julie = $this->user();
        $this->evenement(['nom_event' => 'Novembre']);
        $this->actingAs($julie)->post('/export/telecharger', $this->corps(['periode' => 'mois_prec', 'colonnes' => ['nom']]))->assertOk();
        $h = ExportHistorique::first();

        // Un mois plus tard, « Refaire » exporte toujours novembre.
        $this->travelTo(CarbonImmutable::parse('2027-01-20 10:00:00', 'Europe/Paris'));
        $csv = $this->actingAs($julie)->get("/export/historique/{$h->id}")->assertOk()->getContent();
        $this->assertStringContainsString('Novembre', $csv);

        $this->actingAs($this->user())->get("/export/historique/{$h->id}")->assertNotFound();
    }

    // ---------- E-mail ----------

    private function brevo(): void
    {
        config(['services.brevo.api_key' => 'cle-test', 'services.brevo.sender_email' => 'noreply@example.test', 'services.brevo.sender_name' => 'MDNI']);
    }

    public function test_envoi_par_email_vers_le_destinataire_fixe_meme_si_la_requete_en_propose_un_autre(): void
    {
        $this->brevo();
        Http::fake(['api.brevo.com/*' => Http::response([], 201)]);
        $this->evenement();

        $r = $this->actingAs($this->user())->postJson('/export/envoyer', $this->corps(['destinataire' => 'pirate@example.test']))->assertOk();

        $r->assertJsonPath('success', true);
        Http::assertSent(function ($req) {
            $d = $req->data();

            return $req->url() === 'https://api.brevo.com/v3/smtp/email'
                && $d['to'] === [['email' => 'contact@mdnicalaisis.com']]
                && str_ends_with($d['attachment'][0]['name'], '.csv')
                && str_starts_with(base64_decode($d['attachment'][0]['content']), "\xEF\xBB\xBF");
        });
        $this->assertSame(1, ExportHistorique::count());
    }

    public function test_l_envoi_d_un_fichier_d_adherents_signale_les_donnees_personnelles(): void
    {
        $this->brevo();
        Http::fake(['api.brevo.com/*' => Http::response([], 201)]);

        $this->actingAs($this->user(['email' => 'moi@example.test']))->postJson('/export/envoyer', $this->corps(['source' => 'adherents', 'format' => 'pdf']))->assertOk();

        Http::assertSent(fn ($req) => $req->data()['to'][0]['email'] === 'contact@mdnicalaisis.com' && str_contains($req->data()['htmlContent'], 'données personnelles'));
    }

    public function test_le_destinataire_se_configure(): void
    {
        $this->brevo();
        config(['services.brevo.export_destinataire' => 'autre@example.test']);
        Http::fake(['api.brevo.com/*' => Http::response([], 201)]);

        $this->actingAs($this->user())->postJson('/export/envoyer', $this->corps())->assertOk();

        Http::assertSent(fn ($req) => $req->data()['to'][0]['email'] === 'autre@example.test');
    }

    public function test_le_service_civique_ne_peut_pas_envoyer_et_ne_voit_pas_les_boutons(): void
    {
        $this->brevo();
        Http::fake();
        $civique = $this->user(['is_civique' => true]);

        $this->actingAs($civique)->postJson('/export/envoyer', $this->corps())->assertForbidden();
        Http::assertNothingSent();
        $this->actingAs($civique)->get('/export')->assertViewHas('config', fn ($c) => $c['peutEnvoyer'] === false && $c['peutGererModeles'] === false);
        $this->actingAs($this->user())->get('/export')->assertViewHas('config', fn ($c) => $c['peutEnvoyer'] === true && $c['peutGererModeles'] === true && $c['destinataire'] === 'contact@mdnicalaisis.com');
    }

    public function test_un_echec_d_envoi_ne_leve_jamais_d_exception(): void
    {
        $this->brevo();
        $u = $this->user();

        Http::fake(['api.brevo.com/*' => Http::response('boom', 500)]);
        $this->actingAs($u)->postJson('/export/envoyer', $this->corps())->assertStatus(502)->assertJsonPath('success', false);

        Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException('timeout'));
        $this->actingAs($u)->postJson('/export/envoyer', $this->corps())->assertStatus(502)->assertJsonPath('success', false);

        config(['services.brevo.api_key' => null]);
        $this->actingAs($u)->postJson('/export/envoyer', $this->corps())->assertStatus(502)->assertJsonPath('success', false);

        $this->assertSame(0, ExportHistorique::count(), "un envoi échoué n'entre pas dans l'historique");
    }
    // ---------- Corrections après relecture ----------

    public function test_inclure_les_annules_par_le_chemin_du_formulaire_html(): void
    {
        $this->evenement(['nom_event' => 'Normal']);
        $this->evenement(['nom_event' => 'Annulé un', 'type_event' => 'Annule']);
        $u = $this->user();
        $colonnes = ['colonnes' => ['nom']];

        // Formulaire caché : une liste vide est envoyée sous forme d'un marqueur vide (devenu null par le middleware).
        $inclus = $this->actingAs($u)->post('/export/telecharger', $this->corps($colonnes + ['filtres' => ['annules' => ['']]]))->assertOk()->getContent();
        $this->assertStringContainsString('Annulé un', $inclus);

        // Sans la clé, le défaut s'applique : annulés exclus.
        $exclus = $this->actingAs($u)->post('/export/telecharger', $this->corps($colonnes))->assertOk()->getContent();
        $this->assertStringNotContainsString('Annulé un', $exclus);

        // Le formulaire de la page ne bloque pas un filtre qui accepte d'être vide.
        $source = collect(ExportRegistre::source('evenements')->pourVue()['filtres'])->keyBy('cle');
        $this->assertTrue($source['annules']['vide_permis']);
        $this->assertFalse($source['types']['vide_permis']);
    }

    public function test_une_liste_vide_de_types_donne_zero_ligne_et_non_la_valeur_par_defaut(): void
    {
        $this->evenement();

        $this->actingAs($this->user())->postJson('/export/apercu', $this->corps(['filtres' => ['types' => []]]))->assertJsonPath('nombre', 0);
        $this->actingAs($this->user())->postJson('/export/apercu', $this->corps(['filtres' => ['types' => ['']]]))->assertJsonPath('nombre', 0);
    }

    public function test_les_erreurs_d_un_telechargement_direct_s_affichent_sur_la_page(): void
    {
        $this->actingAs($this->user())->from('/export')->followingRedirects()
            ->get('/export/prets/locations?periode=perso')
            ->assertOk()->assertSee("Cet export n'a pas pu être produit", false);
    }

    public function test_un_modele_dont_un_filtre_est_devenu_invalide_s_exporte_quand_meme(): void
    {
        $julie = $this->user(['name' => 'Julie']);
        $this->evenement();
        $modele = ExportModele::create(['nom' => 'Ancien', 'user_id' => $julie->id, 'parametres' => [
            'source' => 'evenements', 'periode' => 'mois_prec', 'format' => 'csv', 'colonnes' => ['nom', 'ancienne_colonne'],
            'filtres' => ['animateur' => '99999', 'types' => ['Atelier', 'Type disparu'], 'ancien_filtre' => 'x'],
        ]]);

        $csv = $this->actingAs($julie)->get("/export/modeles/{$modele->id}")->assertOk()->getContent();

        $this->assertStringContainsString('Atelier test', $csv);
        // Un export saisi à la main reste strict.
        $this->actingAs($julie)->postJson('/export/apercu', $this->corps(['filtres' => ['animateur' => '99999']]))->assertStatus(422);
    }

    public function test_pas_d_apostrophe_dans_le_pdf_ni_dans_l_apercu(): void
    {
        $this->evenement(['nom_event' => '=SOMME(1)']);
        $u = $this->user();

        $this->actingAs($u)->postJson('/export/apercu', $this->corps(['colonnes' => ['nom']]))->assertJsonPath('lignes.0.0', '=SOMME(1)');

        $d = ExportRegistre::normaliser($this->corps(['colonnes' => ['nom'], 'format' => 'pdf']), $u);
        $this->assertSame('=SOMME(1)', app(ExportService::class)->tableau($d)['lignes'][0][0]);
        $d = ExportRegistre::normaliser($this->corps(['colonnes' => ['nom'], 'format' => 'xlsx']), $u);
        $this->assertSame("'=SOMME(1)", app(ExportService::class)->tableau($d)['lignes'][0][0]);
    }

    public function test_modifier_ou_supprimer_un_modele_exige_l_acces_a_sa_source(): void
    {
        config(['features.projets_taches' => false]);
        $admin = $this->user(['is_admin' => true]);
        $modele = ExportModele::create(['nom' => 'Tâches', 'user_id' => $admin->id, 'parametres' => ['source' => 'projets', 'periode' => 'mois', 'format' => 'csv']]);
        $simple = $this->user();

        $this->actingAs($simple)->deleteJson("/export/modeles/{$modele->id}")->assertForbidden();
        $this->actingAs($simple)->putJson("/export/modeles/{$modele->id}", $this->corps(['nom' => 'x']))->assertForbidden();
        $this->assertNotNull(ExportModele::find($modele->id));

        $this->actingAs($admin)->deleteJson("/export/modeles/{$modele->id}")->assertOk();
    }

    public function test_toute_l_equipe_a_sa_ligne_dans_le_bilan_et_n_est_plus_proposee_comme_animateur(): void
    {
        $equipe = User::factory()->create(['id' => 0, 'name' => 'Équipe interne']);
        $non = User::factory()->create(['name' => 'Non']);
        $julie = $this->user(['name' => 'Julie']);
        $this->evenement(['nbpart' => 10])->users()->attach($equipe->id);
        $this->evenement(['nbpart' => 4])->users()->attach($julie->id);

        $r = $this->actingAs($julie)->postJson('/export/apercu', $this->corps(['source' => 'ateliers', 'colonnes' => ['animateur', 'nb_ateliers', 'participants']]))->assertOk();
        $this->assertSame([["Toute l'équipe", 1, 10], ['Julie', 1, 4]], collect($r->json('lignes'))->sortBy(fn ($l) => $l[0] === 'Julie')->values()->all());

        foreach (['evenements', 'ateliers'] as $cle) {
            $options = collect(ExportRegistre::source($cle)->pourVue()['filtres'])->firstWhere('cle', 'animateur')['options'];
            $noms = array_column($options, 'l');
            $this->assertContains('Julie', $noms);
            $this->assertNotContains('Équipe interne', $noms);
            $this->assertNotContains('Non', $noms);
        }
    }

    public function test_projets_n_a_pas_de_filtre_sans_echeance(): void
    {
        // taches.date_limite est obligatoire : le filtre « sans échéance » a été retiré (2026-12-12).
        $projets = collect(ExportRegistre::source('projets')->pourVue()['filtres'])->keyBy('cle');
        $this->assertFalse($projets->has('sans_echeance'));

        $u = $this->user(['is_admin' => true]);
        $this->actingAs($u)->postJson('/export/apercu', $this->corps(['source' => 'projets', 'filtres' => ['sans_echeance' => []]]))->assertStatus(422);
    }

    public function test_les_jours_de_conge_ne_comptent_que_la_periode_exportee(): void
    {
        $julie = $this->user(['name' => 'Julie']);
        // Du 28/10 au 04/11 : 4 jours en novembre, dates réelles conservées.
        Conge::create(['user_id' => $julie->id, 'start' => '2026-10-28 00:00:00', 'end' => '2026-11-04 00:00:00']);

        $r = $this->actingAs($julie)->postJson('/export/apercu', $this->corps(['source' => 'conges']))->assertOk();

        $this->assertSame(['Julie', 'Congé', '28/10/2026', '04/11/2026', 4], $r->json('lignes')[0]);
    }

    public function test_devis_facture_et_reglement_gardent_l_etat_a_faire(): void
    {
        $this->evenement(['date_heure_debut' => '2026-11-10 10:00:00', 'devis' => 'A faire', 'facture' => 'A faire', 'reglement' => 'A faire']);
        $this->evenement(['date_heure_debut' => '2026-11-11 10:00:00', 'devis' => 'Oui', 'numdevis' => 'D-12', 'facture' => 'Oui', 'numfact' => 'F-34',
            'reglement' => 'Oui', 'type_reglement' => 'CB', 'num_reglement' => '56']);
        // Règlement non renseigné, et « Oui » sans numéro.
        $this->evenement(['date_heure_debut' => '2026-11-12 10:00:00', 'devis' => 'Oui', 'facture' => 'Non']);

        $r = $this->actingAs($this->user())->postJson('/export/apercu', $this->corps(['colonnes' => ['devis', 'facture', 'reglement']]))->assertOk();

        $this->assertSame([
            ['A faire', 'A faire', 'A faire'],
            ['Oui D-12', 'Oui F-34', 'Oui CB 56'],
            ['Oui', 'Non', 'Non'],
        ], $r->json('lignes'));
    }

    public function test_sans_periode_la_page_masque_les_pastilles_de_l_etape_2(): void
    {
        $page = $this->actingAs($this->user())->get('/export')->assertOk()->getContent();

        $this->assertStringContainsString('x-show="source().periode"', $page);
        $this->assertFalse(ExportRegistre::source('adherents')->periodeApplicable());
    }
}