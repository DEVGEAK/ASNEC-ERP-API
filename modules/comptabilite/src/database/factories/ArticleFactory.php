<?php

namespace Asnec\Comptabilite\database\factories;

use Asnec\Comptabilite\App\Models\Article;
use Asnec\Referentiels\App\Models\CategoriePrestation;
use Asnec\Referentiels\App\Models\Prestation;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ArticleFactory extends Factory
{
    protected $model = Article::class;

    public function definition(): array
    {
        return [
            'code_article' => 'ART' . microtime(true) * 10000 . $this->faker->randomNumber(2),
            'designation' => $this->generateDesignation(),
            'designation_commerciale' => $this->faker->optional(0.7)->sentence(2),
            'modele' => $this->faker->optional(0.6)->word(),
            'marque' => $this->faker->optional(0.8)->company(),
            'conditionnement' => $this->faker->numberBetween(1, 100),
            'description' => $this->faker->optional(0.8)->sentence(6),
            'categorie_prestation_id' => CategoriePrestation::where('type', 'ARTICLE')->inRandomOrder()->first()?->id ?? CategoriePrestation::inRandomOrder()->first()?->id,
            'prestation_id' => null, // Sera assigné lors de la création
            'destine_vente' => $this->faker->boolean(80),
            'perissable' => $this->faker->boolean(30),
            'acompte_autorise' => $this->faker->boolean(70),
            'stock_minimum' => $this->faker->numberBetween(5, 50),
            'unite_mesure' => $this->faker->randomElement(['PCS', 'KG', 'L', 'M', 'M2', 'M3', 'BOITE', 'FLACON', 'TUBE', 'SACHET']),
            'is_active' => $this->faker->boolean(85),
            'created_by' => User::inRandomOrder()->first()?->id,
            'updated_by' => null,
            'deleted_by' => null,
        ];
    }

    private function generateDesignation(): string
    {
        return $this->faker->randomElement([
            'Paracétamol 500mg',
            'Amoxicilline 250mg',
            'Ibuprofène 400mg',
            'Aspirine 500mg',
            'Doliprane 1000mg',
            'Seringue jetable 5ml',
            'Compresses stériles 10x10',
            'Masque chirurgical',
            'Gants latex stériles',
            'Thermomètre digital',
            'Désinfectant Bétadine',
            'Pansement adhésif',
            'Sparadrap médical',
            'Coton hydrophile',
            'Alcool médical 70°',
            'Bande de gaze',
            'Ciseaux médicaux',
            'Stéthoscope',
            'Tensiomètre',
            'Oxymètre de pouls'
        ]) . ' ' . round(microtime(true) * 10000) . $this->faker->randomNumber(2);
    }

    /**
     * Article actif
     */
    public function actif(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => true,
        ]);
    }

    /**
     * Article inactif
     */
    public function inactif(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    /**
     * Article destiné à la vente
     */
    public function destineVente(): static
    {
        return $this->state(fn (array $attributes) => [
            'destine_vente' => true,
        ]);
    }

    /**
     * Article usage interne
     */
    public function usageInterne(): static
    {
        return $this->state(fn (array $attributes) => [
            'destine_vente' => false,
        ]);
    }

    /**
     * Article périssable
     */
    public function perissable(): static
    {
        return $this->state(fn (array $attributes) => [
            'perissable' => true,
            'designation' => $this->faker->randomElement([
                'Vaccin BCG',
                'Sérum physiologique',
                'Solution glucose',
                'Perfusion saline',
                'Médicament injectable'
            ]) . ' ' . $this->faker->randomNumber(3),
        ]);
    }

    /**
     * Article non périssable
     */
    public function nonPerissable(): static
    {
        return $this->state(fn (array $attributes) => [
            'perissable' => false,
            'designation' => $this->faker->randomElement([
                'Seringue jetable',
                'Compresses stériles',
                'Masque chirurgical',
                'Gants latex',
                'Matériel médical'
            ]) . ' ' . $this->faker->randomNumber(3),
        ]);
    }

    /**
     * Médicament
     */
    public function medicament(): static
    {
        return $this->state(fn (array $attributes) => [
            'designation' => $this->faker->randomElement([
                'Paracétamol 500mg',
                'Amoxicilline 250mg',
                'Ibuprofène 400mg',
                'Aspirine 500mg',
                'Doliprane 1000mg'
            ]) . ' ' . $this->faker->randomNumber(3),
            'unite_mesure' => $this->faker->randomElement(['PCS', 'FLACON', 'SACHET', 'TUBE']),
            'perissable' => $this->faker->boolean(60),
        ]);
    }

    /**
     * Matériel médical
     */
    public function materielMedical(): static
    {
        return $this->state(fn (array $attributes) => [
            'designation' => $this->faker->randomElement([
                'Stéthoscope',
                'Tensiomètre',
                'Thermomètre digital',
                'Oxymètre de pouls',
                'Seringue jetable'
            ]) . ' ' . $this->faker->randomNumber(3),
            'unite_mesure' => 'PCS',
            'perissable' => false,
        ]);
    }

    /**
     * Consommable médical
     */
    public function consommable(): static
    {
        return $this->state(fn (array $attributes) => [
            'designation' => $this->faker->randomElement([
                'Compresses stériles',
                'Masque chirurgical',
                'Gants latex',
                'Pansement adhésif',
                'Sparadrap médical'
            ]) . ' ' . $this->faker->randomNumber(3),
            'unite_mesure' => $this->faker->randomElement(['BOITE', 'SACHET', 'TUBE']),
            'perissable' => false,
            'stock_minimum' => $this->faker->numberBetween(20, 100),
        ]);
    }

    /**
     * Article avec prestation liée
     */
    public function avecPrestation(Prestation $prestation): static
    {
        return $this->state(fn (array $attributes) => [
            'prestation_id' => $prestation->id,
            'categorie_prestation_id' => $prestation->categorie_prestation_id,
        ]);
    }

    /**
     * Article avec acompte autorisé
     */
    public function avecAcompte(): static
    {
        return $this->state(fn (array $attributes) => [
            'acompte_autorise' => true,
        ]);
    }

    /**
     * Article sans acompte
     */
    public function sansAcompte(): static
    {
        return $this->state(fn (array $attributes) => [
            'acompte_autorise' => false,
        ]);
    }
}

