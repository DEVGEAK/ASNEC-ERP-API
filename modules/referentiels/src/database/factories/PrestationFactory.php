<?php

namespace Asnec\Referentiels\database\factories;

use Asnec\Referentiels\App\Models\Prestation;
use Asnec\Referentiels\App\Models\CategoryBienService;
use Illuminate\Database\Eloquent\Factories\Factory;

class PrestationFactory extends Factory
{
    protected $model = Prestation::class;

    public function definition(): array
    {
        $type = $this->faker->randomElement(['ARTICLE', 'SERVICE']);

        return [
            'name' => $this->generateName($type),
            'designation_commerciale' => $this->faker->optional(0.7)->sentence(2),
            'description' => $this->faker->optional(0.8)->sentence(6),
            'slug' => $this->faker->optional(0.6)->slug(),
            'prix' => $this->generatePrice($type),
            'type' => $type,
            'tag' => $this->generateTag($type),
            'module' => $this->faker->randomElement(['HEALTH', 'ENTREPRISE']),
            'categories_bien_service_id' => CategoryBienService::inRandomOrder()->first()?->id,
            'is_active' => $this->faker->boolean(80),
            'destine_vente' => $this->faker->boolean(60),
            'acompte_autorise' => $this->faker->boolean(70),
            'created_by' => null,
            'updated_by' => null,
        ];
    }

    private function generateName(string $type): string
    {
        if ($type === 'ARTICLE') {
            return $this->faker->randomElement([
                'Paracétamol 500mg',
                'Amoxicilline 250mg',
                'Seringue 5ml',
                'Compresses stériles',
                'Désinfectant médical',
                'Masque chirurgical',
                'Gants latex',
                'Bandage élastique',
                'Thermomètre digital',
                'Sparadrap médical'
            ]);
        } else {
            return $this->faker->randomElement([
                'Consultation généraliste',
                'Examen sanguin complet',
                'Radiographie thorax',
                'Échographie abdominale',
                'Injection intramusculaire',
                'Pansement plaie',
                'Suivi médical',
                'Vaccination',
                'Contrôle tension',
                'Bilan cardiologique'
            ]);
        }
    }

    private function generatePrice(string $type): int
    {
        if ($type === 'ARTICLE') {
            // Articles : prix plus bas
            return $this->faker->numberBetween(500, 15000);
        } else {
            // Services : prix plus élevés
            return $this->faker->numberBetween(2000, 75000);
        }
    }

    private function generateTag(string $type): string
    {
        if ($type === 'ARTICLE') {
            return $this->faker->randomElement(['MEDICAMENT', 'MATERIEL']);
        } else {
            return $this->faker->randomElement(['EXAMEN', 'SOIN', 'CONSULTATION']);
        }
    }

    /**
     * Indique que la prestation est un article
     */
    public function article(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'ARTICLE',
            'tag' => 'MEDICAMENT',
            'name' => $this->generateName('ARTICLE'),
            'prix' => $this->generatePrice('ARTICLE'),
        ]);
    }

    /**
     * Indique que la prestation est un service
     */
    public function service(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'SERVICE',
            'tag' => 'EXAMEN',
            'name' => $this->generateName('SERVICE'),
            'prix' => $this->generatePrice('SERVICE'),
        ]);
    }

    /**
     * Indique que la prestation est active
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => true,
        ]);
    }

    /**
     * Indique que la prestation est inactive
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    /**
     * Indique que la prestation est destinée à la vente
     */
    public function destineVente(): static
    {
        return $this->state(fn (array $attributes) => [
            'destine_vente' => true,
        ]);
    }

    /**
     * Indique que la prestation n'est pas destinée à la vente
     */
    public function nonDestineVente(): static
    {
        return $this->state(fn (array $attributes) => [
            'destine_vente' => false,
        ]);
    }

    /**
     * Prestation de consultation médicale
     */
    public function consultation(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'SERVICE',
            'tag' => 'CONSULTATION',
            'name' => $this->faker->randomElement([
                'Consultation généraliste',
                'Consultation pédiatrique',
                'Consultation cardiologique',
                'Consultation gynécologique',
                'Consultation dermatologique'
            ]),
            'prix' => $this->faker->numberBetween(5000, 25000),
        ]);
    }

    /**
     * Prestation d'examen médical
     */
    public function examen(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'SERVICE',
            'tag' => 'EXAMEN',
            'name' => $this->faker->randomElement([
                'Examen sanguin complet',
                'Radiographie thorax',
                'Échographie abdominale',
                'Scanner cérébral',
                'IRM lombaire'
            ]),
            'prix' => $this->faker->numberBetween(10000, 50000),
        ]);
    }

    /**
     * Prestation de soin médical
     */
    public function soin(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'SERVICE',
            'tag' => 'SOIN',
            'name' => $this->faker->randomElement([
                'Pansement plaie',
                'Injection intramusculaire',
                'Perfusion intraveineuse',
                'Suture simple',
                'Prise de tension'
            ]),
            'prix' => $this->faker->numberBetween(2000, 15000),
        ]);
    }

    /**
     * Prestation médicament
     */
    public function medicament(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'ARTICLE',
            'tag' => 'MEDICAMENT',
            'name' => $this->faker->randomElement([
                'Paracétamol 500mg',
                'Amoxicilline 250mg',
                'Ibuprofène 400mg',
                'Aspirine 500mg',
                'Vitamine C 1000mg'
            ]),
            'prix' => $this->faker->numberBetween(500, 8000),
        ]);
    }

    /**
     * Prestation matériel médical
     */
    public function materiel(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'ARTICLE',
            'tag' => 'MATERIEL',
            'name' => $this->faker->randomElement([
                'Seringue 5ml',
                'Compresses stériles',
                'Masque chirurgical',
                'Gants latex',
                'Thermomètre digital'
            ]),
            'prix' => $this->faker->numberBetween(1000, 12000),
        ]);
    }

    /**
     * Prestation à prix élevé
     */
    public function premium(): static
    {
        return $this->state(fn (array $attributes) => [
            'prix' => $this->faker->numberBetween(50000, 150000),
            'acompte_autorise' => true,
            'destine_vente' => true,
        ]);
    }

    /**
     * Prestation à prix accessible
     */
    public function accessible(): static
    {
        return $this->state(fn (array $attributes) => [
            'prix' => $this->faker->numberBetween(500, 5000),
            'destine_vente' => true,
        ]);
    }

    /**
     * Prestation pour module HEALTH
     */
    public function health(): static
    {
        return $this->state(fn (array $attributes) => [
            'module' => 'HEALTH',
        ]);
    }

    /**
     * Prestation pour module ENTREPRISE
     */
    public function entreprise(): static
    {
        return $this->state(fn (array $attributes) => [
            'module' => 'ENTREPRISE',
        ]);
    }

    /**
     * Prestation avec acompte autorisé
     */
    public function avecAcompte(): static
    {
        return $this->state(fn (array $attributes) => [
            'acompte_autorise' => true,
        ]);
    }

    /**
     * Prestation sans acompte
     */
    public function sansAcompte(): static
    {
        return $this->state(fn (array $attributes) => [
            'acompte_autorise' => false,
        ]);
    }
}
