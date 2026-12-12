<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Modèle d'export enregistré, partagé par toute l'équipe. */
class ExportModele extends Model
{
    protected $table = 'export_modeles';

    protected $fillable = ['nom', 'parametres', 'user_id'];

    protected $casts = ['parametres' => 'array'];

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
