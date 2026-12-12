<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Un export réalisé par un utilisateur (les 10 derniers sont conservés), pour le bouton « Refaire ». */
class ExportHistorique extends Model
{
    public const MAX_PAR_UTILISATEUR = 10;

    protected $table = 'export_historiques';

    protected $fillable = ['user_id', 'libelle', 'periode_texte', 'parametres', 'lignes'];

    protected $casts = ['parametres' => 'array'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Enregistre un export et ne garde que les plus récents de l'utilisateur. */
    public static function noter(User $user, string $libelle, string $periodeTexte, array $parametres, int $lignes): self
    {
        $h = self::create([
            'user_id' => $user->id,
            'libelle' => mb_substr($libelle, 0, 150),
            'periode_texte' => mb_substr($periodeTexte, 0, 60),
            'parametres' => $parametres,
            'lignes' => $lignes,
        ]);

        $garder = self::where('user_id', $user->id)->orderByDesc('id')->limit(self::MAX_PAR_UTILISATEUR)->pluck('id');
        self::where('user_id', $user->id)->whereNotIn('id', $garder)->delete();

        return $h;
    }
}
