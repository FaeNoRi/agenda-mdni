<?php

namespace App\Services\Export;

use App\Models\User;

/**
 * Une source d'export (liste blanche) : ses filtres, ses colonnes (libellés français) et la production des lignes.
 * Rien de ce qui vient de la requête n'atteint le SQL autrement que par valeur liée : filtres et colonnes
 * sont d'abord validés contre les listes déclarées ici (voir ExportRegistre::normaliser()).
 */
abstract class Source
{
    /** Types d'événement qui portent un « type de public ». */
    public const TYPES_ATELIER = ['Atelier', 'Ateliers - Scolaires'];

    abstract public function cle(): string;

    abstract public function label(): string;

    abstract public function description(): string;

    /** « bord » : Floppy Bord (agenda) ; « la » : Floppy là (accueil). */
    abstract public function pole(): string;

    /**
     * Filtres : chaque entrée = ['cle', 'label', 'type' => 'chips'|'select', 'options' => [[valeur, libellé], …],
     * 'defaut' => valeurs cochées (chips) ou valeur choisie (select)].
     */
    abstract public function filtres(): array;

    /** Colonnes groupées par thème : [groupe => [cle => [libellé, cochée par défaut]]]. */
    abstract public function colonnes(): array;

    /**
     * @return array{lignes: list<array<string, mixed>>, synthese?: ?array{titre: string, blocs: list<array{titre: string, entetes: list<string>, lignes: list<array>}>}}
     *                                                                       Chaque ligne porte toutes les colonnes de la source (clé = clé de colonne).
     */
    abstract public function produire(ExportDemande $demande): array;

    /** Données personnelles d'adhérents (avertissement RGPD dans l'aperçu). */
    public function personnel(): bool
    {
        return false;
    }

    /** Feuille « Synthèse » possible (Excel). */
    public function synthese(): bool
    {
        return false;
    }

    /** La période s'applique-t-elle à cette source ? */
    public function periodeApplicable(): bool
    {
        return true;
    }

    public function autorisee(User $user): bool
    {
        return true;
    }

    /** Libellé de l'unité comptée dans l'aperçu (« événements », « passages »…). */
    abstract public function unite(): string;

    /** Libellé d'une colonne. */
    public function libelleColonne(string $cle): string
    {
        foreach ($this->colonnes() as $cols) {
            if (isset($cols[$cle])) {
                return $cols[$cle][0];
            }
        }

        return $cle;
    }

    /** @return list<string> */
    public function clesColonnes(): array
    {
        $cles = [];
        foreach ($this->colonnes() as $cols) {
            array_push($cles, ...array_keys($cols));
        }

        return $cles;
    }

    /** @return list<string> */
    public function colonnesParDefaut(): array
    {
        $cles = [];
        foreach ($this->colonnes() as $cols) {
            foreach ($cols as $cle => [$libelle, $defaut]) {
                if ($defaut) {
                    $cles[] = $cle;
                }
            }
        }

        return $cles;
    }

    /** Description complète pour l'interface. */
    public function pourVue(): array
    {
        $groupes = [];
        foreach ($this->colonnes() as $groupe => $cols) {
            $groupes[] = ['groupe' => $groupe, 'colonnes' => array_map(
                fn ($cle, $c) => ['cle' => $cle, 'label' => $c[0], 'defaut' => $c[1]],
                array_keys($cols),
                array_values($cols),
            )];
        }

        $filtres = array_map(function (array $f) {
            $f['options'] = array_map(fn ($o) => ['v' => (string) $o[0], 'l' => $o[1]], $f['options']);

            return $f;
        }, $this->filtres());

        return [
            'cle' => $this->cle(),
            'label' => $this->label(),
            'description' => $this->description(),
            'pole' => $this->pole(),
            'unite' => $this->unite(),
            'personnel' => $this->personnel(),
            'synthese' => $this->synthese(),
            'periode' => $this->periodeApplicable(),
            'filtres' => array_values($filtres),
            'groupes' => $groupes,
            'colonnes_defaut' => $this->colonnesParDefaut(),
        ];
    }

    /** @param  array<string, string>  $options  valeur => libellé */
    protected static function chips(string $cle, string $label, array $options, ?array $defaut = null, bool $videPermis = false): array
    {
        return [
            'cle' => $cle,
            'label' => $label,
            'type' => 'chips',
            'options' => array_map(fn ($v, $l) => [$v, $l], array_keys($options), array_values($options)),
            'defaut' => $defaut ?? array_map('strval', array_keys($options)),
            // Décocher toute les pastilles a un sens (ex. « Exclure les annulés » décoché = inclure les annulés).
            'vide_permis' => $videPermis,
        ];
    }

    /** @param  array<int|string, string>  $options  valeur => libellé (la valeur vide « tous » est ajoutée par l'interface) */
    protected static function select(string $cle, string $label, string $tous, array $options): array
    {
        return [
            'cle' => $cle,
            'label' => $label,
            'type' => 'select',
            'tous' => $tous,
            'options' => array_map(fn ($v, $l) => [$v, $l], array_keys($options), array_values($options)),
            'defaut' => '',
        ];
    }
}
