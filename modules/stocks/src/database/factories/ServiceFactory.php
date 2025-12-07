<?php

namespace Asnec\Stocks\database\factories;

use Asnec\Stocks\App\Models\Service;
use Asnec\Referentiels\App\Models\CategoryBienService;
use Asnec\Stocks\App\Models\Prestation;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ServiceFactory extends Factory
{
    protected $model = Service::class;

    public function definition(): array
    {
        return [
            'code_service' => 'SRV' . microtime(true) * 10000 . $this->faker->randomNumber(2),
            'designation' => $this->generateDesignation(),
            'description' => $this->faker->optional(0.8)->sentence(6),
            'categorie_prestation_id' => CategoryBienService::where('type', 'SERVICE')->inRandomOrder()->first()?->id,
            'destine_vente' => $this->faker->boolean(85),
            'acompte_autorise' => $this->faker->boolean(70),
            'is_active' => $this->faker->boolean(90),
            'is_free' => $this->faker->boolean(15),
            'created_by' => User::inRandomOrder()->first()?->id,
            'updated_by' => null,
            'deleted_by' => null,
            'prestation_id' => null, // Sera assigné lors de la création
        ];
    }

    private function generateDesignation(): string
    {
        return $this->faker->randomElement([
            'Consultation généraliste',
            'Consultation pédiatrique',
            'Consultation cardiologique',
            'Consultation gynécologique',
            'Consultation dermatologique',
            'Examen sanguin complet',
            'Radiographie thorax',
            'Échographie abdominale',
            'Scanner cérébral',
            'IRM lombaire',
            'Pansement plaie simple',
            'Injection intramusculaire',
            'Perfusion intraveineuse',
            'Suture simple',
            'Prise de tension artérielle',
            'Électrocardiogramme',
            'Spirométrie',
            'Test auditif',
            'Bilan ophtalmologique',
            'Vaccination'
        ]) . ' ' . round(microtime(true) * 10000) . $this->faker->randomNumber(2);
    }

    /**
     * Service actif
     */
    public function actif(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => true,
        ]);
    }

    /**
     * Service inactif
     */
    public function inactif(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    /**
     * Service destiné à la vente
     */
    public function destineVente(): static
    {
        return $this->state(fn (array $attributes) => [
            'destine_vente' => true,
            'is_free' => false,
        ]);
    }

    /**
     * Service gratuit
     */
    public function gratuit(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_free' => true,
            'destine_vente' => false,
            'acompte_autorise' => false,
        ]);
    }

    /**
     * Service payant
     */
    public function payant(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_free' => false,
            'destine_vente' => true,
        ]);
    }

    /**
     * Consultation médicale
     */
    public function consultation(): static
    {
        return $this->state(fn (array $attributes) => [
            'designation' => $this->faker->randomElement([
                'Consultation généraliste',
                'Consultation pédiatrique',
                'Consultation cardiologique',
                'Consultation gynécologique',
                'Consultation dermatologique',
                'Consultation neurologique',
                'Consultation psychiatrique',
                'Consultation orthopédique'
            ]) . ' ' . round(microtime(true) * 10000) . $this->faker->randomNumber(2),
            'destine_vente' => true,
            'is_free' => false,
            'acompte_autorise' => true,
        ]);
    }

    /**
     * Examen médical
     */
    public function examen(): static
    {
        return $this->state(fn (array $attributes) => [
            'designation' => $this->faker->randomElement([
                'Examen sanguin complet',
                'Radiographie thorax',
                'Échographie abdominale',
                'Scanner cérébral',
                'IRM lombaire',
                'Électrocardiogramme',
                'Mammographie',
                'Coloscopie',
                'Endoscopie',
                'Biopsie'
            ]) . ' ' . round(microtime(true) * 10000) . $this->faker->randomNumber(2),
            'destine_vente' => true,
            'is_free' => false,
            'acompte_autorise' => true,
        ]);
    }

    /**
     * Soin infirmier
     */
    public function soin(): static
    {
        return $this->state(fn (array $attributes) => [
            'designation' => $this->faker->randomElement([
                'Pansement plaie simple',
                'Injection intramusculaire',
                'Perfusion intraveineuse',
                'Suture simple',
                'Prise de tension artérielle',
                'Prélèvement sanguin',
                'Pose de cathéter',
                'Soins post-opératoires',
                'Rééducation fonctionnelle',
                'Massage thérapeutique'
            ]) . ' ' . round(microtime(true) * 10000) . $this->faker->randomNumber(2),
            'destine_vente' => true,
            'is_free' => $this->faker->boolean(20), // 20% des soins peuvent être gratuits
        ]);
    }

    /**
     * Acte chirurgical
     */
    public function chirurgie(): static
    {
        return $this->state(fn (array $attributes) => [
            'designation' => $this->faker->randomElement([
                'Appendicectomie',
                'Cholécystectomie',
                'Hernie inguinale',
                'Cataracte',
                'Arthroscopie genou',
                'Césarienne',
                'Amygdalectomie',
                'Extraction dentaire',
                'Suture plaie profonde',
                'Biopsie chirurgicale'
            ]) . ' ' . round(microtime(true) * 10000) . $this->faker->randomNumber(2),
            'destine_vente' => true,
            'is_free' => false,
            'acompte_autorise' => true,
        ]);
    }

    /**
     * Service d'urgence
     */
    public function urgence(): static
    {
        return $this->state(fn (array $attributes) => [
            'designation' => $this->faker->randomElement([
                'Consultation urgence',
                'Réanimation cardio-pulmonaire',
                'Suture plaie urgente',
                'Réduction fracture',
                'Prise en charge trauma',
                'Stabilisation patient',
                'Perfusion urgente',
                'Oxygénothérapie',
                'Défibrillation',
                'Intubation'
            ]) . ' ' . round(microtime(true) * 10000) . $this->faker->randomNumber(2),
            'destine_vente' => true,
            'is_free' => false,
            'acompte_autorise' => false, // Urgences souvent sans acompte
        ]);
    }

    /**
     * Service avec prestation liée
     */
    public function avecPrestation(Prestation $prestation): static
    {
        return $this->state(fn (array $attributes) => [
            'prestation_id' => $prestation->id,
            'categorie_prestation_id' => $prestation->categorie_prestation_id ?? $prestation->categories_bien_service_id,
        ]);
    }

    /**
     * Service avec acompte autorisé
     */
    public function avecAcompte(): static
    {
        return $this->state(fn (array $attributes) => [
            'acompte_autorise' => true,
            'is_free' => false,
        ]);
    }

    /**
     * Service sans acompte
     */
    public function sansAcompte(): static
    {
        return $this->state(fn (array $attributes) => [
            'acompte_autorise' => false,
        ]);
    }

    /**
     * Service hospitalier
     */
    public function hospitalier(): static
    {
        return $this->state(fn (array $attributes) => [
            'designation' => $this->faker->randomElement([
                'Hospitalisation standard',
                'Hospitalisation privée',
                'Soins intensifs',
                'Surveillance continue',
                'Hébergement patient',
                'Restauration hospitalière',
                'Service de nuit',
                'Garde médicale'
            ]) . ' ' . round(microtime(true) * 10000) . $this->faker->randomNumber(2),
            'destine_vente' => true,
            'acompte_autorise' => true,
        ]);
    }
}

