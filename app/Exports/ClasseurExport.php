<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/** Classeur Excel : feuille de données, plus une feuille « Synthèse » facultative. */
class ClasseurExport implements WithMultipleSheets
{
    /** @param  list<FeuilleExport>  $feuilles */
    public function __construct(private array $feuilles)
    {
    }

    public function sheets(): array
    {
        return $this->feuilles;
    }
}
