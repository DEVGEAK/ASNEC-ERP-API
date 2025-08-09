<?php

namespace Asnec\Budgetaire\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCompteBancaireRequest extends FormRequest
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
            'code_banque' => 'required|string|max:20',
            'nom_banque' => 'required|string|max:100',
            'numero_compte' => 'required|string|max:50',
            'IBAN' => 'required|string|max:34',
            'solde_actuel' => 'required|numeric',
            'solde_disponible' => 'required|numeric',
            'date_ouverture' => 'required|date',
            'date_cloture' => 'nullable|date',
            'Statut' => 'required|string|max:20',
            'titulaire_principal' => 'required|string|max:100',
            'co_titulaires' => 'nullable|string',
            'type_compte' => 'required|string|max:50',
            'limite_credit' => 'nullable|numeric',
            'contact_banque' => 'nullable|string|max:100',
            'coordonnees_banque' => 'nullable|string',
            'lignes_budgetaires' => 'nullable|array',
            'lignes_budgetaires.*' => 'exists:ligne_budgetaires,id'
        ];
    }
}
