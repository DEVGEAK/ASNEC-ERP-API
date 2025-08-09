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
        return [
            'date_cons' => 'required|date',
            'observations' => 'nullable|string',
            'type' => 'required|in:consultation,suivi',
            'department_id' => 'nullable|exists:departments,id',
            'agent_id' => 'required|exists:agents,id',
            'patient_id' => 'required|exists:patients,id',
            'reception_id' => 'nullable|exists:receptions,id',
            'parent_id' => 'nullable|exists:consultations,id',
            'conclusion_patient_id' => 'nullable|exists:conclusion_patients,id',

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
            'symptomes.*' => 'exists:symptomes,id',

            'prescription_soins' => 'nullable|array',
            'prescription_soins.*.prestation_id' => 'required|exists:prestations,id',

            'prescription_examens' => 'nullable|array',
            'prescription_examens.*.prestation_id' => 'required|exists:prestations,id',

            'diagnostiques' => 'nullable|array',
            'diagnostiques.*.pathologie_id' => 'required|exists:pathologies,id',

            'hypotheses' => 'nullable|array',
            'hypotheses.*.pathologie_id' => 'required|exists:pathologies,id',

            'ordonnances' => 'nullable|array',
            'ordonnances.*.prestation_id' => 'required|exists:prestations,id',
            'ordonnances.*.posologie' => 'required|string',
            'ordonnances.*.quantite' => 'required|integer',
            'conclusion' => 'nullable|string',
            'files' => 'nullable|array',
            'files.*' => 'file'
        ];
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
            'symptomes.*.exists' => 'Un ou plusieurs symptômes sélectionnés n\'existent pas.',

            // Prescriptions de soins
            'prescription_soins.array' => 'Les prescriptions de soins doivent être un tableau.',
            'prescription_soins.*.prestation_id.required' => 'La prestation est obligatoire pour chaque prescription de soin.',
            'prescription_soins.*.prestation_id.exists' => 'Une ou plusieurs prestations de soins n\'existent pas.',

            // Prescriptions d'examens
            'prescription_examens.array' => 'Les prescriptions d\'examens doivent être un tableau.',
            'prescription_examens.*.prestation_id.required' => 'La prestation est obligatoire pour chaque prescription d\'examen.',
            'prescription_examens.*.prestation_id.exists' => 'Une ou plusieurs prestations d\'examens n\'existent pas.',

            // Diagnostiques
            'diagnostiques.array' => 'Les diagnostiques doivent être un tableau.',
            'diagnostiques.*.pathologie_id.required' => 'La pathologie est obligatoire pour chaque diagnostic.',
            'diagnostiques.*.pathologie_id.exists' => 'Une ou plusieurs pathologies de diagnostic n\'existent pas.',

            // Hypothèses
            'hypotheses.array' => 'Les hypothèses doivent être un tableau.',
            'hypotheses.*.pathologie_id.required' => 'La pathologie est obligatoire pour chaque hypothèse.',
            'hypotheses.*.pathologie_id.exists' => 'Une ou plusieurs pathologies d\'hypothèse n\'existent pas.',

            // Ordonnances
            'ordonnances.array' => 'Les ordonnances doivent être un tableau.',
            'ordonnances.*.prestation_id.required' => 'La prestation est obligatoire pour chaque ordonnance.',
            'ordonnances.*.prestation_id.exists' => 'Une ou plusieurs prestations d\'ordonnance n\'existent pas.',
            'ordonnances.*.posologie.required' => 'La posologie est obligatoire pour chaque ordonnance.',
            'ordonnances.*.posologie.string' => 'La posologie doit être une chaîne de caractères.',
            'ordonnances.*.quantite.required' => 'La quantité est obligatoire pour chaque ordonnance.',
            'ordonnances.*.quantite.integer' => 'La quantité doit être un nombre entier.',

            // Autres champs
            'conclusion.string' => 'La conclusion doit être une chaîne de caractères.',
            'observations.string' => 'Les observations doivent être une chaîne de caractères.',
            'files.array' => 'Les fichiers doivent être un tableau.',
            'files.*.file' => 'Chaque élément doit être un fichier valide.',
        ];
    }
}
