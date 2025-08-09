<?php

namespace Modules\Raa\Database\factories;

use App\Models\Agent;
use Asnec\Raa\App\Models\Patient;
use Asnec\Raa\App\Models\RendezVous;
use Asnec\Consultations\App\Models\Consultation;
use Asnec\Referentiels\App\Models\Department;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\Asnec\Raa\App\Models\RendezVous>
 */
class RendezVousFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = RendezVous::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $dateProgramme = $this->faker->dateTimeBetween('-3 months', '+3 months');
        $heureDebut = $this->faker->time('H:i');
        $heureFin = $this->faker->optional(0.8)->time('H:i');

        return [
            'patient_id' => Patient::inRandomOrder()->first()?->id,
            'parent_id' => null,
            'agent_id' => Agent::inRandomOrder()->first()?->id,
            'department_id' => Department::inRandomOrder()->first()?->id,
            'motif' => $this->faker->randomElement([
                'Consultation', 'Suivi', 'Examen', 'Contrôle', 'Autre'
            ]),
            'motif_autre' => null,
            'contenu' => $this->faker->optional(0.6)->paragraph(),
            'contenu_traite' => null,
            'date_programme' => $dateProgramme->format('Y-m-d'),
            'date_rappel' => $this->faker->optional(0.4)->dateTimeBetween('+1 day', '+1 month')?->format('Y-m-d'),
            'heure_debut' => $heureDebut,
            'heure_fin' => $heureFin,
            'etat' => $this->faker->randomElement(['normal', 'urgent']),
            'statut' => $this->faker->randomElement(['Prévu', 'Effectué', 'Annulé', 'Reporté']),
            'consultation_id' => null,
            'created_by' => User::inRandomOrder()->first()?->id,
            'updated_by' => null,
            'traited_by' => null,
        ];
    }

    /**
     * Indique que le rendez-vous est urgent
     */
    public function urgent(): static
    {
        return $this->state(fn (array $attributes) => [
            'etat' => 'urgent',
            'motif' => $this->faker->randomElement(['Consultation', 'Examen']),
            'date_programme' => now()->addDays(rand(0, 3))->format('Y-m-d'),
        ]);
    }

    /**
     * Indique que le rendez-vous est normal (non urgent)
     */
    public function normal(): static
    {
        return $this->state(fn (array $attributes) => [
            'etat' => 'normal',
        ]);
    }

    /**
     * Indique que le rendez-vous est prévu
     */
    public function prevu(): static
    {
        return $this->state(fn (array $attributes) => [
            'statut' => 'Prévu',
            'date_programme' => $this->faker->dateTimeBetween('now', '+2 months')->format('Y-m-d'),
            'contenu_traite' => null,
            'traited_by' => null,
        ]);
    }

    /**
     * Indique que le rendez-vous a été effectué
     */
    public function effectue(): static
    {
        return $this->state(fn (array $attributes) => [
            'statut' => 'Effectué',
            'date_programme' => $this->faker->dateTimeBetween('-1 month', 'now')->format('Y-m-d'),
            'contenu_traite' => $this->faker->paragraph(),
            'traited_by' => User::inRandomOrder()->first()?->id,
        ]);
    }

    /**
     * Indique que le rendez-vous a été annulé
     */
    public function annule(): static
    {
        return $this->state(fn (array $attributes) => [
            'statut' => 'Annulé',
            'contenu_traite' => $this->faker->randomElement([
                'Patient absent',
                'Médecin indisponible',
                'Urgence médicale',
                'Demande du patient',
                'Problème technique',
                'Autre'
            ]),
            'traited_by' => User::inRandomOrder()->first()?->id,
        ]);
    }

    /**
     * Indique que le rendez-vous a été reporté
     */
    public function reporte(): static
    {
        return $this->state(fn (array $attributes) => [
            'statut' => 'Reporté',
            'contenu_traite' => $this->faker->randomElement([
                'Report à la demande du patient',
                'Indisponibilité du médecin',
                'Problème d\'agenda',
                'Autre engagement'
            ]),
            'traited_by' => User::inRandomOrder()->first()?->id,
        ]);
    }

    /**
     * Rendez-vous pour consultation médicale
     */
    public function consultation(): static
    {
        return $this->state(fn (array $attributes) => [
            'motif' => 'Consultation',
            'contenu' => $this->faker->randomElement([
                'Consultation générale',
                'Bilan de santé',
                'Première consultation',
                'Consultation de routine'
            ]),
        ]);
    }

    /**
     * Rendez-vous pour suivi médical
     */
    public function suivi(): static
    {
        return $this->state(fn (array $attributes) => [
            'motif' => 'Suivi',
            'contenu' => $this->faker->randomElement([
                'Suivi post-opératoire',
                'Suivi de traitement',
                'Contrôle d\'évolution',
                'Suivi régulier'
            ]),
        ]);
    }

    /**
     * Rendez-vous pour examen médical
     */
    public function examen(): static
    {
        return $this->state(fn (array $attributes) => [
            'motif' => 'Examen',
            'contenu' => $this->faker->randomElement([
                'Examen cardiologique',
                'Examen neurologique',
                'Bilan sanguin',
                'Radiographie',
                'Échographie'
            ]),
        ]);
    }

    /**
     * Rendez-vous pour contrôle médical
     */
    public function controle(): static
    {
        return $this->state(fn (array $attributes) => [
            'motif' => 'Contrôle',
            'contenu' => $this->faker->randomElement([
                'Contrôle tension artérielle',
                'Contrôle glycémie',
                'Contrôle post-traitement',
                'Contrôle général'
            ]),
        ]);
    }

    /**
     * Rendez-vous avec motif personnalisé
     */
    public function motifAutre(string $motifAutre = null): static
    {
        return $this->state(fn (array $attributes) => [
            'motif' => 'Autre',
            'motif_autre' => $motifAutre ?? $this->faker->sentence(),
        ]);
    }

    /**
     * Rendez-vous avec date rappel
     */
    public function avecRappel(): static
    {
        return $this->state(fn (array $attributes) => [
            'date_rappel' => $this->faker->dateTimeBetween('+1 day', '+1 month')->format('Y-m-d'),
        ]);
    }

    /**
     * Rendez-vous sans date rappel
     */
    public function sansRappel(): static
    {
        return $this->state(fn (array $attributes) => [
            'date_rappel' => null,
        ]);
    }

    /**
     * Rendez-vous avec horaires précis
     */
    public function avecHoraires(string $heureDebut = null, string $heureFin = null): static
    {
        return $this->state(fn (array $attributes) => [
            'heure_debut' => $heureDebut ?? $this->faker->time('H:i'),
            'heure_fin' => $heureFin ?? $this->faker->time('H:i'),
        ]);
    }

    /**
     * Rendez-vous dans les heures d'ouverture standard
     */
    public function heuresOuverture(): static
    {
        $heureDebut = $this->faker->dateTimeBetween('08:00', '16:00')->format('H:i');
        $heureFin = date('H:i', strtotime($heureDebut . ' +30 minutes'));
        
        return $this->state(fn (array $attributes) => [
            'heure_debut' => $heureDebut,
            'heure_fin' => $heureFin,
        ]);
    }

    /**
     * Rendez-vous lié à une consultation
     */
    public function avecConsultation(): static
    {
        return $this->state(fn (array $attributes) => [
            'consultation_id' => Consultation::inRandomOrder()->first()?->id,
        ]);
    }

    /**
     * Rendez-vous pour un patient spécifique
     */
    public function pourPatient(Patient $patient): static
    {
        return $this->state(fn (array $attributes) => [
            'patient_id' => $patient->id,
        ]);
    }

    /**
     * Rendez-vous avec un agent spécifique
     */
    public function avecAgent(Agent $agent): static
    {
        return $this->state(fn (array $attributes) => [
            'agent_id' => $agent->id,
        ]);
    }

    /**
     * Rendez-vous dans un département spécifique
     */
    public function dansDepartement(Department $department): static
    {
        return $this->state(fn (array $attributes) => [
            'department_id' => $department->id,
        ]);
    }

    /**
     * Rendez-vous enfant (sous-rendez-vous)
     */
    public function enfantDe(RendezVous $parent): static
    {
        return $this->state(fn (array $attributes) => [
            'parent_id' => $parent->id,
            'patient_id' => $parent->patient_id,
            'agent_id' => $parent->agent_id,
            'department_id' => $parent->department_id,
        ]);
    }

    /**
     * Rendez-vous du jour
     */
    public function aujourdhui(): static
    {
        return $this->state(fn (array $attributes) => [
            'date_programme' => now()->format('Y-m-d'),
        ]);
    }

    /**
     * Rendez-vous de la semaine
     */
    public function cetteSemaine(): static
    {
        return $this->state(fn (array $attributes) => [
            'date_programme' => $this->faker->dateTimeBetween('monday this week', 'sunday this week')->format('Y-m-d'),
        ]);
    }

    /**
     * Rendez-vous du mois
     */
    public function ceMois(): static
    {
        return $this->state(fn (array $attributes) => [
            'date_programme' => $this->faker->dateTimeBetween('first day of this month', 'last day of this month')->format('Y-m-d'),
        ]);
    }
}