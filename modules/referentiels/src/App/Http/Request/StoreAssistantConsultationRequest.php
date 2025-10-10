<?php

namespace Asnec\Referentiels\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class StoreAssistantConsultationRequest extends FormRequest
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
            // Assistant consultation main fields
            'nom' => 'required|string|max:255',
            'description' => 'nullable|string',
            'actif' => 'boolean',

            // Proposition hypothese fields
            'pathologie_id' => 'required|exists:pathologies,id',
            'type_presomption' => 'nullable|in:FAIBLE,MOYENNE,FORTE,CONFIRMEE',
            'score_seuil' => 'nullable|numeric|min:0|max:99.99',

            // Symptomes
            'symptomes' => 'required|array|min:1',
            'symptomes.*.symptome_id' => 'required|exists:symptomes,id',
            'symptomes.*.poids' => 'required|numeric|min:0|max:9.99',
            'symptomes.*.presence_obligatoire' => 'boolean',
            'symptomes.*.ordre_importance' => 'nullable|integer|min:0',
            'symptomes.*.commentaire' => 'nullable|string',

            // Protocole fields
            'source_id' => 'nullable|exists:sources_protocole,id',
            'version_protocole_id' => 'nullable|exists:version_protocoles,id',

            // Médicaments (prescriptions)
            'medicaments' => 'nullable|array',
            'medicaments.*.prestation_id' => 'required|exists:prestations,id',
            'medicaments.*.posologie' => 'nullable|string|max:200',
            'medicaments.*.duree_jours' => 'nullable|integer|min:1',
            'medicaments.*.voie_administration' => 'nullable|in:ORALE,IV,IM,SC,TOPICALE',
            'medicaments.*.condition_prescription' => 'nullable|string|max:500',

            // Examens
            'examens' => 'nullable|array',
            'examens.*.prestation_id' => 'required|exists:prestations,id',
            'examens.*.renseignements_cliniques' => 'nullable|string',
            'examens.*.indication' => 'nullable|string',
            'examens.*.niveau_priorite' => 'nullable|in:NORMAL,URGENT,TRES_URGENT',
            'examens.*.ordre' => 'nullable|integer|min:0',

            // Soins
            'soins' => 'nullable|array',
            'soins.*.prestation_id' => 'required|exists:prestations,id',
            'soins.*.instruction_specifique' => 'nullable|string',
            'soins.*.frequence_par_jour' => 'nullable|integer|min:1',
            'soins.*.duree_jours' => 'nullable|integer|min:1',
            'soins.*.niveau_priorite' => 'nullable|in:NORMAL,URGENT,TRES_URGENT',
            'soins.*.ordre' => 'nullable|integer|min:0',

            // Medicaments alternatifs (array of prestation IDs)
            'medicaments_alternatifs' => 'nullable|array',
            'medicaments_alternatifs.*' => 'exists:prestations,id',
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
            'nom.required' => 'Le nom de l\'assistant de consultation est obligatoire',
            'nom.max' => 'Le nom ne doit pas dépasser 255 caractères',
            
            'pathologie_id.required' => 'La pathologie est obligatoire',
            'pathologie_id.exists' => 'La pathologie sélectionnée n\'existe pas',
            
            'type_presomption.in' => 'Le type de présomption doit être FAIBLE, MOYENNE, FORTE ou CONFIRMEE',
            'score_seuil.numeric' => 'Le score seuil doit être numérique',
            'score_seuil.min' => 'Le score seuil doit être au minimum 0',
            'score_seuil.max' => 'Le score seuil doit être au maximum 99.99',
            
            'symptomes.required' => 'Au moins un symptôme est obligatoire',
            'symptomes.array' => 'Les symptômes doivent être un tableau',
            'symptomes.min' => 'Au moins un symptôme est requis',
            'symptomes.*.symptome_id.required' => 'L\'ID du symptôme est obligatoire',
            'symptomes.*.symptome_id.exists' => 'Le symptôme sélectionné n\'existe pas',
            'symptomes.*.poids.required' => 'Le poids du symptôme est obligatoire',
            'symptomes.*.poids.numeric' => 'Le poids doit être numérique',
            'symptomes.*.poids.min' => 'Le poids doit être au minimum 0',
            'symptomes.*.poids.max' => 'Le poids doit être au maximum 9.99',
            'symptomes.*.ordre_importance.integer' => 'L\'ordre d\'importance doit être un entier',
            'symptomes.*.ordre_importance.min' => 'L\'ordre d\'importance doit être au minimum 0',
            
            'source_id.exists' => 'La source du protocole sélectionnée n\'existe pas',
            'version_protocole_id.exists' => 'La version du protocole sélectionnée n\'existe pas',
            
            'medicaments.array' => 'Les médicaments doivent être un tableau',
            'medicaments.*.prestation_id.required' => 'L\'ID de la prestation médicament est obligatoire',
            'medicaments.*.prestation_id.exists' => 'La prestation médicament sélectionnée n\'existe pas',
            'medicaments.*.posologie.max' => 'La posologie ne doit pas dépasser 200 caractères',
            'medicaments.*.duree_jours.integer' => 'La durée en jours doit être un entier',
            'medicaments.*.duree_jours.min' => 'La durée doit être au minimum 1 jour',
            'medicaments.*.voie_administration.in' => 'La voie d\'administration doit être ORALE, IV, IM, SC ou TOPICALE',
            'medicaments.*.condition_prescription.max' => 'La condition de prescription ne doit pas dépasser 500 caractères',
            
            'examens.array' => 'Les examens doivent être un tableau',
            'examens.*.prestation_id.required' => 'L\'ID de la prestation examen est obligatoire',
            'examens.*.prestation_id.exists' => 'La prestation examen sélectionnée n\'existe pas',
            'examens.*.niveau_priorite.in' => 'Le niveau de priorité doit être NORMAL, URGENT ou TRES_URGENT',
            'examens.*.ordre.integer' => 'L\'ordre doit être un entier',
            'examens.*.ordre.min' => 'L\'ordre doit être au minimum 0',
            
            'soins.array' => 'Les soins doivent être un tableau',
            'soins.*.prestation_id.required' => 'L\'ID de la prestation soin est obligatoire',
            'soins.*.prestation_id.exists' => 'La prestation soin sélectionnée n\'existe pas',
            'soins.*.frequence_par_jour.integer' => 'La fréquence par jour doit être un entier',
            'soins.*.frequence_par_jour.min' => 'La fréquence par jour doit être au minimum 1',
            'soins.*.duree_jours.integer' => 'La durée en jours doit être un entier',
            'soins.*.duree_jours.min' => 'La durée doit être au minimum 1 jour',
            'soins.*.niveau_priorite.in' => 'Le niveau de priorité doit être NORMAL, URGENT ou TRES_URGENT',
            'soins.*.ordre.integer' => 'L\'ordre doit être un entier',
            'soins.*.ordre.min' => 'L\'ordre doit être au minimum 0',
            
            'medicaments_alternatifs.array' => 'Les médicaments alternatifs doivent être un tableau',
            'medicaments_alternatifs.*.exists' => 'Une prestation médicament alternatif n\'existe pas',
        ];
    }
}

