<?php

namespace App\Services\Export;

use App\Exports\ClasseurExport;
use App\Exports\FeuilleExport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;

/** Produit le fichier d'un export (xlsx, csv ou pdf) à partir d'une demande validée. */
class ExportService
{
    public const MIMES = [
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'csv' => 'text/csv; charset=UTF-8',
        'pdf' => 'application/pdf',
    ];

    /**
     * Tableau final : colonnes demandées (dans l'ordre demandé), cellules protégées de l'injection de formules.
     *
     * @return array{entetes: list<string>, lignes: list<list<mixed>>, synthese: ?array}
     */
    public function tableau(ExportDemande $d, ?bool $proteger = null): array
    {
        // Protection contre l'injection de formules : seulement pour les tableurs (ni PDF ni aperçu).
        $proteger ??= in_array($d->format, ['xlsx', 'csv'], true);
        $produit = $d->source->produire($d);

        return [
            'entetes' => array_map(fn ($c) => $d->source->libelleColonne($c), $d->colonnes),
            'lignes' => array_map(
                fn (array $l) => array_map(fn ($c) => $proteger ? self::proteger($l[$c] ?? '') : ($l[$c] ?? ''), $d->colonnes),
                $produit['lignes'],
            ),
            'synthese' => $produit['synthese'] ?? null,
        ];
    }

    /** @return array{contenu: string, nom: string, mime: string, lignes: int} */
    public function generer(ExportDemande $d): array
    {
        $t = $this->tableau($d);

        $contenu = match ($d->format) {
            'xlsx' => $this->xlsx($t),
            'csv' => $this->csv($t),
            'pdf' => $this->pdf($d, $t),
        };

        return [
            'contenu' => $contenu,
            'nom' => $this->nomFichier($d),
            'mime' => self::MIMES[$d->format],
            'lignes' => count($t['lignes']),
        ];
    }

    public function nomFichier(ExportDemande $d): string
    {
        return Str::slug($d->source->label(), '_').'_'.$d->periode['debut']->format('Y-m-d').'_au_'.$d->periode['fin']->format('Y-m-d').'.'.$d->format;
    }

    /** Une cellule texte qui commence par = + - @ serait interprétée comme une formule par le tableur. */
    public static function proteger(mixed $valeur): mixed
    {
        if (is_string($valeur) && $valeur !== '' && preg_match('/^[=+\-@\t\r]/', $valeur)) {
            return "'".$valeur;
        }

        return $valeur;
    }

    private function xlsx(array $t): string
    {
        $feuilles = [new FeuilleExport('Données', $t['entetes'], $t['lignes'])];

        if ($t['synthese']) {
            $lignes = [];
            $gras = [];
            foreach ($t['synthese']['blocs'] as $bloc) {
                $lignes[] = [$bloc['titre']];
                $gras[] = count($lignes);
                $lignes[] = $bloc['entetes'];
                $gras[] = count($lignes);
                foreach ($bloc['lignes'] as $l) {
                    $lignes[] = array_map([self::class, 'proteger'], $l);
                }
                $lignes[] = [];
            }
            $feuilles[] = new FeuilleExport($t['synthese']['titre'], [], $lignes, $gras);
        }

        return Excel::raw(new ClasseurExport($feuilles), ExcelFormat::XLSX);
    }

    private function csv(array $t): string
    {
        $fh = fopen('php://temp', 'r+');
        fwrite($fh, "\xEF\xBB\xBF");
        fputcsv($fh, $t['entetes'], ';');
        foreach ($t['lignes'] as $l) {
            fputcsv($fh, $l, ';');
        }
        rewind($fh);
        $csv = stream_get_contents($fh);
        fclose($fh);

        return $csv ?: '';
    }

    private function pdf(ExportDemande $d, array $t): string
    {
        return Pdf::loadView('export.pdf', [
            'titre' => $d->source->label(),
            'periode' => $d->source->periodeApplicable() ? $d->periode['texte'] : null,
            'entetes' => $t['entetes'],
            'lignes' => $t['lignes'],
            'genere' => now('Europe/Paris')->format('d/m/Y à H:i'),
        ])->setPaper('a4', 'landscape')->output();
    }
}
