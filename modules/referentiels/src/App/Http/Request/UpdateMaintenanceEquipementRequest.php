<?php

namespace Asnec\Referentiels\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMaintenanceEquipementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'equipement_id' => 'sometimes|integer|exists:equipements,id_equipement',
            'numero_serie' => 'nullable|string|max:100',
            'type_maintenance' => 'sometimes|in:preventive,corrective,predictive,conditionnelle',
            'nature_intervention' => 'sometimes|in:inspection,nettoyage,reparation,remplacement,calibrage,mise_a_jour',
            'criticite' => 'sometimes|in:critique,haute,moyenne,basse',
            'titre' => 'sometimes|string|max:255',
            'description_probleme' => 'nullable|string',
            'description_intervention' => 'nullable|string',
            'date_planifiee' => 'sometimes|date',
            'duree_prevue_heures' => 'nullable|numeric|min:0|max:999.99',
            'frequence_jours' => 'nullable|integer|min:1',
            'date_debut_reel' => 'nullable|date',
            'date_fin_reel' => 'nullable|date|after_or_equal:date_debut_reel',
            'duree_reelle_heures' => 'nullable|numeric|min:0|max:999.99',
            'statut' => 'sometimes|in:planifiee,en_cours,terminee,annulee,reportee',
            'cout_estime' => 'nullable|numeric|min:0',
            'cout_reel' => 'nullable|numeric|min:0',
            'pieces_utilisees' => 'nullable|array',
            'outils_necessaires' => 'nullable|string',
            'resultat' => 'nullable|in:reussi,echec,partiel',
            'observations' => 'nullable|string',
            'recommandations' => 'nullable|string',
            'technicien_responsable_id' => 'nullable|integer|exists:users,id',
            'equipe_intervention' => 'nullable|array',
            'validateur_id' => 'nullable|integer|exists:users,id',
            'date_validation' => 'nullable|date',
            'prochaine_maintenance_prevue' => 'nullable|date',
        ];
    }

    public function messages(): array
    {
        return [
            'equipement_id.exists' => 'L\'équipement sélectionné n\'existe pas.',
            'type_maintenance.in' => 'Le type de maintenance doit être : préventive, corrective, prédictive ou conditionnelle.',
            'nature_intervention.in' => 'La nature de l\'intervention doit être : inspection, nettoyage, réparation, remplacement, calibrage ou mise à jour.',
            'criticite.in' => 'La criticité doit être : critique, haute, moyenne ou basse.',
            'titre.max' => 'Le titre ne doit pas dépasser 255 caractères.',
            'date_planifiee.date' => 'La date planifiée doit être une date valide.',
            'duree_prevue_heures.numeric' => 'La durée prévue doit être un nombre.',
            'duree_prevue_heures.min' => 'La durée prévue ne peut pas être négative.',
            'duree_prevue_heures.max' => 'La durée prévue ne peut pas dépasser 999.99 heures.',
            'frequence_jours.integer' => 'La fréquence doit être un nombre entier.',
            'frequence_jours.min' => 'La fréquence doit être d\'au moins 1 jour.',
            'date_fin_reel.after_or_equal' => 'La date de fin doit être postérieure ou égale à la date de début.',
            'duree_reelle_heures.numeric' => 'La durée réelle doit être un nombre.',
            'duree_reelle_heures.min' => 'La durée réelle ne peut pas être négative.',
            'duree_reelle_heures.max' => 'La durée réelle ne peut pas dépasser 999.99 heures.',
            'statut.in' => 'Le statut doit être : planifiée, en cours, terminée, annulée ou reportée.',
            'cout_estime.numeric' => 'Le coût estimé doit être un nombre.',
            'cout_estime.min' => 'Le coût estimé ne peut pas être négatif.',
            'cout_reel.numeric' => 'Le coût réel doit être un nombre.',
            'cout_reel.min' => 'Le coût réel ne peut pas être négatif.',
            'resultat.in' => 'Le résultat doit être : réussi, échec ou partiel.',
            'technicien_responsable_id.exists' => 'Le technicien responsable sélectionné n\'existe pas.',
            'validateur_id.exists' => 'Le validateur sélectionné n\'existe pas.',
        ];
    }

    /**
     * Gérer les erreurs de validation
     */
    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator)
    {
        $response = response()->json([
            'status' => false,
            'msg' => 'Erreurs de validation',
            'errors' => $validator->errors(),
            'data' => []
        ], 422);

        throw new \Illuminate\Validation\ValidationException($validator, $response);
    }
}