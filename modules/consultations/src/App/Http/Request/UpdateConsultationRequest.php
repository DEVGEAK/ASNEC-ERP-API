<?php

namespace Asnec\Consultations\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class UpdateConsultationRequest extends FormRequest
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
            'department_id' => 'required|exists:departments,id',
            'agent_id' => 'required|exists:agents,id',
            'patient_id' => 'required|exists:patients,id',
            'reception_id' => 'nullable|exists:receptions,id',
            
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
} 