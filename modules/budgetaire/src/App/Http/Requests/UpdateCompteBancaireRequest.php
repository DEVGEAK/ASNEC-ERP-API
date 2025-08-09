<?php

namespace Asnec\Budgetaire\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCompteBancaireRequest extends FormRequest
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
            'code_banque' => 'sometimes|string|max:20',
            'nom_banque' => 'sometimes|string|max:100',
            'numero_compte' => 'sometimes|string|max:50',
            'IBAN' => 'sometimes|string|max:34',
            'solde_actuel' => 'sometimes|numeric',
            'solde_disponible' => 'sometimes|numeric',
            'date_ouverture' => 'sometimes|date',
            'date_cloture' => 'nullable|date',
            'Statut' => 'sometimes|string|max:20',
            'titulaire_principal' => 'sometimes|string|max:100',
            'co_titulaires' => 'nullable|string',
            'type_compte' => 'sometimes|string|max:50',
            'limite_credit' => 'nullable|numeric',
            'contact_banque' => 'nullable|string|max:100',
            'coordonnees_banque' => 'nullable|string',
            'lignes_budgetaires' => 'nullable|array',
            'lignes_budgetaires.*' => 'exists:ligne_budgetaires,id'
        ];
    }
}
