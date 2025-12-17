<?php

namespace Asnec\Etablissement\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class UpdateClasseRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'niveau_id' => 'sometimes|required|exists:niveaux,id',
            'libelle' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'nullable|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'niveau_id.required' => 'Le niveau est obligatoire',
            'niveau_id.exists' => 'Le niveau sélectionné n\'existe pas',
            'libelle.required' => 'Le libellé est obligatoire',
            'libelle.string' => 'Le libellé doit être une chaîne de caractères',
            'libelle.max' => 'Le libellé ne doit pas dépasser 255 caractères',
            'status.boolean' => 'Le statut doit être un booléen',
        ];
    }
}

