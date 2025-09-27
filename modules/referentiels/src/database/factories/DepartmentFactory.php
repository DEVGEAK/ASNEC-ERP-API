<?php

namespace Asnec\Referentiels\database\factories;

use Asnec\Referentiels\App\Models\Department;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class DepartmentFactory extends Factory
{
    protected $model = Department::class;

    public function definition(): array
    {
        return [
            'code_department_sys' => 'DEPT' . microtime(true) * 10000 . $this->faker->randomNumber(2),
            'code_department' => 'D' . strtoupper($this->faker->lexify('???')) . $this->faker->randomNumber(3),
            'name' => $this->generateDepartmentName(),
            'slug' => null, // Auto-généré par le modèle
            'adresse' => $this->faker->address(),
            'telephone' => $this->faker->phoneNumber(),
            'latitude' => $this->faker->latitude(-90, 90),
            'longitude' => $this->faker->longitude(-180, 180),
            'email' => $this->faker->unique()->companyEmail(),
            'status' => $this->faker->boolean(85),
            'visible_acceuil' => $this->faker->boolean(70),
            'status_system' => true,
            'type' => $this->faker->randomElement(['DIRECTION', 'SERVICE', 'UNITE', 'ENTREPOT']),
            'type_entrepot' => $this->faker->randomElement(['CENTRALE', 'RELAIS']),
            'ville_entrepot' => $this->faker->optional(0.3)->city(),
            'date_debut_travaux' => $this->faker->optional(0.2)->dateTimeBetween('-2 years', 'now'),
            'date_fin_travaux' => $this->faker->optional(0.1)->dateTimeBetween('now', '+1 year'),
            'description' => $this->faker->optional(0.8)->paragraph(),
            'responsable_nom' => $this->faker->name(),
            'pourcentage_partenaire_pres' => $this->faker->optional(0.3)->numberBetween(5, 50),
            'responsable_telephone' => $this->faker->phoneNumber(),
            'parent_id' => null, // Sera assigné pour les sous-départements
            'tiers_id' => null,
            'created_by' => User::inRandomOrder()->first()?->id,
            'updated_by' => null,
            'delete_by' => null,
        ];
    }

    private function generateDepartmentName(): string
    {
        return $this->faker->randomElement([
            // Services médicaux
            'Service de Cardiologie',
            'Service de Neurologie',
            'Service de Pédiatrie',
            'Service de Gynécologie-Obstétrique',
            'Service de Chirurgie Générale',
            'Service de Médecine Interne',
            'Service d\'Orthopédie',
            'Service de Dermatologie',
            'Service d\'Ophtalmologie',
            'Service d\'ORL',
            'Service de Pneumologie',
            'Service de Gastro-entérologie',
            'Service d\'Urologie',
            'Service d\'Oncologie',
            'Service de Rhumatologie',
            'Service de Psychiatrie',
            'Service de Radiologie',
            'Service d\'Anesthésie-Réanimation',

            // Unités spécialisées
            'Unité de Soins Intensifs',
            'Unité de Néonatologie',
            'Unité de Gériatrie',
            'Unité d\'Hémodialyse',
            'Unité de Chimiothérapie',
            'Unité de Kinésithérapie',
            'Unité d\'Imagerie Médicale',
            'Unité de Laboratoire',
            'Unité de Bloc Opératoire',
            'Unité d\'Urgences',

            // Services administratifs
            'Direction Générale',
            'Direction Médicale',
            'Direction des Soins Infirmiers',
            'Service des Admissions',
            'Service de Facturation',
            'Service des Archives',
            'Service Informatique',
            'Service de Maintenance',
            'Service de Sécurité',
            'Service de Restauration',

            // Entrepôts et logistique
            'Pharmacie Centrale',
            'Entrepôt Matériel Médical',
            'Entrepôt Général',
            'Service Logistique',
            'Magasin Central',
        ]) . ' ' . round(microtime(true) * 10000) . $this->faker->randomNumber(2);
    }

    /**
     * Département actif
     */
    public function actif(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => true,
            'status_system' => true,
        ]);
    }

    /**
     * Département inactif
     */
    public function inactif(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => false,
        ]);
    }

    /**
     * Département de type DIRECTION
     */
    public function direction(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'DIRECTION',
            'name' => $this->faker->randomElement([
                'Direction Générale',
                'Direction Médicale',
                'Direction des Soins Infirmiers',
                'Direction Administrative',
                'Direction des Ressources Humaines',
                'Direction Financière'
            ]) . ' ' . $this->faker->randomNumber(2),
            'visible_acceuil' => false,
        ]);
    }

    /**
     * Département de type SERVICE
     */
    public function service(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'SERVICE',
            'name' => $this->faker->randomElement([
                'Service de Cardiologie',
                'Service de Neurologie',
                'Service de Pédiatrie',
                'Service de Gynécologie',
                'Service de Chirurgie',
                'Service de Médecine Interne',
                'Service d\'Orthopédie',
                'Service de Dermatologie'
            ]) . ' ' . $this->faker->randomNumber(2),
            'visible_acceuil' => true,
        ]);
    }

    /**
     * Département de type UNITE
     */
    public function unite(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'UNITE',
            'name' => $this->faker->randomElement([
                'Unité de Soins Intensifs',
                'Unité de Néonatologie',
                'Unité de Gériatrie',
                'Unité d\'Hémodialyse',
                'Unité de Kinésithérapie',
                'Unité d\'Imagerie',
                'Unité de Laboratoire',
                'Unité d\'Urgences'
            ]) . ' ' . $this->faker->randomNumber(2),
            'visible_acceuil' => true,
        ]);
    }

    /**
     * Département de type ENTREPOT
     */
    public function entrepot(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'ENTREPOT',
            'type_entrepot' => $this->faker->randomElement(['CENTRALE', 'RELAIS']),
            'name' => $this->faker->randomElement([
                'Pharmacie Centrale',
                'Entrepôt Matériel Médical',
                'Entrepôt Général',
                'Magasin Central',
                'Dépôt Médicaments'
            ]) . ' ' . $this->faker->randomNumber(2),
            'ville_entrepot' => $this->faker->city(),
            'visible_acceuil' => false,
        ]);
    }

    /**
     * Département visible à l'accueil
     */
    public function visibleAccueil(): static
    {
        return $this->state(fn (array $attributes) => [
            'visible_acceuil' => true,
            'status' => true,
        ]);
    }

    /**
     * Sous-département d'un département parent
     */
    public function enfantDe(Department $parent): static
    {
        return $this->state(fn (array $attributes) => [
            'parent_id' => $parent->id,
            'type' => 'UNITE', // Les sous-départements sont généralement des unités
        ]);
    }

    /**
     * Département avec travaux en cours
     */
    public function enTravaux(): static
    {
        return $this->state(fn (array $attributes) => [
            'date_debut_travaux' => $this->faker->dateTimeBetween('-6 months', 'now'),
            'date_fin_travaux' => $this->faker->dateTimeBetween('now', '+6 months'),
            'status' => false, // Temporairement fermé
        ]);
    }

    /**
     * Département partenaire prescripteur
     */
    public function partenairePrescripteur(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'PARTENAIRE_PRESCRIPTEUR',
            'name' => $this->faker->randomElement([
                'Clinique Privée',
                'Cabinet Médical',
                'Centre de Santé',
                'Polyclinique',
                'Dispensaire'
            ]) . ' ' . $this->faker->lastName(),
            'pourcentage_partenaire_pres' => $this->faker->numberBetween(10, 30),
        ]);
    }
}