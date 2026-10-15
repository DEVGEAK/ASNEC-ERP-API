<?php

namespace Asnec\Base\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class UpdateEquipeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nom'                        => 'sometimes|required|string|max:255',
            'type'                       => 'sometimes|required|in:commerciale,assistant,developpeur,crm,projet,support',
            'description'                => 'nullable|string',
            'actif'                      => 'nullable|boolean',
            'agent_ids'                  => 'nullable|array',
            'agent_ids.*.agent_id'       => 'required_with:agent_ids|exists:agents,id',
            'agent_ids.*.role_equipe'    => 'nullable|string|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'nom.required'                   => "Le nom de l'équipe est obligatoire.",
            'nom.max'                        => 'Le nom ne doit pas dépasser 255 caractères.',
            'type.required'                  => "Le type d'équipe est obligatoire.",
            'type.in'                        => 'Le type doit être: commerciale, assistant, developpeur, crm, projet ou support.',
            'agent_ids.*.agent_id.exists'    => "Un des agents sélectionnés n'existe pas.",
        ];
    }
}
