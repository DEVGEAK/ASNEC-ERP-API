<?php

namespace Asnec\Referentiels\database\factories;

use Asnec\Referentiels\App\Models\CategoryBienService;
use Asnec\Referentiels\App\Models\CategoriePrestation;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CategoryBienServiceFactory extends Factory
{
    protected $model = CategoryBienService::class;

    public function definition(): array
    {
        return [
            'code_categories_bien_service' => 'CBS' . microtime(true) * 10000 . $this->faker->randomNumber(2),
            'parent_id' => null,
            'categorie_prestation_id' => CategoriePrestation::inRandomOrder()->first()?->id,
            'libelle' => $this->faker->unique()->words(3, true) . ' ' . $this->faker->randomNumber(3),
            'tag' => $this->faker->randomElement(['MEDICAL', 'PHARMACIE', 'TECHNIQUE', 'ADMINISTRATIF']),
            'type' => $this->faker->randomElement(['BIEN', 'SERVICE']),
            'description' => $this->faker->optional(0.7)->paragraph(),
            'actif' => $this->faker->boolean(85),
            'created_by' => User::inRandomOrder()->first()?->id,
            'updated_by' => null,
            'deleted_by' => null,
        ];
    }

    /**
     * Catégorie de type BIEN
     */
    public function bien(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'BIEN',
            'tag' => 'PHARMACIE',
            'libelle' => $this->faker->randomElement([
                'Médicaments génériques',
                'Matériel médical',
                'Dispositifs médicaux',
                'Consommables médicaux',
                'Équipements hospitaliers'
            ]) . ' ' . $this->faker->randomNumber(3),
        ]);
    }

    /**
     * Catégorie de type SERVICE
     */
    public function service(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'SERVICE',
            'tag' => 'MEDICAL',
            'libelle' => $this->faker->randomElement([
                'Consultations médicales',
                'Examens de laboratoire',
                'Imagerie médicale',
                'Soins infirmiers',
                'Actes chirurgicaux'
            ]) . ' ' . $this->faker->randomNumber(3),
        ]);
    }

    /**
     * Catégorie active
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'actif' => true,
        ]);
    }

    /**
     * Catégorie inactive
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'actif' => false,
        ]);
    }

    /**
     * Sous-catégorie d'une catégorie parent
     */
    public function enfantDe(CategoryBienService $parent): static
    {
        return $this->state(fn (array $attributes) => [
            'parent_id' => $parent->id,
            'categorie_prestation_id' => $parent->categorie_prestation_id,
            'type' => $parent->type,
        ]);
    }

    /**
     * Catégorie médicale
     */
    public function medical(): static
    {
        return $this->state(fn (array $attributes) => [
            'tag' => 'MEDICAL',
            'libelle' => $this->faker->randomElement([
                'Cardiologie',
                'Neurologie',
                'Pédiatrie',
                'Gynécologie',
                'Orthopédie',
                'Dermatologie'
            ]) . ' ' . $this->faker->randomNumber(3),
        ]);
    }

    /**
     * Catégorie pharmacie
     */
    public function pharmacie(): static
    {
        return $this->state(fn (array $attributes) => [
            'tag' => 'PHARMACIE',
            'type' => 'BIEN',
            'libelle' => $this->faker->randomElement([
                'Antibiotiques',
                'Antalgiques',
                'Anti-inflammatoires',
                'Vitamines et compléments',
                'Matériel de soins'
            ]) . ' ' . $this->faker->randomNumber(3),
        ]);
    }

    /**
     * Catégorie technique
     */
    public function technique(): static
    {
        return $this->state(fn (array $attributes) => [
            'tag' => 'TECHNIQUE',
            'libelle' => $this->faker->randomElement([
                'Maintenance équipements',
                'Services informatiques',
                'Nettoyage et hygiène',
                'Sécurité',
                'Transport médical'
            ]) . ' ' . $this->faker->randomNumber(3),
        ]);
    }

    /**
     * Catégorie administrative
     */
    public function administratif(): static
    {
        return $this->state(fn (array $attributes) => [
            'tag' => 'ADMINISTRATIF',
            'type' => 'SERVICE',
            'libelle' => $this->faker->randomElement([
                'Admission patients',
                'Gestion dossiers',
                'Facturation',
                'Assurance maladie',
                'Services sociaux'
            ]) . ' ' . $this->faker->randomNumber(3),
        ]);
    }

    /**
     * Catégorie pour une catégorie prestation spécifique
     */
    public function pourCategoriePrestation(CategoriePrestation $categoriePrestation): static
    {
        return $this->state(fn (array $attributes) => [
            'categorie_prestation_id' => $categoriePrestation->id,
        ]);
    }
}