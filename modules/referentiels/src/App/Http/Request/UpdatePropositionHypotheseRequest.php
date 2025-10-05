<?php

namespace Asnec\Referentiels\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePropositionHypotheseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nom' => 'required|string|max:255',
            'pathologie_id' => 'required|exists:pathologies,id',
            'type_presomption' => 'nullable|in:FAIBLE,MOYENNE,FORTE,CONFIRMEE',
            'score_seuil' => 'nullable|numeric|min:0|max:99.99',
            'actif' => 'nullable|boolean',
            'symptomes' => 'nullable|array',
            'symptomes.*.symptome_id' => 'required_with:symptomes|exists:symptomes,id',
            'symptomes.*.poids' => 'nullable|numeric|min:0|max:9.99',
            'symptomes.*.presence_obligatoire' => 'nullable|boolean',
            'symptomes.*.ordre_importance' => 'nullable|integer|min:0',
            'symptomes.*.commentaire' => 'nullable|string',
        ];
    }

    public function messages(): array
    {
        return [
            'nom.required' => 'Le nom est obligatoire',
            'nom.string' => 'Le nom doit être une chaîne de caractères',
            'pathologie_id.required' => 'La pathologie est obligatoire',
            'pathologie_id.exists' => 'La pathologie sélectionnée n\'existe pas',
            'type_presomption.in' => 'Le type de présomption doit être FAIBLE, MOYENNE, FORTE ou CONFIRMEE',
            'score_seuil.numeric' => 'Le score seuil doit être un nombre',
            'score_seuil.min' => 'Le score seuil doit être supérieur ou égal à 0',
            'score_seuil.max' => 'Le score seuil ne peut pas dépasser 99.99',
            'actif.boolean' => 'Le statut actif doit être vrai ou faux',
            'symptomes.array' => 'Les symptômes doivent être fournis sous forme de tableau',
            'symptomes.*.symptome_id.exists' => 'Un ou plusieurs symptômes sélectionnés n\'existent pas',
            'symptomes.*.poids.numeric' => 'Le poids doit être un nombre',
            'symptomes.*.poids.min' => 'Le poids doit être supérieur ou égal à 0',
            'symptomes.*.poids.max' => 'Le poids ne peut pas dépasser 9.99',
        ];
    }
}
