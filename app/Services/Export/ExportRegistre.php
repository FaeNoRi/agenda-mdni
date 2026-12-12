<?php

namespace App\Services\Export;

use App\Models\User;
use App\Services\Export\Sources\AdherentsSource;
use App\Services\Export\Sources\AteliersSource;
use App\Services\Export\Sources\CongesSource;
use App\Services\Export\Sources\EvenementsSource;
use App\Services\Export\Sources\FrequentationSource;
use App\Services\Export\Sources\PresencesSource;
use App\Services\Export\Sources\ProjetsSource;
use App\Support\ExportPeriode;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Registre en liste blanche de la page Exporter : sources, filtres, colonnes, formats et « exports tout prêts ».
 * Toute valeur issue de la requête est vérifiée ici contre ces listes (normaliser) avant d'atteindre une requête.
 */
class ExportRegistre
{
    public const FORMATS = [
        'xlsx' => ['Excel', 'Tableur .xlsx, prêt à trier'],
        'csv' => ['CSV', 'Pour un autre logiciel (séparateur ;)'],
        'pdf' => ['PDF', 'Tableau prêt à imprimer'],
    ];

    /** @return array<string, Source> */
    public static function sources(): array
    {
        static $sources = null;

        return $sources ??= collect([
            new EvenementsSource(),
            new AteliersSource(),
            new CongesSource(),
            new ProjetsSource(),
            new PresencesSource(),
            new FrequentationSource(),
            new AdherentsSource(),
        ])->keyBy(fn (Source $s) => $s->cle())->all();
    }

    /** @return array<string, Source> les sources que cet utilisateur peut exporter */
    public static function sourcesPour(User $user): array
    {
        return array_filter(self::sources(), fn (Source $s) => $s->autorisee($user));
    }

    public static function source(string $cle): ?Source
    {
        return self::sources()[$cle] ?? null;
    }

    /**
     * « Exports tout prêts » (liste blanche). La période est choisie par l'utilisateur ; le reste est figé ici.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function prets(): array
    {
        $colEvt = ['date_debut', 'nom', 'type', 'type_public', 'animateurs', 'salles', 'participants'];
        $ateliers = ['Atelier', 'Ateliers - Scolaires'];

        $pret = fn (string $groupe, string $titre, string $description, array $badges, string $source, array $filtres, array $colonnes, string $format = 'xlsx', bool $synthese = false) => [
            'groupe' => $groupe, 'titre' => $titre, 'description' => $description, 'badges' => $badges,
            'source' => $source, 'filtres' => $filtres, 'colonnes' => $colonnes, 'format' => $format, 'synthese' => $synthese,
        ];

        return [
            'ateliers-grand-public' => $pret('Ateliers', 'Ateliers Grand public', 'Ateliers ouverts à tous, avec le nombre de participants', ['Atelier', 'Grand Public'],
                'evenements', ['types' => $ateliers, 'publics' => ['Grand Public']], $colEvt, 'xlsx', true),
            'ateliers-clsh' => $pret('Ateliers', 'Ateliers CLSH', 'Ateliers des centres de loisirs', ['Atelier', 'CLSH'],
                'evenements', ['types' => $ateliers, 'publics' => ['CLSH']], $colEvt, 'xlsx', true),
            'ateliers-scolaires' => $pret('Ateliers', 'Ateliers scolaires', 'Du primaire au post-bac, par niveau', ['Scolaires', 'Primaire → Post-bac'],
                'evenements', ['types' => $ateliers, 'publics' => ['École Primaire', 'Collège', 'Lycée', 'Post-bac']], $colEvt, 'xlsx', true),
            'locations' => $pret('Autres activités', 'Locations', 'Locations de salle : commanditaire, devis, facture, règlement', ['Location'],
                'evenements', ['types' => ['Location']], ['date_debut', 'date_fin', 'nom', 'commanditaire', 'salles', 'devis', 'facture', 'reglement']),
            'tous-evenements' => $pret('Autres activités', 'Tous les événements', 'Agenda complet, sans les événements annulés', ['Tous les types'],
                'evenements', [], (new EvenementsSource())->colonnesParDefaut()),
            'fracture-numerique' => $pret('Autres activités', 'Fracture numérique — RDV et ateliers', 'Les rendez-vous et les ateliers Fracture numérique', ['FN-RDV', 'FN-Atelier'],
                'evenements', ['types' => ['FN-RDV', 'FN-Atelier']], $colEvt),
            'bilan-ateliers' => $pret('Bilans et accueil', 'Bilan des ateliers', 'Nombre d’ateliers et de participants par mois et par public', ['Totaux'],
                'ateliers', [], (new AteliersSource())->colonnesParDefaut()),
            'planning' => $pret('Bilans et accueil', 'Planning à imprimer', 'Tous les événements de la période, en tableau', ['Tous les types'],
                'evenements', [], ['date_debut', 'date_fin', 'nom', 'type', 'animateurs', 'salles'], 'pdf'),
            'frequentation' => $pret('Bilans et accueil', 'Fréquentation', "Venues par adhérent, sans l'équipe", ['Floppy là'],
                'frequentation', [], (new FrequentationSource())->colonnesParDefaut()),
        ];
    }

    /**
     * Valide et normalise une demande (champs de la requête ou paramètres enregistrés).
     * $tolerant (modèles et historique enregistrés) : une valeur devenue invalide (animateur supprimé…) est ignorée
     * au lieu de faire échouer l'export.
     *
     * @throws ValidationException
     */
    public static function normaliser(array $entree, User $user, bool $tolerant = false): ExportDemande
    {
        $source = self::source((string) ($entree['source'] ?? ''));
        if (!$source || !$source->autorisee($user)) {
            throw ValidationException::withMessages(['source' => "Cette source d'export n'existe pas ou ne vous est pas accessible."]);
        }

        try {
            $periode = ExportPeriode::resoudre((string) ($entree['periode'] ?? ''), $entree['du'] ?? null, $entree['au'] ?? null);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['periode' => $e->getMessage()]);
        }

