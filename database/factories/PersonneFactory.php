<?php

namespace Database\Factories;

use App\Models\Personne;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Personne>
 */
class PersonneFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Personne::class;
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $sexe = $this->faker->randomElement(['M', 'F']);
        $nom = $sexe === 'M' ? $this->faker->lastName() : $this->faker->lastName();
        $prenom = $sexe === 'M' ? $this->faker->firstNameMale() : $this->faker->firstNameFemale();

        return [
            'nom' => strtoupper($nom),
            'prenom' => ucfirst(strtolower($prenom)),
            'sexe' => $sexe,
            'date_naissance' => $this->faker->dateTimeBetween('-80 years', '-18 years'),
            'lieu_naissance' => $this->faker->city(),
            'etat_civil' => $this->faker->randomElement($this->getEtatCivilValues()),
            'groupe_sanguin' => $this->faker->randomElement(['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']),
            'statut_vie' => 'en vie',
            'nom_pere' => strtoupper($this->faker->lastName()),
            'prenom_pere' => ucfirst(strtolower($this->faker->firstNameMale())),
            'nom_mere' => strtoupper($this->faker->lastName()),
            'prenom_mere' => ucfirst(strtolower($this->faker->firstNameFemale())),
            'type_piece_identite' => $this->faker->randomElement(['CNI', 'Passeport', 'Permis de conduire', 'Autre']),
            'numero_piece_identite' => time() . $this->faker->randomNumber(6, true),
            'nationnalite' => $this->faker->country(),
            'date_delivrance_piece_identite' => $this->faker->dateTimeBetween('-10 years', '-1 year'),
            'date_expiration_piece_identite' => $this->faker->dateTimeBetween('+1 year', '+10 years'),
        ];
    }

    /**
     * Indique que la personne est décédée
     */
    public function decede(): static
    {
        return $this->state(fn (array $attributes) => [
            'statut_vie' => 'décédé',
            'date_deces' => $this->faker->dateTimeBetween('-5 years', 'now'),
        ]);
    }

    /**
     * Indique que la personne est mineure
     */
    public function mineur(): static
    {
        return $this->state(fn (array $attributes) => [
            'date_naissance' => $this->faker->dateTimeBetween('-17 years', '-1 year'),
        ]);
    }

    /**
     * Indique que la personne est majeure
     */
    public function majeur(): static
    {
        return $this->state(fn (array $attributes) => [
            'date_naissance' => $this->faker->dateTimeBetween('-80 years', '-18 years'),
        ]);
    }

    /**
     * Récupère les valeurs enum autorisées pour etat_civil depuis la base de données
     */
    private function getEtatCivilValues(): array
    {
        try {
            $result = \Illuminate\Support\Facades\DB::select('SHOW COLUMNS FROM personnes WHERE Field = "etat_civil"');

            if (!empty($result)) {
                // Extraire les valeurs de l'enum : enum('val1','val2','val3')
                $enumString = $result[0]->Type;
                preg_match('/enum\((.*)\)/', $enumString, $matches);

                if (isset($matches[1])) {
                    // Convertir 'val1','val2','val3' en ['val1', 'val2', 'val3']
                    $values = str_getcsv($matches[1], ',', "'");
                    return $values;
                }
            }
        } catch (\Exception $e) {
            // En cas d'erreur, fallback sur les valeurs par défaut
        }

        // Fallback par défaut si la récupération échoue
        return ['Célibataire', 'Concubinage', 'Marié', 'Veuf(ve)'];
    }
} 