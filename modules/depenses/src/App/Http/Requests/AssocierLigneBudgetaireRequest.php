<?php

namespace Asnec\Depenses\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AssocierLigneBudgetaireRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'bon_commande_id' => 'required|integer|exists:expression_besoins,id',
            'ligne_budgetaire_id' => 'required|integer|exists:ligne_budgetaires,id'
        ];
    }

    public function messages(): array
    {
        return [
            'bon_commande_id.required' => 'L\'identifiant du bon de commande est obligatoire',
            'bon_commande_id.exists' => 'Le bon de commande n\'existe pas',
            'ligne_budgetaire_id.required' => 'L\'identifiant de la ligne budgétaire est obligatoire',
            'ligne_budgetaire_id.exists' => 'La ligne budgétaire n\'existe pas'
        ];
    }
}