        $format = (string) ($entree['format'] ?? 'xlsx');
        if (!isset(self::FORMATS[$format])) {
            throw ValidationException::withMessages(['format' => 'Format inconnu.']);
        }

        return new ExportDemande(
            $source,
            $periode,
            self::filtres($source, $entree['filtres'] ?? [], $tolerant),
            self::colonnes($source, $entree['colonnes'] ?? null, $tolerant),
            $format,
            $format === 'xlsx' && $source->synthese() && filter_var($entree['synthese'] ?? false, FILTER_VALIDATE_BOOLEAN),
            filter_var($entree['dates_fr'] ?? true, FILTER_VALIDATE_BOOLEAN),
        );
    }

    private static function filtres(Source $source, mixed $saisis, bool $tolerant = false): array
    {
        if ($saisis === null || $saisis === '') {
            $saisis = [];
        }
        if (!is_array($saisis)) {
            throw ValidationException::withMessages(['filtres' => 'Filtres invalides.']);
        }

        $definis = collect($source->filtres())->keyBy('cle');
        foreach (array_keys($saisis) as $cle) {
            if (!$definis->has($cle) && !$tolerant) {
                throw ValidationException::withMessages(['filtres' => "Filtre inconnu : {$cle}."]);
            }
        }

        $resultat = [];
        foreach ($definis as $cle => $def) {
            $permises = array_map(fn ($o) => (string) $o[0], $def['options']);

            if ($def['type'] === 'chips') {
                $valeurs = array_key_exists($cle, $saisis) ? $saisis[$cle] : $def['defaut'];
                if (!is_array($valeurs)) {
                    throw ValidationException::withMessages(["filtres.{$cle}" => 'Valeurs invalides.']);
                }
                // Marqueur d'un formulaire HTML pour « aucune valeur cochée » : une chaîne vide (devenue null).
                $valeurs = array_values(array_filter($valeurs, fn ($v) => $v !== null && $v !== ''));
                foreach ($valeurs as $i => $v) {
                    if (!is_string($v) || !in_array($v, $permises, true)) {
                        if ($tolerant) {
                            unset($valeurs[$i]);

                            continue;
                        }
                        throw ValidationException::withMessages(["filtres.{$cle}" => 'Valeur inconnue pour ce filtre.']);
                    }
                }
                $resultat[$cle] = array_values(array_unique($valeurs));

                continue;
            }

            $valeur = $saisis[$cle] ?? '';
            if (is_int($valeur)) {
                $valeur = (string) $valeur;
            }
            if ($tolerant && (!is_string($valeur) || ($valeur !== '' && !in_array($valeur, $permises, true)))) {
                $valeur = '';
            }
            if (!is_string($valeur) || ($valeur !== '' && !in_array($valeur, $permises, true))) {
                throw ValidationException::withMessages(["filtres.{$cle}" => 'Valeur inconnue pour ce filtre.']);
            }
            $resultat[$cle] = $valeur === '' ? null : $valeur;
        }

        return $resultat;
    }

    private static function colonnes(Source $source, mixed $saisies, bool $tolerant = false): array
    {
        if ($tolerant && is_array($saisies)) {
            $saisies = array_values(array_intersect($saisies, $source->clesColonnes())) ?: null;
        }
        if ($saisies === null) {
            return $source->colonnesParDefaut();
        }
        if (!is_array($saisies) || $saisies === []) {
            throw ValidationException::withMessages(['colonnes' => 'Choisissez au moins une colonne.']);
        }

        $permises = $source->clesColonnes();
        foreach ($saisies as $c) {
            if (!is_string($c) || !in_array($c, $permises, true)) {
                throw ValidationException::withMessages(['colonnes' => 'Colonne inconnue pour cette source.']);
            }
        }

        return array_values(array_unique($saisies));
    }

    /** Spécification d'un export tout prêt (colonnes, filtres, format) avec la période choisie. */
    public static function specPret(string $cle, string $periode, ?string $du, ?string $au): ?array
    {
        $p = self::prets()[$cle] ?? null;
        if (!$p) {
            return null;
        }

        return [
            'source' => $p['source'], 'periode' => $periode, 'du' => $du, 'au' => $au,
            'filtres' => $p['filtres'], 'colonnes' => $p['colonnes'], 'format' => $p['format'],
            'synthese' => $p['synthese'], 'dates_fr' => true,
        ];
    }
}
