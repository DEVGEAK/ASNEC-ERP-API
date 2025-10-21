<?php

namespace Asnec\Consultations\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class StoreConsultationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'date_cons' => 'required|date',
            'observations' => 'nullable|string',
            'type' => 'required|in:consultation,suivi',
            'department_id' => 'nullable|exists:departments,id',
            'agent_id' => 'required|exists:agents,id',
            'patient_id' => 'required|exists:patients,id',
            'reception_id' => 'nullable|exists:receptions,id',
            'parent_id' => 'nullable|exists:consultations,id',
            'conclusion_patient_id' => 'nullable|exists:conclusion_patients,id',
            
            // Nouveaux champs ajoutés
            'date_fin' => 'nullable|date',
            'duree_secondes' => 'nullable|integer|min:0',
            'date_debut' => 'nullable|date',
            'plainte_id' => 'nullable|exists:plaintes,id',
            'plainte_autre' => 'nullable|string|max:255',

            'parametre_vitaux' => 'nullable|array',
            'parametre_vitaux.temperature' => 'nullable|numeric',
            'parametre_vitaux.poids' => 'nullable|numeric',
            'parametre_vitaux.taille' => 'nullable|numeric',
            'parametre_vitaux.tension_arterielle' => 'nullable|numeric',
            'parametre_vitaux.respiration' => 'nullable|numeric',
            'parametre_vitaux.frequence_cardiaque' => 'nullable|numeric',
            'parametre_vitaux.perimetre_cranien' => 'nullable|string',
            'parametre_vitaux.perimetre_thoracique' => 'nullable|string',
            'parametre_vitaux.perimetre_brachial' => 'nullable|string',
            'parametre_vitaux.perimetre_abdominal' => 'nullable|string',

            'plaintes' => 'nullable|array',
            'plaintes.*' => 'exists:plaintes,id',

            'symptomes' => 'nullable|array',
            'symptomes.*.symptome_id' => 'required|exists:symptomes,id',
            'symptomes.*.nombre_jours' => 'nullable|integer|min:0',

            'diagnostiques' => 'nullable|array',
            'diagnostiques.*.pathologie_id' => 'required|exists:pathologies,id',

            'hypotheses' => 'nullable|array',
            'hypotheses.*.pathologie_id' => 'required|exists:pathologies,id',

            'conclusion' => 'nullable|string',
            'files' => 'nullable|array',
            'files.*' => 'file'
        ];

        // Validation dynamique pour prescription_examens (format simplifié ou complet)
        if ($this->has('prescription_examens') && is_array($this->prescription_examens)) {
            $rules['prescription_examens'] = 'nullable|array';

            // Détecter le format simplifié
            if (isset($this->prescription_examens[0]) && isset($this->prescription_examens[0]['prestation_id'])) {
                // Format simplifié: tableau direct
                $rules['prescription_examens.*.prestation_id'] = 'required|exists:prestations,id';
            } else {
                // Format complet: objet avec métadonnées
                $rules['prescription_examens.prescripteur_id'] = 'nullable|exists:agents,id';
                $rules['prescription_examens.date_prescription'] = 'nullable|date';
                $rules['prescription_examens.renseignements_cliniques'] = 'nullable|string';
                $rules['prescription_examens.diagnostic_provisoire'] = 'nullable|string';
                $rules['prescription_examens.traitement_en_cours'] = 'nullable|string';
                $rules['prescription_examens.niveau_priorite'] = 'nullable|in:NORMAL,URGENT,TRES_URGENT';
                $rules['prescription_examens.examens'] = 'nullable|array';
                $rules['prescription_examens.examens.*.prestation_id'] = 'required|exists:prestations,id';
            }
        }

        // Validation dynamique pour prescription_soins (format simplifié ou complet)
        if ($this->has('prescription_soins') && is_array($this->prescription_soins)) {
            $rules['prescription_soins'] = 'nullable|array';

            // Détecter le format simplifié
            if (isset($this->prescription_soins[0]) && isset($this->prescription_soins[0]['prestation_id'])) {
                // Format simplifié: tableau direct
                $rules['prescription_soins.*.prestation_id'] = 'required|exists:prestations,id';
            } else {
                // Format complet: objet avec métadonnées
                $rules['prescription_soins.prescripteur_id'] = 'nullable|exists:agents,id';
                $rules['prescription_soins.date_prescription'] = 'nullable|date';
                $rules['prescription_soins.instructions'] = 'nullable|string';
                $rules['prescription_soins.niveau_priorite'] = 'nullable|in:NORMAL,URGENT,TRES_URGENT';
                $rules['prescription_soins.soins'] = 'nullable|array';
                $rules['prescription_soins.soins.*.prestation_id'] = 'required|exists:prestations,id';
                $rules['prescription_soins.soins.*.instruction_specifique'] = 'nullable|string';
                $rules['prescription_soins.soins.*.frequence_par_jour'] = 'nullable|integer';
                $rules['prescription_soins.soins.*.duree_jours'] = 'nullable|integer';
            }
        }

        // Validation dynamique pour ordonnances (format simplifié ou complet)
        if ($this->has('ordonnances') && is_array($this->ordonnances)) {
            $rules['ordonnances'] = 'nullable|array';

            // Détecter le format simplifié
            if (isset($this->ordonnances[0]) && isset($this->ordonnances[0]['prestation_id'])) {
                // Format simplifié: tableau direct
                $rules['ordonnances.*.prestation_id'] = 'required|exists:prestations,id';
                $rules['ordonnances.*.posologie'] = 'nullable|string';
                $rules['ordonnances.*.quantite'] = 'nullable|integer';
                $rules['ordonnances.*.duree_jours'] = 'nullable|integer';
                $rules['ordonnances.*.voie_administration'] = 'nullable|in:ORALE,IV,IM,SC,TOPICALE,RECTALE,AUTRE';
                $rules['ordonnances.*.instruction_particuliere'] = 'nullable|string';
                $rules['ordonnances.*.substitution_autorisee'] = 'nullable|boolean';
            } else {
                // Format complet: objet avec métadonnées
                $rules['ordonnances.prescripteur_id'] = 'nullable|exists:agents,id';
                $rules['ordonnances.date_prescription'] = 'nullable|date';
                $rules['ordonnances.recommandations'] = 'nullable|string';
                $rules['ordonnances.type_ordonnance'] = 'nullable|in:STANDARD,RENOUVELABLE,EXCEPTION';
                $rules['ordonnances.duree_validite_jours'] = 'nullable|integer';
                $rules['ordonnances.medicaments'] = 'nullable|array';
                $rules['ordonnances.medicaments.*.prestation_id'] = 'required|exists:prestations,id';
                $rules['ordonnances.medicaments.*.posologie'] = 'required|string';
                $rules['ordonnances.medicaments.*.quantite'] = 'required|integer';
                $rules['ordonnances.medicaments.*.duree_jours'] = 'nullable|integer';
                $rules['ordonnances.medicaments.*.voie_administration'] = 'nullable|in:ORALE,IV,IM,SC,TOPICALE,RECTALE,AUTRE';
                $rules['ordonnances.medicaments.*.instruction_particuliere'] = 'nullable|string';
                $rules['ordonnances.medicaments.*.substitution_autorisee'] = 'nullable|boolean';
            }
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            // Champs principaux
            'date_cons.required' => 'La date de consultation est obligatoire.',
            'date_cons.date' => 'La date de consultation doit être une date valide.',
            'type.required' => 'Le type de consultation est obligatoire.',
            'type.in' => 'Le type de consultation doit être "consultation" ou "suivi".',
            'agent_id.required' => 'L\'agent est obligatoire.',
            'agent_id.exists' => 'L\'agent sélectionné n\'existe pas.',
            'patient_id.required' => 'Le patient est obligatoire.',
            'patient_id.exists' => 'Le patient sélectionné n\'existe pas.',
            'department_id.exists' => 'Le département sélectionné n\'existe pas.',
            'reception_id.exists' => 'La réception sélectionnée n\'existe pas.',
            'parent_id.exists' => 'La consultation parent sélectionnée n\'existe pas.',
            'conclusion_patient_id.exists' => 'La conclusion patient sélectionnée n\'existe pas.',
            
            // Nouveaux champs
            'date_fin.date' => 'La date de fin doit être une date valide.',
            'duree_secondes.integer' => 'La durée en secondes doit être un nombre entier.',
            'duree_secondes.min' => 'La durée en secondes doit être positive.',
            'date_debut.date' => 'La date de début doit être une date valide.',
            'plainte_id.exists' => 'La plainte sélectionnée n\'existe pas.',
            'plainte_autre.string' => 'La plainte autre doit être une chaîne de caractères.',
            'plainte_autre.max' => 'La plainte autre ne peut pas dépasser 255 caractères.',

            // Paramètres vitaux
            'parametre_vitaux.array' => 'Les paramètres vitaux doivent être un tableau.',
            'parametre_vitaux.temperature.numeric' => 'La température doit être un nombre.',
            'parametre_vitaux.poids.numeric' => 'Le poids doit être un nombre.',
            'parametre_vitaux.taille.numeric' => 'La taille doit être un nombre.',
            'parametre_vitaux.tension_arterielle.numeric' => 'La tension artérielle doit être un nombre.',
            'parametre_vitaux.respiration.numeric' => 'La fréquence respiratoire doit être un nombre.',
            'parametre_vitaux.frequence_cardiaque.numeric' => 'La fréquence cardiaque doit être un nombre.',
            'parametre_vitaux.perimetre_cranien.string' => 'Le périmètre crânien doit être une chaîne de caractères.',
            'parametre_vitaux.perimetre_thoracique.string' => 'Le périmètre thoracique doit être une chaîne de caractères.',
            'parametre_vitaux.perimetre_brachial.string' => 'Le périmètre brachial doit être une chaîne de caractères.',
            'parametre_vitaux.perimetre_abdominal.string' => 'Le périmètre abdominal doit être une chaîne de caractères.',

            // Plaintes et symptômes
            'plaintes.array' => 'Les plaintes doivent être un tableau.',
            'plaintes.*.exists' => 'Une ou plusieurs plaintes sélectionnées n\'existent pas.',
            'symptomes.array' => 'Les symptômes doivent être un tableau.',
            'symptomes.*.symptome_id.required' => 'L\'ID du symptôme est obligatoire.',
            'symptomes.*.symptome_id.exists' => 'Un ou plusieurs symptômes sélectionnés n\'existent pas.',
            'symptomes.*.nombre_jours.integer' => 'Le nombre de jours doit être un nombre entier.',
            'symptomes.*.nombre_jours.min' => 'Le nombre de jours doit être positif.',

            // Prescriptions d'examens
            'prescription_examens.array' => 'La prescription d\'examens doit être un tableau.',
            'prescription_examens.prescripteur_id.exists' => 'Le prescripteur sélectionné n\'existe pas.',
            'prescription_examens.date_prescription.date' => 'La date de prescription doit être une date valide.',
            'prescription_examens.niveau_priorite.in' => 'Le niveau de priorité doit être NORMAL, URGENT ou TRES_URGENT.',
            'prescription_examens.examens.array' => 'Les examens doivent être un tableau.',
            'prescription_examens.examens.*.prestation_id.required' => 'La prestation est obligatoire pour chaque examen.',
            'prescription_examens.examens.*.prestation_id.exists' => 'Une ou plusieurs prestations d\'examens n\'existent pas.',

            // Prescriptions de soins
            'prescription_soins.array' => 'La prescription de soins doit être un tableau.',
            'prescription_soins.prescripteur_id.exists' => 'Le prescripteur sélectionné n\'existe pas.',
            'prescription_soins.date_prescription.date' => 'La date de prescription doit être une date valide.',
            'prescription_soins.niveau_priorite.in' => 'Le niveau de priorité doit être NORMAL, URGENT ou TRES_URGENT.',
            'prescription_soins.soins.array' => 'Les soins doivent être un tableau.',
            'prescription_soins.soins.*.prestation_id.required' => 'La prestation est obligatoire pour chaque soin.',
            'prescription_soins.soins.*.prestation_id.exists' => 'Une ou plusieurs prestations de soins n\'existent pas.',
            'prescription_soins.soins.*.frequence_par_jour.integer' => 'La fréquence par jour doit être un nombre entier.',
            'prescription_soins.soins.*.duree_jours.integer' => 'La durée en jours doit être un nombre entier.',

            // Ordonnances
            'ordonnances.array' => 'L\'ordonnance doit être un tableau.',
            'ordonnances.prescripteur_id.exists' => 'Le prescripteur sélectionné n\'existe pas.',
            'ordonnances.date_prescription.date' => 'La date de prescription doit être une date valide.',
            'ordonnances.type_ordonnance.in' => 'Le type d\'ordonnance doit être STANDARD, RENOUVELABLE ou EXCEPTION.',
            'ordonnances.duree_validite_jours.integer' => 'La durée de validité doit être un nombre entier.',
            'ordonnances.medicaments.array' => 'Les médicaments doivent être un tableau.',
            'ordonnances.medicaments.*.prestation_id.required' => 'La prestation est obligatoire pour chaque médicament.',
            'ordonnances.medicaments.*.prestation_id.exists' => 'Une ou plusieurs prestations de médicaments n\'existent pas.',
            'ordonnances.medicaments.*.posologie.required' => 'La posologie est obligatoire pour chaque médicament.',
            'ordonnances.medicaments.*.posologie.string' => 'La posologie doit être une chaîne de caractères.',
            'ordonnances.medicaments.*.quantite.required' => 'La quantité est obligatoire pour chaque médicament.',
            'ordonnances.medicaments.*.quantite.integer' => 'La quantité doit être un nombre entier.',
            'ordonnances.medicaments.*.duree_jours.integer' => 'La durée en jours doit être un nombre entier.',
            'ordonnances.medicaments.*.voie_administration.in' => 'La voie d\'administration doit être ORALE, IV, IM, SC, TOPICALE, RECTALE ou AUTRE.',
            'ordonnances.medicaments.*.substitution_autorisee.boolean' => 'La substitution autorisée doit être vrai ou faux.',

            // Diagnostiques
            'diagnostiques.array' => 'Les diagnostiques doivent être un tableau.',
            'diagnostiques.*.pathologie_id.required' => 'La pathologie est obligatoire pour chaque diagnostic.',
            'diagnostiques.*.pathologie_id.exists' => 'Une ou plusieurs pathologies de diagnostic n\'existent pas.',

            // Hypothèses
            'hypotheses.array' => 'Les hypothèses doivent être un tableau.',
            'hypotheses.*.pathologie_id.required' => 'La pathologie est obligatoire pour chaque hypothèse.',
            'hypotheses.*.pathologie_id.exists' => 'Une ou plusieurs pathologies d\'hypothèse n\'existent pas.',

            // Autres champs
            'conclusion.string' => 'La conclusion doit être une chaîne de caractères.',
            'observations.string' => 'Les observations doivent être une chaîne de caractères.',
            'files.array' => 'Les fichiers doivent être un tableau.',
            'files.*.file' => 'Chaque élément doit être un fichier valide.',
        ];
    }
}
