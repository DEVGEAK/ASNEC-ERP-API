<?php

namespace Asnec\Projet\App\Http\Request\Tache;

use Illuminate\Foundation\Http\FormRequest;

class StoreDependanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tache_predecesseur_id' => 'required|integer|exists:taches,id',
            'type'                  => 'nullable|string|in:finish_to_start,start_to_start,finish_to_finish,start_to_finish',
            'decalage_jours'        => 'nullable|integer',
        ];
    }

    public function messages(): array
    {
        return [
            'tache_predecesseur_id.required' => 'La tâche prédécesseur est obligatoire.',
            'tache_predecesseur_id.exists'   => 'La tâche prédécesseur sélectionnée est invalide.',
            'type.in'                        => 'Le type de dépendance est invalide.',
        ];
    }
}
