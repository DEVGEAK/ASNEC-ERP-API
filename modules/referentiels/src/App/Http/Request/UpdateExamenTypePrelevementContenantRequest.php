<?php

namespace Asnec\Referentiels\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class UpdateExamenTypePrelevementContenantRequest extends FormRequest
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
            'libelle' => 'sometimes|required|string|max:255',
            'examen_id' => 'sometimes|required|integer|min:1',
            'type_prelevement_id' => 'sometimes|required|integer|exists:type_prelevements,id',
            'contenant_id' => 'sometimes|required|integer|exists:contenants,id_contenant',
            'quantite' => 'nullable|integer|min:1',
            'ordre_priorite' => 'nullable|integer|min:1',
            'obligatoire' => 'nullable|boolean',
            'commentaire' => 'nullable|string|max:1000',
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'libelle.required' => 'Le libellé est obligatoire',
            'libelle.string' => 'Le libellé doit être une chaîne de caractères',
            'libelle.max' => 'Le libellé ne doit pas dépasser :max caractères',

            'examen_id.required' => 'L\'ID de l\'examen est obligatoire',
            'examen_id.integer' => 'L\'ID de l\'examen doit être un nombre entier',
            'examen_id.min' => 'L\'ID de l\'examen doit être positif',

            'type_prelevement_id.required' => 'Le type de prélèvement est obligatoire',
            'type_prelevement_id.integer' => 'L\'ID du type de prélèvement doit être un nombre entier',
            'type_prelevement_id.exists' => 'Le type de prélèvement sélectionné n\'existe pas',

            'contenant_id.required' => 'Le contenant est obligatoire',
            'contenant_id.integer' => 'L\'ID du contenant doit être un nombre entier',
            'contenant_id.exists' => 'Le contenant sélectionné n\'existe pas',

            'quantite.integer' => 'La quantité doit être un nombre entier',
            'quantite.min' => 'La quantité doit être au moins :min',

            'ordre_priorite.integer' => 'L\'ordre de priorité doit être un nombre entier',
            'ordre_priorite.min' => 'L\'ordre de priorité doit être au moins :min',

            'obligatoire.boolean' => 'Le champ obligatoire doit être vrai ou faux',

            'commentaire.string' => 'Le commentaire doit être une chaîne de caractères',
            'commentaire.max' => 'Le commentaire ne doit pas dépasser :max caractères',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'libelle' => 'libellé',
            'examen_id' => 'examen',
            'type_prelevement_id' => 'type de prélèvement',
            'contenant_id' => 'contenant',
            'quantite' => 'quantité',
            'ordre_priorite' => 'ordre de priorité',
            'obligatoire' => 'obligatoire',
            'commentaire' => 'commentaire',
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            // Récupérer l'ID de l'enregistrement en cours de modification
            $currentId = $this->route('id');

            // Vérifier l'unicité de la combinaison examen + type_prelevement + contenant (sauf pour l'enregistrement actuel)
            if ($this->has('examen_id') || $this->has('type_prelevement_id') || $this->has('contenant_id')) {
                $query = \Asnec\Referentiels\App\Models\ExamenTypePrelevementContenant::where('id', '!=', $currentId);

                // Récupérer les valeurs actuelles si pas fournies dans la requête
                $currentRecord = \Asnec\Referentiels\App\Models\ExamenTypePrelevementContenant::find($currentId);

                if ($currentRecord) {
                    $examenId = $this->examen_id ?? $currentRecord->examen_id;
                    $typePrelevementId = $this->type_prelevement_id ?? $currentRecord->type_prelevement_id;
                    $contenantId = $this->contenant_id ?? $currentRecord->contenant_id;

                    $exists = $query->where([
                        'examen_id' => $examenId,
                        'type_prelevement_id' => $typePrelevementId,
                        'contenant_id' => $contenantId,
                    ])->exists();

                    if ($exists) {
                        $validator->errors()->add(
                            'combination',
                            'Cette combinaison examen-type de prélèvement-contenant existe déjà.'
                        );
                    }
                }
            }

            // Vérifier l'unicité de l'ordre de priorité pour un même examen (sauf pour l'enregistrement actuel)
            if ($this->has('ordre_priorite') && ($this->has('examen_id') || $currentId)) {
                $currentRecord = \Asnec\Referentiels\App\Models\ExamenTypePrelevementContenant::find($currentId);

                if ($currentRecord) {
                    $examenId = $this->examen_id ?? $currentRecord->examen_id;

                    $priorityExists = \Asnec\Referentiels\App\Models\ExamenTypePrelevementContenant::where('id', '!=', $currentId)
                        ->where([
                            'examen_id' => $examenId,
                            'ordre_priorite' => $this->ordre_priorite,
                        ])->exists();

                    if ($priorityExists) {
                        $validator->errors()->add(
                            'ordre_priorite',
                            'Cet ordre de priorité est déjà utilisé pour cet examen.'
                        );
                    }
                }
            }
        });
    }
}