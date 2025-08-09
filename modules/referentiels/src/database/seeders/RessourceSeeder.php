<?php

namespace Asnec\Referentiels\database\seeders;

use Asnec\Referentiels\App\Models\CategorieRessource;
use Asnec\Referentiels\App\Models\Ressource;
use Illuminate\Database\Seeder;

class RessourceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run()
    {
        // 1. Ressources Humaines
        $cat1 = CategorieRessource::where('slug', 'ressources-humaines')->first();
        $ressourcesHumaines = [
            [
                'name' => 'Médecins spécialistes',
                'slug' => 'medecins-specialistes',
                'description' => 'Cardiologues, chirurgiens, pédiatres, etc.',
                'categorie_ressource_id' => $cat1->id
            ],
            [
                'name' => 'Infirmiers',
                'slug' => 'infirmiers',
                'description' => 'Personnel soignant diplômé d\'État',
                'categorie_ressource_id' => $cat1->id
            ],
            [
                'name' => 'Techniciens de laboratoire',
                'slug' => 'techniciens-laboratoire',
                'description' => 'Personnel chargé des analyses médicales',
                'categorie_ressource_id' => $cat1->id
            ],
        ];

        // 2. Ressources Matérielles
        $cat2 = CategorieRessource::where('slug', 'ressources-materielles')->first();
        $ressourcesMaterielles = [
            [
                'name' => 'Scanner médical',
                'slug' => 'scanner-medical',
                'description' => 'Appareil d\'imagerie CT Scan',
                'categorie_ressource_id' => $cat2->id
            ],
            [
                'name' => 'Lits médicalisés',
                'slug' => 'lits-medicalises',
                'description' => 'Lits équipés pour soins intensifs',
                'categorie_ressource_id' => $cat2->id
            ],
            [
                'name' => 'Vaccins',
                'slug' => 'vaccins',
                'description' => 'Stock de vaccins réfrigérés',
                'categorie_ressource_id' => $cat2->id
            ],
        ];

        // 3. Ressources Financières
        $cat3 = CategorieRessource::where('slug', 'ressources-financieres')->first();
        $ressourcesFinancieres = [
            [
                'name' => 'Budget médicaments',
                'slug' => 'budget-medicaments',
                'description' => 'Enveloppe annuelle pour les achats pharmaceutiques',
                'categorie_ressource_id' => $cat3->id
            ],
            [
                'name' => 'Subvention État',
                'slug' => 'subvention-etat',
                'description' => 'Financement public pour fonctionnement',
                'categorie_ressource_id' => $cat3->id
            ],
        ];

        // 4. Ressources Technologiques
        $cat4 = CategorieRessource::where('slug', 'ressources-technologiques')->first();
        $ressourcesTechnologiques = [
            [
                'name' => 'Logiciel de gestion hospitalière',
                'slug' => 'logiciel-gestion-hospitaliere',
                'description' => 'Système intégré de gestion des patients (PMS)',
                'categorie_ressource_id' => $cat4->id
            ],
            [
                'name' => 'Système d\'archivage d\'images (PACS)',
                'slug' => 'systeme-archivage-images',
                'description' => 'Stockage numérique des radiographies/IRM',
                'categorie_ressource_id' => $cat4->id
            ],
        ];

        // Fusion de toutes les ressources
        $allRessources = array_merge(
            $ressourcesHumaines,
            $ressourcesMaterielles,
            $ressourcesFinancieres,
            $ressourcesTechnologiques
        );

        foreach ($allRessources as $ressource) {
            Ressource::updateOrCreate(
                ['slug' => $ressource['slug']],
                $ressource
            );
        }
    }
}
