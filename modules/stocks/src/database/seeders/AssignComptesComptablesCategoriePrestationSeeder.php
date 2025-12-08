<?php

namespace Asnec\Stocks\database\seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AssignComptesComptablesCategoriePrestationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('📊 Assignment des comptes comptables à toutes les catégories de prestations...');
        
        // Récupérer les comptes du plan comptable
        $compteVenteService = DB::table('plan_comptable')->where('code', '704')->where('niveau', '>=', 1)->first(); // Prestations de services
        $compteVenteMarchandise = DB::table('plan_comptable')->where('code', '707')->where('niveau', '>=', 1)->first(); // Ventes de marchandises
        $compteVenteProduit = DB::table('plan_comptable')->where('code', '701')->where('niveau', '>=', 1)->first(); // Ventes de produits finis
        
        $compteAchatMarchandise = DB::table('plan_comptable')->where('code', '607')->where('niveau', '>=', 1)->first(); // Achats de marchandises
        $compteAchatAutres = DB::table('plan_comptable')->where('code', '608')->where('niveau', '>=', 1)->first(); // Achats non stockés - Autres
        $compteAchatMatiere = DB::table('plan_comptable')->where('code', '601')->where('niveau', '>=', 1)->first(); // Achats stockés - Matières premières
        
        $compteStockMarchandise = DB::table('plan_comptable')->where('code', '37')->where('niveau', '>=', 1)->first(); // Stocks de marchandises
        $compteStockProduit = DB::table('plan_comptable')->where('code', '35')->where('niveau', '>=', 1)->first(); // Stocks de produits
        $compteStockMatiere = DB::table('plan_comptable')->where('code', '31')->where('niveau', '>=', 1)->first(); // Matières premières et fournitures
        
        $compteVariationStock = DB::table('plan_comptable')->where('code', '603')->where('niveau', '>=', 1)->first(); // Variations des stocks
        $compteEnCours = DB::table('plan_comptable')->where('code', '33')->where('niveau', '>=', 1)->first(); // En-cours de production de biens
        
        // Si les comptes de niveau 2 n'existent pas, utiliser les comptes de niveau 1
        if (!$compteVenteService) {
            $compteVenteService = DB::table('plan_comptable')->where('code', '70')->where('niveau', 1)->first();
        }
        if (!$compteVenteMarchandise) {
            $compteVenteMarchandise = DB::table('plan_comptable')->where('code', '70')->where('niveau', 1)->first();
        }
        if (!$compteAchatMarchandise) {
            $compteAchatMarchandise = DB::table('plan_comptable')->where('code', '60')->where('niveau', 1)->first();
        }
        if (!$compteAchatAutres) {
            $compteAchatAutres = DB::table('plan_comptable')->where('code', '60')->where('niveau', 1)->first();
        }
        if (!$compteStockMarchandise) {
            $compteStockMarchandise = DB::table('plan_comptable')->where('code', '37')->where('niveau', 1)->first();
        }
        if (!$compteStockProduit) {
            $compteStockProduit = DB::table('plan_comptable')->where('code', '35')->where('niveau', 1)->first();
        }
        if (!$compteVariationStock) {
            $compteVariationStock = DB::table('plan_comptable')->where('code', '603')->where('niveau', 1)->first();
        }
        
        // Comptes de base (HT) - utiliser les mêmes que les comptes d'achat/vente selon le type
        $compteBaseService = $compteVenteService;
        $compteBaseArticle = $compteAchatMarchandise;
        
        // Récupérer toutes les catégories de prestations qui n'ont pas encore de comptes assignés
        $categories = DB::table('categorie_prestations')
            ->whereNull('compte_plan_comptable_vente_id')
            ->orWhereNull('compte_plan_comptable_achat_id')
            ->get();
        
        $comptesAssignes = 0;
        foreach ($categories as $categorie) {
            $type = $categorie->type ?? 'SERVICE';
            
            // Déterminer le type si non défini (basé sur le nom)
            if (!$categorie->type) {
                $name = strtolower($categorie->name ?? '');
                if (strpos($name, 'produit') !== false || 
                    strpos($name, 'matériel') !== false || 
                    strpos($name, 'équipement') !== false ||
                    strpos($name, 'fourniture') !== false ||
                    strpos($name, 'article') !== false) {
                    $type = 'ARTICLE';
                } else {
                    $type = 'SERVICE';
                }
            }
            
            $updateData = [];
            
            // Compte de base (HT) - selon le type
            if ($type === 'ARTICLE') {
                if ($compteBaseArticle) {
                    $updateData['compte_base_id'] = $compteBaseArticle->id;
                }
                if ($compteVenteMarchandise) {
                    $updateData['compte_plan_comptable_vente_id'] = $compteVenteMarchandise->id;
                } elseif ($compteVenteProduit) {
                    $updateData['compte_plan_comptable_vente_id'] = $compteVenteProduit->id;
                }
                if ($compteAchatMarchandise) {
                    $updateData['compte_plan_comptable_achat_id'] = $compteAchatMarchandise->id;
                } elseif ($compteAchatAutres) {
                    $updateData['compte_plan_comptable_achat_id'] = $compteAchatAutres->id;
                }
                if ($compteStockMarchandise) {
                    $updateData['compte_stock_plan_comptable_id'] = $compteStockMarchandise->id;
                } elseif ($compteStockProduit) {
                    $updateData['compte_stock_plan_comptable_id'] = $compteStockProduit->id;
                }
                if ($compteVariationStock) {
                    $updateData['compte_variation_stock_plan_comptable_id'] = $compteVariationStock->id;
                } elseif ($compteEnCours) {
                    $updateData['compte_variation_stock_plan_comptable_id'] = $compteEnCours->id;
                }
            } else { // SERVICE
                if ($compteBaseService) {
                    $updateData['compte_base_id'] = $compteBaseService->id;
                }
                if ($compteVenteService) {
                    $updateData['compte_plan_comptable_vente_id'] = $compteVenteService->id;
                }
                if ($compteAchatAutres) {
                    $updateData['compte_plan_comptable_achat_id'] = $compteAchatAutres->id;
                } elseif ($compteAchatMatiere) {
                    $updateData['compte_plan_comptable_achat_id'] = $compteAchatMatiere->id;
                }
                // Les services n'ont généralement pas de stock
                $updateData['compte_stock_plan_comptable_id'] = null;
                $updateData['compte_variation_stock_plan_comptable_id'] = null;
            }
            
            // Mettre à jour la catégorie avec les comptes comptables
            if (!empty($updateData)) {
                DB::table('categorie_prestations')
                    ->where('id', $categorie->id)
                    ->update($updateData);
                $comptesAssignes++;
            }
        }
        
        $this->command->info('✅ Comptes comptables assignés à ' . $comptesAssignes . ' catégories de prestations');
    }
}

