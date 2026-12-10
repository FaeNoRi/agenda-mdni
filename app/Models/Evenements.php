<?php

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Evenements extends Model
{
    use HasFactory;

    protected $attributes = [
        'desc_event' => '...',
    ];

    protected $casts = [
        'date_heure_debut' => 'datetime',
        'date_heure_fin'   => 'datetime',
        'prendre_photos'   => 'boolean',
    ];

    protected $fillable = [
        'nom_event',
        'type_event',
        'type_public',
        'desc_event',
        'commanditaire_event',
        'nbpart',
        'facture',
        'numfact',
        'devis',
        'numdevis',
        'reglement',
        'type_reglement',
        'num_reglement',
        'objet',
        'prendre_photos',
        'auteur',
        'date_heure_debut',
        'date_heure_fin',
        'serie_id',
    ];

    /** Filtres rapides du tableau de bord (cumulables) : 'participe', 'objets', 'photos'. */
    public const QUICK_FLAGS = ['participe', 'objets', 'photos'];

    /**
     * Restreint aux événements portant les pastilles demandées (même règles que les pastilles :
     * jamais d'événement annulé). Plusieurs filtres se cumulent (ET).
     */
    public function scopeWithFlags(Builder $query, array $flags, ?User $user): Builder
    {
        $flags = array_values(array_intersect($flags, self::QUICK_FLAGS));

        if (!$flags) {
            return $query;
        }

        $query->whereNotIn('type_event', ['Annule', 'Annulé']);

        if (in_array('participe', $flags, true)) {
            $ids = $user ? ($user->is_equipe ? [$user->id, 0] : [$user->id]) : [];
            $query->whereHas('users', fn ($q) => $q->whereIn('users.id', $ids));
        }

        if (in_array('objets', $flags, true)) {
            $query->where('objet', 'Oui')->whereHas('objets', fn ($q) => $q->where(
                fn ($w) => $w->where('evenement_objets.etat', '!=', 'Fait')->orWhereNull('evenement_objets.etat')
            ));
        }

        if (in_array('photos', $flags, true)) {
            $query->where('prendre_photos', true);
        }

        return $query;
    }

    /**
     * Types jamais pris en compte dans les vérifications de conflit (congés, disponibilités,
     * alerte J-7) : annulés, et « Fonctionnement » (vie interne de la structure).
     */
    public const TYPES_SANS_CONFLIT = ['Annule', 'Annulé', 'Fonctionnement'];

    public function ignoreConflits(): bool
    {
        return in_array($this->type_event, self::TYPES_SANS_CONFLIT, true);
    }

    /** Journée(s) entière(s) : début ET fin à 00:00 (même règle que les congés, date de fin incluse). */
    public function estJourneeEntiere(): bool
    {
        return $this->date_heure_debut->format('H:i:s') === '00:00:00'
            && $this->date_heure_fin->format('H:i:s') === '00:00:00';
    }

    /**
     * Fin réelle (exclusive) : un événement « Journée entière » (20/11 00:00 → 20/11 00:00)
     * occupe toute la journée du 20, donc jusqu'au 21 00:00.
     */
    public function finEffective(): Carbon
    {
        $fin = Carbon::parse($this->date_heure_fin);

        return $this->estJourneeEntiere() ? $fin->addDay() : $fin;
    }

    /** L'événement occupe-t-il réellement une partie du créneau [$debut, $fin[ ? */
    public function chevauche(CarbonInterface $debut, CarbonInterface $fin): bool
    {
        return $this->date_heure_debut->lt($fin) && $this->finEffective()->gt($debut);
    }

    /**
     * Événements susceptibles de chevaucher le créneau : pré-filtre SQL élargi d'un jour
     * (fin incluse des journées entières), à affiner avec chevauche().
     */
    public function scopeCandidatsPour(Builder $query, CarbonInterface $debut, CarbonInterface $fin): Builder
    {
        return $query->where('date_heure_debut', '<', $fin)
            ->where('date_heure_fin', '>=', Carbon::parse($debut)->subDay());
    }

    public function isCancelled(): bool
    {
        return in_array($this->type_event, ['Annule', 'Annulé'], true);
    }

    /** Des photos doivent être prises (jamais pour un événement annulé). */
    public function wantsPhotos(): bool
    {
        return !$this->isCancelled() && $this->prendre_photos;
    }

    /**
     * État des objets à remettre : null (rien à signaler : annulé, "Non" ou liste vide),
     * 'pending' (au moins un objet encore "A faire") ou 'done' (tous prêts).
     * Nécessite la relation objets chargée.
     */
    public function objetsARemettre(): ?string
    {
        if ($this->isCancelled() || $this->objet !== 'Oui' || $this->objets->isEmpty()) {
            return null;
        }

        return $this->objets->contains(fn ($o) => $o->pivot->etat !== 'Fait') ? 'pending' : 'done';
    }

    /**
     * Présence d'un utilisateur sur cet événement :
     *  - 'named' : la personne est citée nommément (prioritaire) ;
     *  - 'team'  : seule "Toute l'équipe" (id 0) est citée, et la personne fait partie de l'équipe ;
     *  - null    : pas de mise en avant (non concernée, ou événement annulé).
     * Nécessite la relation users chargée pour éviter une requête par événement.
     */
    public function participationFor(?User $user): ?string
    {
        if (!$user || $this->isCancelled()) {
            return null;
        }

        $ids = $this->users->pluck('id');

        if ($ids->contains($user->id)) {
            return 'named';
        }

        if ($user->is_equipe && $ids->contains(0)) {
            return 'team';
        }

        return null;
    }

    /** Série d'événements récurrents dont cet événement est une occurrence (null sinon). */
    public function serie()
    {
        return $this->belongsTo(EvenementSerie::class, 'serie_id');
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'evenement_users', 'evenement_id', 'user_id');
    }

    public function salles()
    {
        return $this->belongsToMany(Salles::class, 'evenement_salles', 'evenement_id', 'salle_id');
    }

    public function materiels()
    {
        return $this->belongsToMany(Materiels::class, 'evenement_materiels', 'evenement_id', 'materiel_id')
                    ->withPivot('quantite')
                    ->withTimestamps();
    }

    public function objets()
    {
        return $this->belongsToMany(Objets::class, 'evenement_objets', 'evenement_id', 'objet_id')
                    ->withPivot('etat')
                    ->withTimestamps();
    }

}
