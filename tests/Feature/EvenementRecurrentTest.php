<?php

namespace Tests\Feature;

use App\Models\EvenementSerie;
use App\Models\Evenements;
use App\Models\Objets;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Options « Journée entière » et « Événement récurrent » du formulaire d'événement. */
class EvenementRecurrentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.brevo.api_key' => 'test-key',
            'services.brevo.sender_email' => 'agenda@example.test',
            'services.brevo.sender_name' => 'Agenda',
        ]);

        Http::fake(['api.brevo.com/*' => Http::response([], 201)]);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'nom_event' => 'Atelier code', 'commanditaire_event' => 'MDNI', 'nbpart' => 4,
            'type_event' => 'Atelier', 'type_public' => 'Autres', 'devis' => 'Non', 'facture' => 'Non',
            'reglement' => 'Non', 'desc_event' => 'x', 'objet' => 'Non',
            'date_heure_debut' => '2027-01-05T14:00', 'date_heure_fin' => '2027-01-05T16:00',
        ], $overrides);
    }

    private function serieHebdo(User $par, string $fin = '2027-01-26', array $overrides = []): EvenementSerie
    {
        $this->actingAs($par)->post(route('evenements.store'), $this->payload(array_merge([
            'recurrent' => '1', 'frequence' => 'semaine', 'recurrence_fin' => $fin,
        ], $overrides)))->assertSessionHasNoErrors();

        return EvenementSerie::firstOrFail();
    }

    private function debuts(): array
    {
        return Evenements::orderBy('date_heure_debut')->get()
            ->map(fn ($e) => $e->date_heure_debut->format('Y-m-d H:i'))->all();
    }

    public function test_journee_entiere_enregistre_une_seule_date_a_minuit(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('evenements.store'), $this->payload([
                'journee_entiere' => '1',
                // même si des heures arrivent, on ne garde que la date de début
                'date_heure_debut' => '2027-03-10T09:30',
                'date_heure_fin' => '2027-03-12T17:00',
            ]))
            ->assertSessionHasNoErrors();

        $e = Evenements::firstOrFail();
        $this->assertSame('2027-03-10 00:00:00', $e->date_heure_debut->format('Y-m-d H:i:s'));
        $this->assertSame('2027-03-10 00:00:00', $e->date_heure_fin->format('Y-m-d H:i:s'));
        $this->assertTrue($e->estJourneeEntiere());
    }

    public function test_formulaire_affiche_les_deux_cases(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('evenements.create'))
            ->assertOk()
            ->assertSee('Journée entière')
            ->assertSee('Événement récurrent')
            ->assertSee('Chaque semaine')
            ->assertSee('Toutes les deux semaines')
            ->assertSee('Chaque mois')
            ->assertSee('Chaque année');
    }

    public function test_creation_hebdomadaire_genere_chaque_occurrence_avec_ses_relations(): void
    {
        $animateur = User::factory()->create(['is_email' => 1, 'email' => 'anim@example.test']);
        $objet = Objets::create(['nom_obj' => 'Clé USB']);

        $serie = $this->serieHebdo(User::factory()->create(), '2027-01-26', [
            'users' => [$animateur->id],
            'objet' => 'Oui', 'objets' => [$objet->id], 'etat' => ['Fait'],
        ]);

        $this->assertSame([
            '2027-01-05 14:00', '2027-01-12 14:00', '2027-01-19 14:00', '2027-01-26 14:00',
        ], $this->debuts());
        $this->assertSame('semaine', $serie->frequence);

        Evenements::with('users', 'objets')->get()->each(function (Evenements $e) use ($serie, $animateur) {
            $this->assertSame($serie->id, $e->serie_id);
            $this->assertSame('16:00', $e->date_heure_fin->format('H:i'));
            $this->assertSame([$animateur->id], $e->users->pluck('id')->all());
            $this->assertCount(1, $e->objets);
        });

        // Les objets des occurrences suivantes restent à préparer.
        $etats = Evenements::with('objets')->orderBy('date_heure_debut')->get()->map(fn ($e) => $e->objets->first()->pivot->etat)->all();
        $this->assertSame(['Fait', 'A faire', 'A faire', 'A faire'], $etats);

        // Un seul e-mail récapitulatif, avec un .ics contenant les 4 dates.
        Http::assertSentCount(1);
        Http::assertSent(function (Request $r) {
            $ics = base64_decode($r['attachment'][0]['content']);

            return str_contains($r['subject'], '(4 dates)') && substr_count($ics, 'BEGIN:VEVENT') === 4;
        });
    }

    public function test_mensuelle_et_annuelle_sans_derive_de_fin_de_mois(): void
    {
        $this->serieHebdo(User::factory()->create(), '2027-04-30', [
            'frequence' => 'mois', 'date_heure_debut' => '2027-01-31T10:00', 'date_heure_fin' => '2027-01-31T11:00',
        ]);
        $this->assertSame(['2027-01-31 10:00', '2027-02-28 10:00', '2027-03-31 10:00', '2027-04-30 10:00'], $this->debuts());

        $this->assertSame(
            ['2027-06-01', '2028-06-01'],
            array_map(fn ($d) => $d->format('Y-m-d'), EvenementSerie::debuts(now()->parse('2027-06-01'), 'annee', now()->parse('2028-12-31')))
        );
    }

    public function test_toutes_les_deux_semaines(): void
    {
        $this->serieHebdo(User::factory()->create(), '2027-02-08', ['frequence' => 'deux_semaines']);

        $this->assertSame(['2027-01-05 14:00', '2027-01-19 14:00', '2027-02-02 14:00'], $this->debuts());
        $this->assertSame("Toutes les deux semaines jusqu'au 08 février 2027", EvenementSerie::firstOrFail()->libelle());
    }

    public function test_recurrence_journee_entiere(): void
    {
        $this->serieHebdo(User::factory()->create(), '2027-01-19', ['journee_entiere' => '1']);

        $this->assertSame(['2027-01-05 00:00', '2027-01-12 00:00', '2027-01-19 00:00'], $this->debuts());
        $this->assertTrue(Evenements::get()->every(fn ($e) => $e->estJourneeEntiere()));
    }

    public function test_validation_de_la_recurrence(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('evenements.store'), $this->payload(['recurrent' => '1']))
            ->assertSessionHasErrors(['frequence', 'recurrence_fin']);

        $this->actingAs($user)->post(route('evenements.store'), $this->payload([
            'recurrent' => '1', 'frequence' => 'semaine', 'recurrence_fin' => '2027-01-01',
        ]))->assertSessionHasErrors('recurrence_fin');

        $this->actingAs($user)->post(route('evenements.store'), $this->payload([
            'recurrent' => '1', 'frequence' => 'semaine', 'recurrence_fin' => '2029-06-01',
        ]))->assertSessionHasErrors('recurrence_fin');

        $this->assertSame(0, Evenements::count());
    }

    public function test_un_enregistrement_refuse_s_affiche_en_alerte(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->from(route('dashboard'))->followingRedirects()
            ->post(route('evenements.store'), $this->payload([
                'recurrent' => '1', 'frequence' => 'semaine', 'recurrence_fin' => '2027-01-01',
            ]))
            ->assertOk()
            ->assertSee('data-alerte-erreurs', false)
            ->assertSee("L'enregistrement n'a pas abouti.", false)
            ->assertSee('La fin de la récurrence doit être postérieure à la première date.');

        $this->actingAs($user)->from(route('evenements.index'))->followingRedirects()
            ->post(route('evenements.store'), $this->payload(['nom_event' => '']))
            ->assertOk()
            ->assertSee('data-alerte-erreurs', false);

        // Sans erreur, pas d'alerte.
        $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertDontSee('data-alerte-erreurs', false);
    }

    public function test_modifier_une_seule_occurrence(): void
    {
        $user = User::factory()->create();
        $this->serieHebdo($user);
        $deuxieme = Evenements::orderBy('date_heure_debut')->skip(1)->first();

        $this->actingAs($user)->put(route('evenements.update', $deuxieme), $this->payload([
            'nom_event' => 'Atelier déplacé',
            'date_heure_debut' => '2027-01-13T09:00', 'date_heure_fin' => '2027-01-13T10:00',
            'recurrent' => '1', 'frequence' => 'semaine', 'recurrence_fin' => '2027-01-26',
            'portee' => 'occurrence',
        ]))->assertSessionHasNoErrors();

        $this->assertSame(['2027-01-05 14:00', '2027-01-13 09:00', '2027-01-19 14:00', '2027-01-26 14:00'], $this->debuts());
        $this->assertSame(1, Evenements::where('nom_event', 'Atelier déplacé')->count());
        $this->assertNotNull($deuxieme->fresh()->serie_id);
    }

    public function test_modifier_cette_occurrence_et_les_suivantes_scinde_la_serie(): void
    {
        $user = User::factory()->create();
        $serie = $this->serieHebdo($user);
        [$premiere, $deuxieme] = Evenements::orderBy('date_heure_debut')->take(2)->get()->all();

        $this->actingAs($user)->put(route('evenements.update', $deuxieme), $this->payload([
            'nom_event' => 'Atelier du mercredi',
            'date_heure_debut' => '2027-01-13T10:00', 'date_heure_fin' => '2027-01-13T12:00',
            'recurrent' => '1', 'frequence' => 'semaine', 'recurrence_fin' => '2027-02-03',
            'portee' => 'suivantes',
        ]))->assertSessionHasNoErrors();

        $this->assertSame([
            '2027-01-05 14:00', '2027-01-13 10:00', '2027-01-20 10:00', '2027-01-27 10:00', '2027-02-03 10:00',
        ], $this->debuts());

        // La première garde l'ancienne série (arrêtée la veille), les suivantes forment une nouvelle série.
        $this->assertSame('Atelier code', $premiere->fresh()->nom_event);
        $this->assertSame($serie->id, $premiere->fresh()->serie_id);
        $this->assertSame('2027-01-11', $serie->fresh()->date_fin->format('Y-m-d'));
        $nouvelle = $deuxieme->fresh()->serie_id;
        $this->assertNotSame($serie->id, $nouvelle);
        $this->assertSame(4, Evenements::where('serie_id', $nouvelle)->where('nom_event', 'Atelier du mercredi')->count());
    }

    public function test_raccourcir_la_serie_supprime_les_dates_en_trop(): void
    {
        $user = User::factory()->create();
        $this->serieHebdo($user);
        $premiere = Evenements::orderBy('date_heure_debut')->first();

        $this->actingAs($user)->put(route('evenements.update', $premiere), $this->payload([
            'recurrent' => '1', 'frequence' => 'semaine', 'recurrence_fin' => '2027-01-12',
            'portee' => 'suivantes',
        ]))->assertSessionHasNoErrors();

        $this->assertSame(['2027-01-05 14:00', '2027-01-12 14:00'], $this->debuts());
        $this->assertSame(1, EvenementSerie::count());
    }

    public function test_rendre_recurrent_un_evenement_existant(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('evenements.store'), $this->payload())->assertSessionHasNoErrors();
        $evenement = Evenements::firstOrFail();

        $this->actingAs($user)->put(route('evenements.update', $evenement), $this->payload([
            'recurrent' => '1', 'frequence' => 'mois', 'recurrence_fin' => '2027-03-05',
        ]))->assertSessionHasNoErrors();

        $this->assertSame(['2027-01-05 14:00', '2027-02-05 14:00', '2027-03-05 14:00'], $this->debuts());
        $this->assertNotNull($evenement->fresh()->serie_id);
    }

    public function test_supprimer_cette_occurrence_et_les_suivantes(): void
    {
        $user = User::factory()->create(['is_admin' => 1]);
        $serie = $this->serieHebdo($user);
        $troisieme = Evenements::orderBy('date_heure_debut')->skip(2)->first();

        $this->actingAs($user)->delete(route('evenements.destroy', $troisieme), ['portee' => 'suivantes']);

        $this->assertSame(['2027-01-05 14:00', '2027-01-12 14:00'], $this->debuts());
        $this->assertSame('2027-01-18', $serie->fresh()->date_fin->format('Y-m-d'));

        // Sans précision, seule l'occurrence visée est supprimée.
        $this->actingAs($user)->delete(route('evenements.destroy', Evenements::orderBy('date_heure_debut')->first()));
        $this->assertSame(['2027-01-12 14:00'], $this->debuts());
    }

    public function test_copier_une_occurrence_donne_un_evenement_simple(): void
    {
        $user = User::factory()->create();
        $this->serieHebdo($user);

        $this->actingAs($user)
            ->get(route('evenements.duplicate', Evenements::first()))
            ->assertOk()
            ->assertSee('"recurrent":false,"en_serie":false', false);
    }
}
