<?php

namespace Asnec\Raa\App\Http\Request;

use Asnec\Raa\App\Services\RendezVousService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreRendezVousRequest extends FormRequest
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
            "patient_id" => "nullable|exists:patients,id",
            "patient" => "nullable|exists:patients,id",
            "consultation_id" => "nullable|exists:consultations,id",
            "parent_id" => "nullable|exists:rendez_vous,id",
            "agent_id" => "required_without:department_id|nullable|exists:agents,id",
            "etat" => "required|in:normal,urgent",
            "date_programme" => "required|date",
            "date_rappel" => "nullable|date",
            "heure_debut" => "required|date_format:H:i",
            "heure_fin" => "required|date_format:H:i|after:heure_debut",
            "motif" => "required|in:Consultation,Suivi,Examen,Autre,Contrôle",
            "contenu" => "nullable|string",
            "statut" => "nullable|in:Prévu,Terminé,Annulé,Reporté",
            "department_id" => "required_without:agent_id|nullable|exists:departments,id",
        ];
    }

    public function messages(): array
    {
        return [
            'patient_id.required_without' => 'Le champ patient est obligatoire si aucune consultation n\'est sélectionnée.',
            'patient_id.exists' => 'Le patient sélectionné est invalide.',

            'patient.exists' => 'Le patient sélectionné est invalide.',

            'consultation_id.exists' => 'La consultation sélectionnée est invalide.',

            'agent_id.required_without' => 'Le champ agent est obligatoire si aucun département n\'est sélectionné.',
            'agent_id.exists' => 'L\'agent sélectionné est invalide.',

            'etat.required' => 'Le champ état est obligatoire.',
            'etat.in' => 'L\'état doit être soit "normal" soit "urgent".',

            'date.required' => 'La date du rendez-vous est obligatoire.',
            'date.date' => 'La date du rendez-vous doit être une date valide.',

            'date_rappel.date' => 'La date de rappel doit être une date valide.',

            'heure_debut.required' => 'L\'heure de début est obligatoire.',
            'heure_debut.date_format' => 'L\'heure de début doit être au format HH:mm.',

            'heure_fin.required' => 'L\'heure de fin est obligatoire.',
            'heure_fin.date_format' => 'L\'heure de fin doit être au format HH:mm.',
            'heure_fin.after' => 'L\'heure de fin doit être après l\'heure de début.',

            'motif.required' => 'Le champ motif est obligatoire.',
            'motif.in' => 'Le motif doit être soit "consultation", "suivi", "examen" ou "autre".',

            'contenu.string' => 'Le contenu doit être une chaîne de caractères.',

            'statut.required' => 'Le champ statut est obligatoire.',
            'statut.in' => 'Le statut doit être soit "prévu", "terminé" ou "annulé".',

            'department_id.required_without' => 'Le champ département est obligatoire si aucun agent n\'est sélectionné.',
            'department_id.exists' => 'Le département sélectionné est invalide.',
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $this->validateCreneauDisponible($validator);
        });
    }

    /**
     * Valide que le créneau est disponible pour l'agent
     */
    private function validateCreneauDisponible(Validator $validator): void
    {
        $agentId = $this->input('agent_id');
        $date = $this->input('date_programme');
        $heureDebut = $this->input('heure_debut');
        $heureFin = $this->input('heure_fin');

        // Vérifier que tous les champs nécessaires sont présents
        if (!$agentId || !$date || !$heureDebut || !$heureFin) {
            \Log::info('Validation créneau ignorée - champs manquants', [
                'agent_id' => $agentId,
                'date_programme' => $date,
                'heure_debut' => $heureDebut,
                'heure_fin' => $heureFin
            ]);
            return;
        }

        try {
            $rendezVousService = app(RendezVousService::class);
            
            // Obtenir l'ID du rendez-vous en cours de modification si applicable
            $rendezVousId = $this->route('id') ?? null;
            
            \Log::info('Début validation créneau', [
                'agent_id' => $agentId,
                'date_programme' => $date,
                'heure_debut' => $heureDebut,
                'heure_fin' => $heureFin,
                'rendez_vous_id' => $rendezVousId
            ]);
            
            $isDisponible = $rendezVousService->creneauDisponible($agentId, $date, $heureDebut, $heureFin, $rendezVousId);
            
            \Log::info('Résultat validation créneau', ['disponible' => $isDisponible]);
            
            if (!$isDisponible) {
                $validator->errors()->add('creneau', 'Ce créneau horaire n\'est pas disponible pour cet agent. Il y a un conflit avec un autre rendez-vous.');
            }
        } catch (\Exception $e) {
            \Log::error('Erreur lors de la validation du créneau', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'agent_id' => $agentId,
                'date_programme' => $date,
                'heure_debut' => $heureDebut,
                'heure_fin' => $heureFin
            ]);
            
            // En cas d'erreur technique, on laisse passer la validation
            // plutôt que de bloquer la création d'un rendez-vous
            \Log::warning('Validation du créneau ignorée à cause d\'une erreur technique');
        }
    }

    /**
     * Récupère les créneaux disponibles pour un agent et une date
     * (Méthode utilitaire pour l'API)
     */
    public static function getCreneauxLibres(int $agentId, string $date, int $dureeMinutes = 30): array
    {
        try {
            $rendezVousService = app(RendezVousService::class);
            return $rendezVousService->suggererCreneauxLibres($agentId, $date, $dureeMinutes);
        } catch (\Exception $e) {
            \Log::error('Erreur lors de la récupération des créneaux libres: ' . $e->getMessage());
            return [];
        }
    }
}
