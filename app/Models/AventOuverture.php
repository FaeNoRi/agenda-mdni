<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Une case du calendrier de l'avent ouverte par un utilisateur (année + jour). */
class AventOuverture extends Model
{
    protected $table = 'avent_ouvertures';

    protected $fillable = ['user_id', 'annee', 'jour'];

    protected $casts = ['annee' => 'integer', 'jour' => 'integer'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
