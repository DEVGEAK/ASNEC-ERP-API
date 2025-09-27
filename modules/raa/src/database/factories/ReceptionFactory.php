<?php

namespace Modules\Raa\Database\factories;

use Asnec\Raa\App\Models\Patient;
use Asnec\Raa\App\Models\Reception;
use Asnec\Referentiels\App\Models\Department;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\Asnec\Raa\App\Models\Reception>
 */
class ReceptionFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Reception::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'date_reception' => $this->faker->dateTimeBetween('-30 days', 'now'),
            'patient_id' => Patient::inRandomOrder()->first()?->id,
            'numero_personne_contact' => $this->faker->optional(0.3)->numerify('0##########'),
            'nom_personne_contact' => $this->faker->optional(0.3)->name(),
            'parent_id' => null, // On l'assigne dans les states spécifiques
            'relation' => $this->faker->optional(0.3)->randomElement([
                'Conjoint(e)', 'Ami(e)', 'Frère', 'Soeur', 'Enfant', 'Autre parent'
            ]),
            'reference_motif' => $this->faker->optional(0.4)->randomElement([
                'Consultation spécialisée', 'Examens complémentaires', 'Suivi médical', 'Urgence', 'Contrôle post-opératoire', 'Vaccination', 'Bilan de santé'
            ]),
            'reference_structure_id' => Department::inRandomOrder()->first()?->id,
            'department_id' => Department::inRandomOrder()->first()?->id,
            'type_arrive' => $this->faker->randomElement(['Référence', 'Auto-référe', 'Contre référés']),
            'type_reception' => $this->faker->randomElement(['Ordinaire', 'Urgences']),
            'numero_ticket' => 'TK' . microtime(true) * 10000 . $this->faker->randomNumber(2, true),
            'nep' => 'NEP' . microtime(true) * 10000 . $this->faker->randomNumber(3, true),
            'status' => $this->faker->randomElement(['AC', 'NC']), // Actif, Non conforme
            'urgence' => $this->faker->boolean(15), // 15% de chance d'être en urgence
            'urgence_motif' => null,
            'urgence_provenance' => null,
            'urgence_etat_patient' => null,
            'created_by' => User::inRandomOrder()->first()?->id,
            'updated_by' => null,
            'archived_by' => null,
            'date_archivage' => null,
            'raison_archivage' => null,
            'is_archived' => false,
            'traite' => false,
            'date_traite' => null,
            'traite_by' => null,
        ];
    }

    /**
     * Configure the model factory.
     */
    public function configure(): static
    {
        return $this->afterMaking(function (Reception $reception) {
            // Si c'est une urgence, remplir les champs d'urgence
            if ($reception->urgence) {
                $reception->urgence_motif = $this->faker->randomElement([
                    'Accident de la route', 'Crise cardiaque', 'Accident domestique', 
                    'Complications médicales', 'Traumatisme', 'Brûlure', 'Intoxication', 'Autre urgence'
                ]);
                $reception->urgence_provenance = $this->faker->randomElement([
                    'Domicile', 'Hôpital', 'Autre', 'Accident de la route'
                ]);
                $reception->urgence_etat_patient = $this->faker->randomElement([
                    'Conscient', 'Inconscient', 'Agité', 'Mort'
                ]);
            }
            
            // Assurer que les valeurs d'enum sont correctes
            if ($reception->relation && !in_array($reception->relation, ['Conjoint(e)', 'Ami(e)', 'Frère', 'Soeur', 'Enfant', 'Autre parent'])) {
                $reception->relation = $this->faker->randomElement([
                    'Conjoint(e)', 'Ami(e)', 'Frère', 'Soeur', 'Enfant', 'Autre parent'
                ]);
            }
        });
    }

    /**
     * Indique que la réception est en urgence
     */
    public function urgence(): static
    {
        return $this->state(fn (array $attributes) => [
            'urgence' => true,
            'type_reception' => 'Urgences',
            'urgence_motif' => $this->faker->randomElement([
                'Accident de la route', 'Crise cardiaque', 'Accident domestique', 
                'Complications médicales', 'Traumatisme', 'Brûlure', 'Intoxication', 'Autre urgence'
            ]),
            'urgence_provenance' => $this->faker->randomElement([
                'Domicile', 'Hôpital', 'Autre', 'Accident de la route'
            ]),
            'urgence_etat_patient' => $this->faker->randomElement([
                'Conscient', 'Inconscient', 'Agité', 'Mort'
            ]),
        ]);
    }

    /**
     * Indique que la réception est une consultation normale
     */
    public function consultation(): static
    {
        return $this->state(fn (array $attributes) => [
            'urgence' => false,
            'type_reception' => 'Ordinaire',
            'urgence_motif' => null,
            'urgence_provenance' => null,
            'urgence_etat_patient' => null,
        ]);
    }

    /**
     * Indique que la réception est non conforme
     */
    public function nonConforme(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'NC',
            'updated_by' => User::inRandomOrder()->first()?->id,
        ]);
    }

    /**
     * Indique que la réception est archivée
     */
    public function archivee(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_archived' => true,
            'archived_by' => User::inRandomOrder()->first()?->id,
            'date_archivage' => $this->faker->dateTimeBetween('-30 days', 'now'),
            'raison_archivage' => $this->faker->randomElement([
                'Traitement terminé', 'Annulation patient', 'Erreur de saisie', 'Doublon', 'Autre'
            ]),
        ]);
    }

    /**
     * Indique que la réception a une personne de contact
     */
    public function avecPersonneContact(): static
    {
        return $this->state(fn (array $attributes) => [
            'numero_personne_contact' => $this->faker->numerify('0##########'),
            'nom_personne_contact' => $this->faker->name(),
            'relation' => $this->faker->randomElement([
                'Conjoint(e)', 'Ami(e)', 'Frère', 'Soeur', 'Enfant', 'Autre parent'
            ]),
        ]);
    }

    /**
     * Indique que la réception est une réception enfant (suivi)
     */
    public function enfant(): static
    {
        return $this->state(fn (array $attributes) => [
            'parent_id' => Reception::inRandomOrder()->first()?->id,
            'nep' => null, // Les réceptions enfant n'ont pas de NEP
            'status' => 'AC',
        ]);
    }

    /**
     * Indique que la réception est récente (aujourd'hui)
     */
    public function aujourdhui(): static
    {
        return $this->state(fn (array $attributes) => [
            'date_reception' => now(),
        ]);
    }

    /**
     * Indique que la réception est d'hier
     */
    public function hier(): static
    {
        return $this->state(fn (array $attributes) => [
            'date_reception' => now()->subDay(),
        ]);
    }

    /**
     * Indique que la réception est de cette semaine
     */
    public function cetteSemaine(): static
    {
        return $this->state(fn (array $attributes) => [
            'date_reception' => $this->faker->dateTimeBetween('-7 days', 'now'),
        ]);
    }
}