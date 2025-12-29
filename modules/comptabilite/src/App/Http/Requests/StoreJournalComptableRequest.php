<?php

namespace Asnec\Comptabilite\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreJournalComptableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'entreprise_id' => 'required|exists:entreprises,id',
            'code' => 'required|string|max:10|unique:journaux_comptables,code,NULL,id,entreprise_id,' . $this->entreprise_id,
            'libelle' => 'required|string|max:100',
            'description' => 'nullable|string|max:500',
            'type_journal' => 'required|in:vente,achat,banque,caisse,operations_diverses,a_nouveaux,situation,extourne',
            'compte_contrepartie_id' => 'nullable|exists:plan_comptable,id',
            'compte_tresorerie_id' => 'nullable|exists:plan_comptable,id',
            'compte_defaut_tresorerie_id' => 'nullable|exists:plan_comptable,id',
            'prefixe_piece' => 'nullable|string|max:10',
            'numero_piece_actuel' => 'nullable|integer|min:1',
            'format_numero' => 'nullable|string|max:50',
            'autoriser_saisie_manuelle' => 'boolean',
            'obliger_equilibre' => 'boolean',
            'obliger_piece_justificative' => 'boolean',
            'exercice_id' => 'nullable|exists:exercices_comptables,id',
            'ordre_affichage' => 'nullable|integer',
            'couleur' => 'nullable|string|size:7|regex:/^#[0-9A-Fa-f]{6}$/',
            'icone' => 'nullable|string|max:50',
            'actif' => 'boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'entreprise_id.required' => 'L\'entreprise est obligatoire',
            'entreprise_id.exists' => 'L\'entreprise sélectionnée n\'existe pas',
            'code.required' => 'Le code est obligatoire',
            'code.unique' => 'Ce code existe déjà pour cette entreprise',
            'libelle.required' => 'Le libellé est obligatoire',
            'type_journal.required' => 'Le type de journal est obligatoire',
            'type_journal.in' => 'Le type de journal sélectionné est invalide',
            'couleur.regex' => 'La couleur doit être au format hexadécimal (ex: #FF5733)',
        ];
    }
}

