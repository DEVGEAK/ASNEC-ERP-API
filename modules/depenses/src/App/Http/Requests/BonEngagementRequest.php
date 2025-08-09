<?php

namespace Asnec\Depenses\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BonEngagementRequest extends FormRequest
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
        $rules = [
            'document_engagement_id' => 'nullable|exists:document_engagements,id',
            'date_emission' => 'required|date',
            'montant_engagement' => 'required|numeric|min:0',
        ];

        // Si c'est une création (pas de bon_engagement), on ajoute les règles pour ref
        /*if (!$this->bon_engagement) {
            $rules['ref'] = 'required|string|unique:bon_engagements,ref';
            $rules['status'] = 'required|in:en_attente,valide,rejete';
        }*/

        return $rules;
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array
     */
    public function messages(): array
    {
        return [
            'document_engagement_id.required' => 'Le document d\'engagement est requis',
            'document_engagement_id.exists' => 'Le document d\'engagement sélectionné n\'existe pas',
            'date_emission.required' => 'La date d\'émission est requise',
            'date_emission.date' => 'La date d\'émission doit être une date valide',
            'montant_engagement.required' => 'Le montant de l\'engagement est requis',
            'montant_engagement.numeric' => 'Le montant de l\'engagement doit être un nombre',
            'montant_engagement.min' => 'Le montant de l\'engagement doit être supérieur à 0',
            'status.in' => 'Le statut doit être en_attente, valide ou rejete',
            'ref.unique' => 'Cette référence est déjà utilisée',
        ];
    }
} 