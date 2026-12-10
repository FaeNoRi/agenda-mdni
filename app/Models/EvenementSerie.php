<?php

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Série d'événements récurrents (chaque semaine, toutes les deux semaines, chaque mois, chaque année) jusqu'à une date de fin incluse.
 * Chaque occurrence est un événement à part entière (evenements.serie_id) : tableau de bord, calendrier,
 * conflits, pastilles et e-mails fonctionnent donc occurrence par occurrence, sans calcul à la volée.
 */
class EvenementSerie extends Model
{
    protected $table = 'evenement_series';

    public const FREQUENCES = [
        'semaine' => 'Chaque semaine',
        'deux_semaines' => 'Toutes les deux semaines',
        'mois' => 'Chaque mois',
        'annee' => 'Chaque année',
    ];

    /** Durée maximale d'une série (au-delà, la saisie est refusée). */
    public const DUREE_MAX_ANNEES = 2;

    /** Garde-fou : nombre maximal d'occurrences générées. */
    public const MAX_OCCURRENCES = 200;

    protected $fillable = ['frequence', 'date_fin', 'created_by'];

    protected $casts = ['date_fin' => 'date'];

    public function evenements(): HasMany
    {
        return $this->hasMany(Evenements::class, 'serie_id')->orderBy('date_heure_debut');
    }

    public function libelle(): string
    {
        return (self::FREQUENCES[$this->frequence] ?? 'Récurrent')
            . " jusqu'au " . $this->date_fin->translatedFormat('d F Y');
    }

    /**
     * Débuts des occurrences à partir de $debut (inclus), jusqu'à date_fin incluse.
     * Calculés depuis le premier début pour ne pas dériver (31 janv. → 28 févr. → 31 mars).
     *
     * @return Carbon[]
     */
    public static function debuts(CarbonInterface $debut, string $frequence, CarbonInterface $dateFin): array
    {
        $limite = Carbon::parse($dateFin)->endOfDay();
        $debuts = [];

        for ($rang = 0; $rang < self::MAX_OCCURRENCES; $rang++) {
            $d = Carbon::parse($debut);
            $d = match ($frequence) {
                'mois' => $d->addMonthsNoOverflow($rang),
                'annee' => $d->addYearsNoOverflow($rang),
                'deux_semaines' => $d->addWeeks(2 * $rang),
                default => $d->addWeeks($rang),
            };

            if ($d->gt($limite)) {
                break;
            }
            $debuts[] = $d;
        }

        return $debuts;
    }
}
