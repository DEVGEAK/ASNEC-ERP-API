<?php

namespace Asnec\Referentiels\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class StoreMaintenanceEquipementRequest extends FormRequest
{
    public function authorize(): bool
    {
        \Log::info('🛡️ [StoreMaintenanceEquipementRequest] Authorization check');
        return true;
    }

    public function rules(): array
    {
        \Log::info('📋 [StoreMaintenanceEquipementRequest] Définition des règles de validation');
        \Log::info('📥 [StoreMaintenanceEquipementRequest] Données reçues:', $this->all());

        return [
            'equipement_id' => 'required|integer|exists:equipements,id_equipement',
            'numero_serie' => 'nullable|string|max:100',
            'type_maintenance' => 'required|in:preventive,corrective,predictive,conditionnelle',
            'nature_intervention' => 'required|in:inspection,nettoyage,reparation,remplacement,calibrage,mise_a_jour',
            'criticite' => 'in:critique,haute,moyenne,basse',
            'titre' => 'required|string|max:255',
            'description_probleme' => 'nullable|string',
            'description_intervention' => 'nullable|string',
            'date_planifiee' => 'required|date|after_or_equal:today',
            'duree_prevue_heures' => 'nullable|numeric|min:0|max:999.99',
            'frequence_jours' => 'nullable|integer|min:1',
            'cout_estime' => 'nullable|numeric|min:0',
            'outils_necessaires' => 'nullable|string',
            'technicien_responsable_id' => 'nullable|integer|exists:users,id',
            'equipe_intervention' => 'nullable|array',
            'maintenance_parent_id' => 'nullable|integer|exists:maintenance_equipements,id',
            'is_sous_maintenance' => 'boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'equipement_id.required' => 'L\'équipement est obligatoire.',
            'equipement_id.exists' => 'L\'équipement sélectionné n\'existe pas.',
            'type_maintenance.required' => 'Le type de maintenance est obligatoire.',
            'type_maintenance.in' => 'Le type de maintenance doit être : préventive, corrective, prédictive ou conditionnelle.',
            'nature_intervention.required' => 'La nature de l\'intervention est obligatoire.',
            'nature_intervention.in' => 'La nature de l\'intervention doit être : inspection, nettoyage, réparation, remplacement, calibrage ou mise à jour.',
            'criticite.in' => 'La criticité doit être : critique, haute, moyenne ou basse.',
            'titre.required' => 'Le titre est obligatoire.',
            'titre.max' => 'Le titre ne doit pas dépasser 255 caractères.',
            'date_planifiee.required' => 'La date planifiée est obligatoire.',
            'date_planifiee.date' => 'La date planifiée doit être une date valide.',
            'date_planifiee.after_or_equal' => 'La date planifiée ne peut pas être antérieure à aujourd\'hui.',
            'duree_prevue_heures.numeric' => 'La durée prévue doit être un nombre.',
            'duree_prevue_heures.min' => 'La durée prévue ne peut pas être négative.',
            'duree_prevue_heures.max' => 'La durée prévue ne peut pas dépasser 999.99 heures.',
            'frequence_jours.integer' => 'La fréquence doit être un nombre entier.',
            'frequence_jours.min' => 'La fréquence doit être d\'au moins 1 jour.',
            'cout_estime.numeric' => 'Le coût estimé doit être un nombre.',
            'cout_estime.min' => 'Le coût estimé ne peut pas être négatif.',
            'technicien_responsable_id.exists' => 'Le technicien responsable sélectionné n\'existe pas.',
            'maintenance_parent_id.exists' => 'La maintenance parent sélectionnée n\'existe pas.',
        ];
    }

    /**
     * Gérer les erreurs de validation
     */
    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator)
    {
        \Log::error('❌ [StoreMaintenanceEquipementRequest] Erreurs de validation:', [
            'errors' => $validator->errors()->toArray(),
            'data' => $this->all()
        ]);

        $response = response()->json([
            'status' => false,
            'msg' => 'Erreurs de validation',
            'errors' => $validator->errors(),
            'data' => []
        ], 422);

        throw new \Illuminate\Validation\ValidationException($validator, $response);
    }
}