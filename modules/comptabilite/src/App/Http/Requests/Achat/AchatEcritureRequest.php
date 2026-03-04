<?php

namespace Asnec\Comptabilite\App\Http\Requests\Achat;

use Asnec\Comptabilite\App\Interfaces\Achat\IAchatEcritureRequest;
use Illuminate\Foundation\Http\FormRequest;

class AchatEcritureRequest extends FormRequest implements IAchatEcritureRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $action = $this->route()?->getActionMethod() ?? '';

        if ($action === 'genererEcritureComptant') {
            return [
                'facture_id' => 'required|integer|exists:factures,id',
                'paiement_id' => 'required|integer|exists:paiements,id',
            ];
        }

        if ($action === 'genererEcritureDecaissementAcompte') {
            return [
                'paiement_id' => 'required|integer|exists:paiements,id',
                'date_paiement' => 'nullable|date',
                'montant' => 'nullable|numeric|min:0',
                'entreprise_id' => 'nullable|integer|exists:entreprises,id',
                'journal_id' => 'nullable|integer|exists:journaux_comptables,id',
            ];
        }

        if ($action === 'genererEcritureImputationAvoir') {
            return [
                'avoir_id' => 'required|integer|exists:factures,id',
                'facture_id' => 'required|integer|exists:factures,id',
                'montant_imputation' => 'required|numeric|min:0.01',
            ];
        }

        if ($action === 'genererEcritureRemboursementAvoir') {
            return [
                'moyen_paiement_id' => 'required|integer|exists:moyen_paiement,id',
                'journal_id' => 'nullable|integer|exists:journaux_comptables,id',
            ];
        }

        return [];
    }
}
