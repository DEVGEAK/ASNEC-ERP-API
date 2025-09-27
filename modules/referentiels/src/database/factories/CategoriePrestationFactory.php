<?php

namespace Asnec\Referentiels\database\factories;

use Asnec\Referentiels\App\Models\CategoriePrestation;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CategoriePrestationFactory extends Factory
{
    protected $model = CategoriePrestation::class;

    public function definition(): array
    {
        return [
            'code_categorie_prestation' => 'CAT' . round(microtime(true) * 10000) . $this->faker->randomNumber(2),
            'name' => $this->faker->words(2, true),
            'slug' => null, // Auto-généré par le modèle
            'created_by' => User::inRandomOrder()->first()?->id,
            'updated_by' => null,
        ];
    }

    /**
     * Catégorie pour les consultations médicales
     */
    public function consultations(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => $this->faker->randomElement([
                'Consultations généralistes',
                'Consultations spécialisées',
                'Consultations pédiatriques',
                'Consultations gynécologiques'
            ]),
        ]);
    }

    /**
     * Catégorie pour les examens médicaux
     */
    public function examens(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => $this->faker->randomElement([
                'Examens biologiques',
                'Imagerie médicale',
                'Examens cardiologiques',
                'Examens neurologiques'
            ]),
        ]);
    }

    /**
     * Catégorie pour les soins infirmiers
     */
    public function soins(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => $this->faker->randomElement([
                'Soins infirmiers',
                'Pansements et soins',
                'Injections et prélèvements',
                'Soins post-opératoires'
            ]),
        ]);
    }

    /**
     * Catégorie pour les médicaments
     */
    public function medicaments(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => $this->faker->randomElement([
                'Médicaments génériques',
                'Médicaments spécialisés',
                'Vaccins et sérums',
                'Matériel médical'
            ]),
        ]);
    }

    /**
     * Catégorie pour la chirurgie
     */
    public function chirurgie(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => $this->faker->randomElement([
                'Chirurgie générale',
                'Chirurgie spécialisée',
                'Actes chirurgicaux mineurs',
                'Blocs opératoires'
            ]),
        ]);
    }

    /**
     * Catégorie pour l'hospitalisation
     */
    public function hospitalisation(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => $this->faker->randomElement([
                'Hospitalisation complète',
                'Hospitalisation de jour',
                'Soins intensifs',
                'Maternité'
            ]),
        ]);
    }

    /**
     * Catégorie pour la rééducation
     */
    public function reeducation(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => $this->faker->randomElement([
                'Kinésithérapie',
                'Rééducation fonctionnelle',
                'Orthophonie',
                'Ergothérapie'
            ]),
        ]);
    }

    /**
     * Catégorie pour la prévention
     */
    public function prevention(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => $this->faker->randomElement([
                'Médecine préventive',
                'Dépistage et bilans',
                'Vaccinations',
                'Éducation sanitaire'
            ]),
        ]);
    }
}