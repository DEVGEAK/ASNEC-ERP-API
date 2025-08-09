<?php

namespace Asnec\Depenses\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PaiementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'bon_caisse_id' => 'required|exists:bon_caisses,id',
            'ref' => 'nullable|string|unique:paiements,ref,' . ($this->paiement ?? ''),
            'montant_paye' => 'required|numeric|min:0',
            'mode_reglement' => 'required|in:NUMERAIRE,CHEQUE,VIREMENT,NA',
            'statut_paiement' => 'required|in:EN_ATTENTE,NA,PROGRAMME,PAYE,REJETE,EN_INSTANCE',
        ];
    }

    public function messages(): array
    {
        return [
            'bon_caisse_id.required' => 'Le bon de caisse est requis',
            'bon_caisse_id.exists' => 'Le bon de caisse sélectionné n\'existe pas',
            'ref.required' => 'La référence est requise',
            'ref.unique' => 'Cette référence est déjà utilisée',
            'montant_paye.required' => 'Le montant payé est requis',
            'montant_paye.numeric' => 'Le montant payé doit être un nombre',
            'mode_reglement.required' => 'Le mode de règlement est requis',
            'mode_reglement.in' => 'Le mode de règlement est invalide',
            'statut_paiement.required' => 'Le statut du paiement est requis',
            'statut_paiement.in' => 'Le statut du paiement est invalide',
        ];
    }
} 