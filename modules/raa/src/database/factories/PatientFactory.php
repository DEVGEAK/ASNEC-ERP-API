<?php

namespace Modules\Raa\Database\factories;

use App\Models\Personne;
use Asnec\Raa\App\Models\Patient;
use Asnec\Raa\Nip\Service\Nip;
use Asnec\Referentiels\App\Models\Profession;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\Asnec\Raa\App\Models\Patient>
 */
class PatientFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Patient::class;
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'personne_id' => Personne::factory(),
            'nip' => Nip::generate('BZV'),
            'religion' => $this->faker->randomElement([
                'Christianisme', 'Islam', 'Religions traditionnelles africaines',
                'Hindouisme', 'Bouddhisme', 'Judaïsme', 'Athéisme', 'Autre'
            ]),
            'niveau_etudes' => $this->faker->randomElement([
                'Primaire', 'Secondaire', 'Universitaire', 'Néant'
            ]),
            'adresse' => $this->faker->address(),
            'telephone' => $this->faker->numerify('0##########'),
            'telephone2' => $this->faker->optional(0.3)->numerify('0##########'),
            'email' => $this->faker->optional(0.7)->safeEmail(),
            'urgence' => false,
            'urgence_circonstance' => null,
            'urgence_date_arrivee' => null,
            'profession_id' => Profession::inRandomOrder()->first()?->id,
            'created_by' => \Asnec\Users\App\Models\User::inRandomOrder()->first()?->id,
            'updated_by' => null,
        ];
    }

    /**
     * Indique que le patient est en urgence
     */
    public function urgence(): static
    {
        return $this->state(fn (array $attributes) => [
            'urgence' => true,
            'urgence_circonstance' => $this->faker->randomElement([
                'Accident de la route',
                'Crise cardiaque',
                'Accident domestique',
                'Complications médicales',
                'Traumatisme',
                'Autre urgence'
            ]),
            'urgence_date_arrivee' => $this->faker->dateTimeBetween('-24 hours', 'now'),
        ]);
    }

    /**
     * Indique que le patient a un niveau d'études universitaire
     */
    public function universitaire(): static
    {
        return $this->state(fn (array $attributes) => [
            'niveau_etudes' => 'Universitaire',
        ]);
    }

    /**
     * Indique que le patient a un niveau d'études primaire
     */
    public function primaire(): static
    {
        return $this->state(fn (array $attributes) => [
            'niveau_etudes' => 'Primaire',
        ]);
    }

    /**
     * Indique que le patient a un niveau d'études secondaire
     */
    public function secondaire(): static
    {
        return $this->state(fn (array $attributes) => [
            'niveau_etudes' => 'Secondaire',
        ]);
    }

    /**
     * Indique que le patient n'a pas d'études
     */
    public function sansEtudes(): static
    {
        return $this->state(fn (array $attributes) => [
            'niveau_etudes' => 'Néant',
        ]);
    }

    /**
     * Indique que le patient est chrétien
     */
    public function chretien(): static
    {
        return $this->state(fn (array $attributes) => [
            'religion' => 'Christianisme',
        ]);
    }

    /**
     * Indique que le patient est musulman
     */
    public function musulman(): static
    {
        return $this->state(fn (array $attributes) => [
            'religion' => 'Islam',
        ]);
    }

    /**
     * Indique que le patient a une adresse complète
     */
    public function avecAdresseComplete(): static
    {
        return $this->state(fn (array $attributes) => [
            'adresse' => $this->faker->streetAddress() . ', ' . $this->faker->city() . ', ' . $this->faker->postcode(),
        ]);
    }

    /**
     * Indique que le patient a un email
     */
    public function avecEmail(): static
    {
        return $this->state(fn (array $attributes) => [
            'email' => $this->faker->safeEmail(),
        ]);
    }

    /**
     * Indique que le patient a un deuxième téléphone
     */
    public function avecTelephone2(): static
    {
        return $this->state(fn (array $attributes) => [
            'telephone2' => $this->faker->numerify('0##########'),
        ]);
    }

    /**
     * Indique que le patient est assuré
     */
    public function assure(): static
    {
        return $this->state(fn (array $attributes) => [
            // Le patient sera marqué comme assuré via le TypePatient
        ]);
    }

    /**
     * Indique que le patient est abonné
     */
    public function abonne(): static
    {
        return $this->state(fn (array $attributes) => [
            // Le patient sera marqué comme abonné via le TypePatient
        ]);
    }

    /**
     * Indique que le patient est indigent
     */
    public function indigent(): static
    {
        return $this->state(fn (array $attributes) => [
            // Le patient sera marqué comme indigent via le TypePatient
        ]);
    }

    /**
     * Indique que le patient est standard (payant)
     */
    public function standard(): static
    {
        return $this->state(fn (array $attributes) => [
            // Le patient sera marqué comme standard via le TypePatient
        ]);
    }
} 