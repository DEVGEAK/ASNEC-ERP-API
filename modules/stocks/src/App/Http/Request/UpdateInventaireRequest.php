<?php

namespace Asnec\Stocks\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class UpdateInventaireRequest extends FormRequest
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
            'entrepot_id' => 'sometimes|required|exists:departments,id',
            'date_inventaire' => 'sometimes|required|date|after_or_equal:today',
            'type_inventaire' => 'sometimes|required|in:COMPLET,PARTIEL,TOURNANT',
            'observations' => 'nullable|string|max:1000',
        ];
    }

    public function messages(): array
    {
        return [
            'entrepot_id.required' => 'L\'entrepôt est obligatoire',
            'entrepot_id.exists' => 'L\'entrepôt sélectionné n\'existe pas',
            'date_inventaire.required' => 'La date d\'inventaire est obligatoire',
            'date_inventaire.date' => 'La date d\'inventaire doit être une date valide',
            'date_inventaire.after_or_equal' => 'La date d\'inventaire ne peut pas être antérieure à aujourd\'hui',
            'type_inventaire.required' => 'Le type d\'inventaire est obligatoire',
            'type_inventaire.in' => 'Le type d\'inventaire doit être COMPLET, PARTIEL ou TOURNANT',
            'observations.max' => 'Les observations ne doivent pas dépasser 1000 caractères',
        ];
    }
}