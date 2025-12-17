<?php

namespace Asnec\Etablissement\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class UpdateEvaluationRequest extends FormRequest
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
            'classe_id' => 'sometimes|required|exists:classes,id',
            'matiere_id' => 'sometimes|required|exists:matieres,id',
            'enseignant_id' => 'sometimes|required|exists:agents,id',
            'periode_id' => 'sometimes|required|exists:periodes,id',
            'type' => 'sometimes|required|in:devoir,composition',
            'libelle' => 'sometimes|required|string|max:255',
            'date_evaluation' => 'sometimes|required|date',
            'note_sur' => 'nullable|numeric|min:0|max:100',
            'actif' => 'nullable|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'classe_id.required' => 'La classe est obligatoire',
            'classe_id.exists' => 'La classe sélectionnée n\'existe pas',
            'matiere_id.required' => 'La matière est obligatoire',
            'matiere_id.exists' => 'La matière sélectionnée n\'existe pas',
            'enseignant_id.required' => 'L\'enseignant est obligatoire',
            'enseignant_id.exists' => 'L\'enseignant sélectionné n\'existe pas',
            'periode_id.required' => 'La période est obligatoire',
            'periode_id.exists' => 'La période sélectionnée n\'existe pas',
            'type.required' => 'Le type d\'évaluation est obligatoire',
            'type.in' => 'Le type doit être "devoir" ou "composition"',
            'libelle.required' => 'Le libellé est obligatoire',
            'libelle.string' => 'Le libellé doit être une chaîne de caractères',
            'libelle.max' => 'Le libellé ne doit pas dépasser 255 caractères',
            'date_evaluation.required' => 'La date d\'évaluation est obligatoire',
            'date_evaluation.date' => 'La date d\'évaluation doit être une date valide',
            'note_sur.numeric' => 'La note sur doit être un nombre',
            'note_sur.min' => 'La note sur ne peut pas être négative',
            'note_sur.max' => 'La note sur ne peut pas dépasser 100',
            'actif.boolean' => 'Le statut actif doit être un booléen',
        ];
    }
}

