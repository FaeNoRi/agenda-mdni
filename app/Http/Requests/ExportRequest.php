<?php

namespace App\Http\Requests;

use App\Support\ExportPeriode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Forme de la demande d'export (aperçu, téléchargement, envoi, modèle). Le contenu des filtres et des colonnes
 * est vérifié ensuite contre la liste blanche de la source (ExportRegistre::normaliser).
 */
class ExportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'source' => ['required', 'string', 'max:40'],
            'periode' => ['required', Rule::in(ExportPeriode::IDS)],
            'du' => ['nullable', 'date_format:Y-m-d', 'required_if:periode,perso'],
            'au' => ['nullable', 'date_format:Y-m-d', 'required_if:periode,perso', 'after_or_equal:du'],
            'filtres' => ['nullable', 'array'],
            'colonnes' => ['nullable', 'array', 'max:40'],
            'colonnes.*' => ['string', 'max:40'],
            'format' => ['required', Rule::in(['xlsx', 'csv', 'pdf'])],
            'synthese' => ['nullable', 'boolean'],
            'dates_fr' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['du' => 'date de début', 'au' => 'date de fin', 'periode' => 'période'];
    }
}
