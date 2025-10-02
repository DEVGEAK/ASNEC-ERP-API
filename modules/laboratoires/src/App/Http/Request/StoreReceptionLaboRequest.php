<?php

namespace Asnec\Laboratoires\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class StoreReceptionLaboRequest extends FormRequest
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
            'reception' => 'required|array',
            'reception.patient_id' => 'nullable|exists:patients,id',
            'reception.date_reception' => 'required|date',
            'reception.structure_partenaire_id' => 'nullable|exists:departments,id',

            'prescription' => 'required|array',
            'prescription.prescripteur_id' => 'nullable|exists:agents,id',
            'prescription.prescripteur' => 'nullable|string|max:255',
            'prescription.telephone_prescripteur' => 'nullable|string|max:20',
            'prescription.consultation_id' => 'nullable|exists:consultations,id',
            'prescription.date_prescription' => 'nullable|date',
            'prescription.renseignements_cliniques' => 'nullable|string',
            'prescription.diagnostic_provisoire' => 'nullable|string',
            'prescription.traitement_en_cours' => 'nullable|string',
            'prescription.niveau_priorite' => 'nullable|in:NORMAL,URGENT,TRES_URGENT',
            'prescription.statut_paiement' => 'nullable|in:NON_PAYE,PARTIEL,PAYE,GRATUIT,PREFERENCE_EXTERIEUR',
            'prescription.statut' => 'nullable|in:ENREGISTREE,VALIDEE,EN_ATTENTE_PRELEVEMENT,PRELEVEMENT_EFFECTUE,EN_COURS_ANALYSE,TERMINEE,ANNULEE',

            'examens_prescrits' => 'required|array|min:1',
            'examens_prescrits.*.prestation_id' => 'required|exists:prestations,id',
            'examens_prescrits.*.quantity' => 'nullable|integer|min:1',
            'examens_prescrits.*.statut' => 'nullable|in:DEMANDE,EN_ATTENTE_ANALYSE,ANALYSE_TERMINEE,VALIDE_BIOLOGISTE,ANNULE,REPORTE',
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array
     */
    public function messages(): array
    {
        return [
            'reception.required' => 'Les données de réception sont requises',
            'reception.patient_id.exists' => 'Le patient sélectionné n\'existe pas',
            'reception.date_reception.required' => 'La date de réception est requise',
            'reception.date_reception.date' => 'La date de réception doit être une date valide',
            'reception.structure_partenaire_id.exists' => 'La structure partenaire sélectionnée n\'existe pas',

            'prescription.required' => 'Les données de prescription sont requises',
            'prescription.prescripteur_id.exists' => 'Le prescripteur sélectionné n\'existe pas',
            'prescription.prescripteur.string' => 'Le nom du prescripteur doit être une chaîne de caractères',
            'prescription.prescripteur.max' => 'Le nom du prescripteur ne peut pas dépasser 255 caractères',
            'prescription.telephone_prescripteur.string' => 'Le téléphone du prescripteur doit être une chaîne de caractères',
            'prescription.telephone_prescripteur.max' => 'Le téléphone du prescripteur ne peut pas dépasser 20 caractères',
            'prescription.consultation_id.exists' => 'La consultation sélectionnée n\'existe pas',
            'prescription.date_prescription.date' => 'La date de prescription doit être une date valide',
            'prescription.niveau_priorite.in' => 'Le niveau de priorité doit être NORMAL, URGENT ou TRES_URGENT',
            'prescription.statut_paiement.in' => 'Le statut de paiement n\'est pas valide',
            'prescription.statut.in' => 'Le statut de prescription n\'est pas valide',

            'examens_prescrits.required' => 'Au moins un examen doit être prescrit',
            'examens_prescrits.min' => 'Au moins un examen doit être prescrit',
            'examens_prescrits.*.prestation_id.required' => 'L\'ID de la prestation est requis',
            'examens_prescrits.*.prestation_id.exists' => 'La prestation sélectionnée n\'existe pas',
            'examens_prescrits.*.quantity.integer' => 'La quantité doit être un nombre entier',
            'examens_prescrits.*.quantity.min' => 'La quantité doit être au moins 1',
            'examens_prescrits.*.statut.in' => 'Le statut de l\'examen n\'est pas valide',
        ];
    }
}
