<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Une feuille de classeur : en-têtes en gras (ou lignes de titre indiquées), colonnes ajustées. */
class FeuilleExport implements FromArray, ShouldAutoSize, WithHeadings, WithStyles, WithTitle
{
    /**
     * @param  list<string>  $entetes
     * @param  list<list<mixed>>  $lignes
     * @param  list<int>  $lignesEnGras  numéros de lignes (1 = première) en gras en plus des en-têtes
     */
    public function __construct(
        private string $titre,
        private array $entetes,
        private array $lignes,
        private array $lignesEnGras = [],
    ) {
    }

    public function array(): array
    {
        return $this->lignes;
    }

    public function headings(): array
    {
        return $this->entetes;
    }

    public function title(): string
    {
        return $this->titre;
    }

    public function styles(Worksheet $sheet): array
    {
        $styles = [];
        if ($this->entetes) {
            $styles[1] = ['font' => ['bold' => true]];
        }
        foreach ($this->lignesEnGras as $n) {
            $styles[$n] = ['font' => ['bold' => true]];
        }

        return $styles;
    }
}
