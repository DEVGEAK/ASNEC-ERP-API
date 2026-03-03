<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Asnec\Crm\App\Models\CategorieOpportunite;
use Asnec\Comptabilite\Database\Seeders\DeviseSeeder;
use Asnec\Comptabilite\Database\Seeders\PlanComptableCompletSeeder;
use Asnec\Facades\ASNEC;

class DemoEntrepriseSeeder extends Seeder
{
    /** Nombre max de leads (null = défaut 5000) */
    public ?int $maxLeads = null;

    /** Nombre max d'opportunités (null = défaut 12000) */
    public ?int $maxOpportunites = null;

    /** Nombre max de factures / propositions commerciales (null = défaut 5600) */
    public ?int $maxFactures = null;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $maxLeads = $this->maxLeads ?? 5000;
        $maxOpportunites = $this->maxOpportunites ?? 12000;
        $maxFactures = $this->maxFactures ?? 5600;
        $this->command->info('🚀 Démarrage du seeding des données de démonstration...');

        // Nettoyage des données existantes (pour éviter les doublons)
        $this->command->info('🧹 Nettoyage des données de démonstration existantes...');
        try {
            DB::statement('SET FOREIGN_KEY_CHECKS=0');
            DB::table('prestation_tarification')->where('status', 'active')->delete();
            DB::table('tarifications')->where('comments', 'LIKE', 'Tarif de démonstration%')->delete();
            DB::table('version_tarifications')->where('version', 'LIKE', 'V1.0-%')->delete();
            DB::table('services')->where('code_service_sys', 'LIKE', 'SRV%')->delete();
            DB::table('articles')->where('code_article_sys', 'LIKE', 'ART%')->delete();
            // Nettoyer d'abord la table pivot avant de supprimer les taxes
            DB::table('taxe_categorie_prestation')->whereIn('taxe_id', function($query) {
                $query->select('id')
                    ->from('taxes')
                    ->where(function($q) {
                        $q->where('code_taxe', 'LIKE', 'TAX-%')
                          ->orWhere('code_taxe', 'IN', ['TVA-18', 'CA-5']);
                    });
            })->delete();
            DB::table('taxes')->where('code_taxe', 'LIKE', 'TAX-%')->delete();
            DB::table('taxes')->whereIn('code_taxe', ['TVA-18', 'CA-5', 'EXO-0', 'TTE-5'])->delete();
            DB::table('entreprises')->where('identifiant', 'LIKE', 'ENT%')->delete();
            DB::table('type_taxes')->whereIn('code', ['TVA', 'IS', 'IR', 'TP', 'TCA', 'TSS', 'TF', 'DD', 'AIB', 'CFCE'])->delete();
            // Nettoyer le plan comptable complet (créé par PlanComptableCompletSeeder)
            DB::table('plan_comptable')->whereNotNull('code_plan_comptable')->delete();
            DB::table('categorie_plan_comptable')->whereIn('code', ['FINANCEMENT', 'IMMOBILISATION', 'STOCK', 'TIERS', 'FINANCIER', 'CHARGE', 'PRODUIT', 'SPECIAL'])->delete();
            // Nettoyer aussi les anciennes catégories si elles existent
            DB::table('categorie_plan_comptable')->whereIn('name', ['Actif Immobilisé', 'Stocks', 'Tiers', 'Financier', 'Charges', 'Produits', 'Résultat', 'Analytique', 'Engagement', 'Spéciaux'])->delete();
            DB::table('statuts_juridiques')->whereIn('code', ['SARL', 'SA', 'SAS'])->delete();
            DB::table('secteur_activites_tiers')->whereIn('code_secteur_activite_tiers', ['SANTE', 'COMM', 'INDUS'])->delete();
            // Nettoyage des devises de démonstration (on garde celles qui existent déjà si elles sont utilisées)
            // On ne supprime pas les devises car elles peuvent être utilisées ailleurs
            DB::table('prestations')->where('code_prestation', 'LIKE', 'PREST%')->delete();
            // Nettoyage des catégories de prestations de démonstration
            DB::table('taxe_categorie_prestation')->whereIn('categorie_prestation_id', function($query) {
                $query->select('id')
                    ->from('categorie_prestations')
                    ->where('code_categorie_prestation_sys', 'LIKE', 'CATPREST%');
            })->delete();
            DB::table('categorie_prestations')->where('code_categorie_prestation_sys', 'LIKE', 'CATPREST%')->delete();
            DB::table('categorie_prestations')->whereIn('name', [
                'Produits informatiques', 'Services de maintenance', 'Fournitures de bureau',
                'Services de conseil', 'Matériel technique', 'Produits et services exonérés',
                'Équipements énergétiques', 'Solutions énergétiques complètes'
            ])->delete();

            // Nettoyage des données CRM
            DB::table('source_leads')->where('code_source_lead_sys', 'LIKE', 'SRC%')->delete();
            DB::table('type_activites_tiers')->where('code_type_activite_tiers_sys', 'LIKE', 'TACT%')->delete();
            DB::table('type_note_tiers')->where('code_type_note_tiers_sys', 'LIKE', 'TNOTE%')->delete();
            DB::table('type_relance_tiers')->where('code_type_relance_tiers_sys', 'LIKE', 'TREL%')->delete();
            DB::table('objet_relances')->whereIn('name', [
                'Suivi de devis', 'Facture impayée', 'Renouvellement contrat', 'Rendez-vous confirmé',
                'Information produit', 'Satisfaction client', 'Nouvelle offre', 'Mise à jour dossier',
                'Réactivation compte', 'Relance générale'
            ])->delete();
            DB::table('raison_perte')->whereIn('name', [
                'Prix trop élevé', 'Concurrent choisi', 'Budget insuffisant', 'Délai trop long',
                'Produit inadapté', 'Projet annulé', 'Mauvaise expérience passée', 'Manque de confiance',
                'Contact perdu', 'Autre raison'
            ])->delete();
            DB::table('raison_gagne')->whereIn('name', [
                'Meilleur prix', 'Qualité produit', 'Service client', 'Délai de livraison',
                'Recommandation', 'Expérience positive passée', 'Innovation', 'Proximité géographique',
                'Offre personnalisée', 'Relation de confiance'
            ])->delete();
            
            // Nettoyage des données CRM de démonstration
            $factureIds = DB::table('factures')->where('type', 'proforma')->where('titre', 'LIKE', 'Proposition commerciale%')->pluck('id')->toArray();
            if (!empty($factureIds)) {
                DB::table('facture_prestations')->whereIn('facture_id', $factureIds)->delete();
            }
            DB::table('factures')->where('type', 'proforma')->where('titre', 'LIKE', 'Proposition commerciale%')->delete();
            
            // Nettoyage des données liées aux leads de démonstration
            $leadIds = DB::table('leads')->where('code_lead_sys', 'LIKE', 'LED%')->where('email', 'LIKE', 'demo_lead_%@example.com')->pluck('id')->toArray();
            if (!empty($leadIds)) {
                DB::table('notes')->whereIn('lead_id', $leadIds)->delete();
                DB::table('lead_contacts')->whereIn('lead_id', $leadIds)->delete();
                DB::table('activite_crm')->whereIn('lead_id', $leadIds)->delete();
                DB::table('suivi_relances_tiers')->whereIn('lead_id', $leadIds)->delete();
            }
            
            DB::table('opportunites')->where('code_opportunite', 'LIKE', 'OPP-%')->where('nom_opportunite', 'LIKE', 'Opportunité -%')->delete();
            DB::table('categorie_opportunite')->whereIn('name', [
                'Nouveau client', 'Upsell', 'Renouvellement', 'Cross-sell',
                'Partenaire stratégique', 'Projet pilote', 'Extension de contrat',
                'Migration', 'Formation', 'Support technique'
            ])->delete();
            DB::table('tiers')->where('code_tiers', 'LIKE', 'CLI-DEMO-%')->delete();
            DB::table('leads')->where('code_lead_sys', 'LIKE', 'LED%')->where('email', 'LIKE', 'demo_lead_%@example.com')->delete();
            
            // Nettoyage des pays et villes de démonstration
            $paysDemoIds = DB::table('pays')->where('code_pays_sys', 'LIKE', 'PAYS-DEMO%')->pluck('id')->toArray();
            if (!empty($paysDemoIds)) {
                DB::table('villes')->whereIn('pays_id', $paysDemoIds)->delete();
            }
            DB::table('pays')->where('code_pays_sys', 'LIKE', 'PAYS-DEMO%')->delete();

            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        } catch (\Exception $e) {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
            $this->command->warn('⚠️  Avertissement lors du nettoyage : ' . $e->getMessage());
        }
        $this->command->info('✅ Nettoyage terminé');

        // Créer un utilisateur de démonstration si nécessaire (requis pour PlanComptableCompletSeeder et autres)
        $demoAccessUsers = $this->ensureDemoAccessUsers();
        $user = (object) ['id' => ($demoAccessUsers['System']['user_id'] ?? DB::table('users')->value('id'))];
        if (!$user) {
            $agent = DB::table('agents')->first();
            if (!$agent && Schema::hasTable('personnes')) {
                // Créer une personne + agent minimal pour permettre la création de l'utilisateur
                $personneId = DB::table('personnes')->insertGetId([
                    'nom' => 'Admin',
                    'prenom' => 'Démo',
                    'sexe' => 'M',
                    'date_naissance' => '1990-01-01',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $agentId = DB::table('agents')->insertGetId([
                    'personne_id' => $personneId,
                    'matricule' => 'AG-DEMO-001',
                    'email' => 'admin@demo.com',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $agent = (object) ['id' => $agentId];
                $this->command->info('✅ Agent de démonstration créé');
            }
            if ($agent) {
                $userId = DB::table('users')->insertGetId([
                    'username' => 'admin_demo',
                    'email' => 'admin@demo.com',
                    'password' => Hash::make('password'),
                    'agent_id' => $agent->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $this->command->info('✅ Utilisateur de démonstration créé');
            } else {
                $this->command->warn('⚠️  Aucun agent trouvé. Impossible de créer l\'utilisateur de démonstration.');
                $userId = null;
            }
        } else {
            $userId = $user->id;
        }

        // 1. Plan Comptable Complet OHADA (Classes 1 à 8)
        $this->command->info('📚 Création du plan comptable OHADA complet...');
        try {
            $planComptableSeeder = new PlanComptableCompletSeeder();
            $planComptableSeeder->setCommand($this->command);
            $planComptableSeeder->run();
            $this->command->info('✅ Plan comptable OHADA complet créé avec succès');
        } catch (\Exception $e) {
            $this->command->warn('⚠️  Erreur lors de la création du plan comptable complet : ' . $e->getMessage());
            $this->command->warn('   Continuons avec les autres données...');
        }
        
        // Récupérer le nombre de comptes créés pour le résumé
        $nombreComptes = DB::table('plan_comptable')->count();
        $nombreCategories = DB::table('categorie_plan_comptable')->whereIn('code', ['FINANCEMENT', 'IMMOBILISATION', 'STOCK', 'TIERS', 'FINANCIER', 'CHARGE', 'PRODUIT', 'SPECIAL'])->count();

        // 3. Types de Taxe
        $this->command->info('💰 Création des types de taxe...');
        $typesTaxes = [];
        $typesData = [
            ['code' => 'TVA', 'name' => 'Taxe sur la Valeur Ajoutée', 'description' => 'TVA standard sur les ventes'],
            ['code' => 'IS', 'name' => 'Impôt sur les Sociétés', 'description' => 'Impôt sur les bénéfices des sociétés'],
            ['code' => 'IR', 'name' => 'Impôt sur le Revenu', 'description' => 'Impôt sur les revenus des personnes physiques'],
            ['code' => 'TP', 'name' => 'Taxe Professionnelle', 'description' => 'Taxe sur l\'activité professionnelle'],
            ['code' => 'TCA', 'name' => 'Taxe sur le Chiffre d\'Affaires', 'description' => 'Taxe proportionnelle au CA'],
            ['code' => 'TSS', 'name' => 'Taxe sur les Salaires', 'description' => 'Taxe calculée sur les salaires'],
            ['code' => 'TF', 'name' => 'Taxe Foncière', 'description' => 'Taxe sur les propriétés foncières'],
            ['code' => 'DD', 'name' => 'Droits de Douane', 'description' => 'Taxes sur les importations'],
            ['code' => 'AIB', 'name' => 'Acompte Impôt sur Bénéfices', 'description' => 'Acompte sur l\'impôt des bénéfices'],
            ['code' => 'CFCE', 'name' => 'Contribution Foncière', 'description' => 'Contribution sur les propriétés'],
        ];

        foreach ($typesData as $type) {
            $typesTaxes[] = DB::table('type_taxes')->insertGetId([
                'code' => $type['code'],
                'name' => $type['name'],
                'description' => $type['description'],
                'actif' => true,
                'created_by' => $userId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $this->command->info('✅ ' . count($typesTaxes) . ' types de taxe créés');

        // 4. Créer les pays et villes
        $this->command->info('🌍 Création des pays et villes...');
        $paysCrees = [];
        $villesCrees = [];
        $indexPays = 0;
        
        // Pays Europe/Canada (10 pays, 10 villes chacun)
        $paysDataEurope = [
            ['name' => 'France', 'code' => 'FR'],
            ['name' => 'Belgique', 'code' => 'BE'],
            ['name' => 'Suisse', 'code' => 'CH'],
            ['name' => 'Canada', 'code' => 'CA'],
            ['name' => 'Luxembourg', 'code' => 'LU'],
            ['name' => 'Allemagne', 'code' => 'DE'],
            ['name' => 'Espagne', 'code' => 'ES'],
            ['name' => 'Italie', 'code' => 'IT'],
            ['name' => 'Portugal', 'code' => 'PT'],
            ['name' => 'Pays-Bas', 'code' => 'NL'],
        ];
        
        $villesParPaysEurope = [
            'FR' => ['Paris', 'Lyon', 'Marseille', 'Toulouse', 'Nice', 'Nantes', 'Strasbourg', 'Montpellier', 'Bordeaux', 'Lille'],
            'BE' => ['Bruxelles', 'Anvers', 'Gand', 'Charleroi', 'Liège', 'Bruges', 'Namur', 'Louvain', 'Mons', 'Ostende'],
            'CH' => ['Genève', 'Zurich', 'Bâle', 'Berne', 'Lausanne', 'Lucerne', 'Saint-Gall', 'Lugano', 'Bienne', 'Thoune'],
            'CA' => ['Toronto', 'Montréal', 'Vancouver', 'Calgary', 'Ottawa', 'Edmonton', 'Winnipeg', 'Québec', 'Hamilton', 'Kitchener'],
            'LU' => ['Luxembourg', 'Esch-sur-Alzette', 'Differdange', 'Dudelange', 'Pétange', 'Ettelbruck', 'Diekirch', 'Wiltz', 'Grevenmacher', 'Remich'],
            'DE' => ['Berlin', 'Munich', 'Hambourg', 'Cologne', 'Francfort', 'Stuttgart', 'Düsseldorf', 'Dortmund', 'Essen', 'Leipzig'],
            'ES' => ['Madrid', 'Barcelone', 'Valence', 'Séville', 'Saragosse', 'Malaga', 'Murcie', 'Palma', 'Las Palmas', 'Bilbao'],
            'IT' => ['Rome', 'Milan', 'Naples', 'Turin', 'Palerme', 'Gênes', 'Bologne', 'Florence', 'Bari', 'Catane'],
            'PT' => ['Lisbonne', 'Porto', 'Amadora', 'Braga', 'Setúbal', 'Coimbra', 'Queluz', 'Funchal', 'Cacém', 'Vila Nova de Gaia'],
            'NL' => ['Amsterdam', 'Rotterdam', 'La Haye', 'Utrecht', 'Eindhoven', 'Groningue', 'Tilburg', 'Almere', 'Breda', 'Nimègue'],
        ];
        
        // Pays d'Afrique (10 pays, 10 villes chacun)
        $paysDataAfrique = [
            ['name' => 'Sénégal', 'code' => 'SN'],
            ['name' => 'Côte d\'Ivoire', 'code' => 'CI'],
            ['name' => 'Cameroun', 'code' => 'CM'],
            ['name' => 'Maroc', 'code' => 'MA'],
            ['name' => 'Tunisie', 'code' => 'TN'],
            ['name' => 'Algérie', 'code' => 'DZ'],
            ['name' => 'Mali', 'code' => 'ML'],
            ['name' => 'Burkina Faso', 'code' => 'BF'],
            ['name' => 'Gabon', 'code' => 'GA'],
            ['name' => 'Congo', 'code' => 'CG'],
        ];
        
        $villesParPaysAfrique = [
            'SN' => ['Dakar', 'Thiès', 'Saint-Louis', 'Kaolack', 'Ziguinchor', 'Louga', 'Tambacounda', 'Kolda', 'Matam', 'Richard Toll'],
            'CI' => ['Abidjan', 'Bouaké', 'Daloa', 'Yamoussoukro', 'San-Pédro', 'Korhogo', 'Man', 'Gagnoa', 'Abengourou', 'Divo'],
            'CM' => ['Douala', 'Yaoundé', 'Garoua', 'Bafoussam', 'Bamenda', 'Maroua', 'Buea', 'Kribi', 'Limbe', 'Ebolowa'],
            'MA' => ['Casablanca', 'Rabat', 'Fès', 'Marrakech', 'Tanger', 'Agadir', 'Meknès', 'Oujda', 'Kenitra', 'Tétouan'],
            'TN' => ['Tunis', 'Sfax', 'Sousse', 'Kairouan', 'Bizerte', 'Gabès', 'Ariana', 'Gafsa', 'Monastir', 'Ben Arous'],
            'DZ' => ['Alger', 'Oran', 'Constantine', 'Annaba', 'Blida', 'Batna', 'Djelfa', 'Sétif', 'Sidi Bel Abbès', 'Tlemcen'],
            'ML' => ['Bamako', 'Sikasso', 'Mopti', 'Koutiala', 'Kayes', 'Ségou', 'Gao', 'Kidal', 'Tombouctou', 'Koulikoro'],
            'BF' => ['Ouagadougou', 'Bobo-Dioulasso', 'Koudougou', 'Ouahigouya', 'Banfora', 'Dédougou', 'Kaya', 'Tenkodogo', 'Fada N\'gourma', 'Dori'],
            'GA' => ['Libreville', 'Port-Gentil', 'Franceville', 'Oyem', 'Moanda', 'Mouila', 'Tchibanga', 'Koulamoutou', 'Lambaréné', 'Gamba'],
            'CG' => ['Brazzaville', 'Pointe-Noire', 'Dolisie', 'Nkayi', 'Ouesso', 'Owando', 'Loandjili', 'Madingou', 'Gamboma', 'Impfondo'],
        ];
        
        // Pays d'Amérique (10 pays, 20 villes/états chacun)
        $paysDataAmerique = [
            ['name' => 'États-Unis', 'code' => 'US'],
            ['name' => 'Brésil', 'code' => 'BR'],
            ['name' => 'Mexique', 'code' => 'MX'],
            ['name' => 'Argentine', 'code' => 'AR'],
            ['name' => 'Colombie', 'code' => 'CO'],
            ['name' => 'Chili', 'code' => 'CL'],
            ['name' => 'Pérou', 'code' => 'PE'],
            ['name' => 'Venezuela', 'code' => 'VE'],
            ['name' => 'Équateur', 'code' => 'EC'],
            ['name' => 'Guatemala', 'code' => 'GT'],
        ];
        
        $villesParPaysAmerique = [
            'US' => ['New York', 'Los Angeles', 'Chicago', 'Houston', 'Phoenix', 'Philadelphia', 'San Antonio', 'San Diego', 'Dallas', 'San Jose', 'Austin', 'Jacksonville', 'Fort Worth', 'Columbus', 'Charlotte', 'San Francisco', 'Indianapolis', 'Seattle', 'Denver', 'Washington'],
            'BR' => ['São Paulo', 'Rio de Janeiro', 'Brasília', 'Salvador', 'Fortaleza', 'Belo Horizonte', 'Manaus', 'Curitiba', 'Recife', 'Porto Alegre', 'Belém', 'Goiânia', 'Guarulhos', 'Campinas', 'São Luís', 'São Gonçalo', 'Maceió', 'Duque de Caxias', 'Natal', 'Teresina'],
            'MX' => ['Mexico', 'Guadalajara', 'Monterrey', 'Puebla', 'Tijuana', 'León', 'Juárez', 'Torreón', 'Querétaro', 'San Luis Potosí', 'Mérida', 'Mexicali', 'Aguascalientes', 'Tampico', 'Culiacán', 'Acapulco', 'Chihuahua', 'Morelia', 'Saltillo', 'Hermosillo'],
            'AR' => ['Buenos Aires', 'Córdoba', 'Rosario', 'Mendoza', 'Tucumán', 'La Plata', 'Mar del Plata', 'Salta', 'Santa Fe', 'San Juan', 'Resistencia', 'Santiago del Estero', 'Corrientes', 'Posadas', 'San Salvador de Jujuy', 'Bahía Blanca', 'Paraná', 'Neuquén', 'Formosa', 'La Rioja'],
            'CO' => ['Bogotá', 'Medellín', 'Cali', 'Barranquilla', 'Cartagena', 'Cúcuta', 'Soledad', 'Ibagué', 'Bucaramanga', 'Santa Marta', 'Pereira', 'Valledupar', 'Bello', 'Pasto', 'Manizales', 'Neiva', 'Armenia', 'Villavicencio', 'Sincelejo', 'Montería'],
            'CL' => ['Santiago', 'Valparaíso', 'Concepción', 'La Serena', 'Antofagasta', 'Temuco', 'Rancagua', 'Talca', 'Arica', 'Iquique', 'Puerto Montt', 'Los Ángeles', 'Chillán', 'Calama', 'Copiapó', 'Valdivia', 'Osorno', 'Curicó', 'Quillota', 'San Antonio'],
            'PE' => ['Lima', 'Arequipa', 'Trujillo', 'Chiclayo', 'Piura', 'Iquitos', 'Cusco', 'Huancayo', 'Chimbote', 'Pucallpa', 'Tacna', 'Ica', 'Juliaca', 'Sullana', 'Cajamarca', 'Chincha Alta', 'Ayacucho', 'Huánuco', 'Tarapoto', 'Puno'],
            'VE' => ['Caracas', 'Maracaibo', 'Valencia', 'Barquisimeto', 'Maracay', 'Ciudad Guayana', 'Barcelona', 'Maturín', 'Puerto La Cruz', 'Petare', 'Barinas', 'San Cristóbal', 'Ciudad Bolívar', 'Mérida', 'Cumaná', 'Cabimas', 'Punto Fijo', 'Guanare', 'Carúpano', 'Acarigua'],
            'EC' => ['Quito', 'Guayaquil', 'Cuenca', 'Santo Domingo', 'Machala', 'Durán', 'Manta', 'Portoviejo', 'Ambato', 'Riobamba', 'Loja', 'Quevedo', 'Milagro', 'Ibarra', 'Esmeraldas', 'Babahoyo', 'Tulcán', 'Latacunga', 'Azogues', 'Tena'],
            'GT' => ['Guatemala', 'Mixco', 'Villa Nueva', 'Quetzaltenango', 'Escuintla', 'San Juan Sacatepéquez', 'Villa Canales', 'Chinautla', 'Amatitlán', 'Chimaltenango', 'Chichicastenango', 'Antigua Guatemala', 'Cobán', 'Jutiapa', 'Huehuetenango', 'Totonicapán', 'Retalhuleu', 'Mazatenango', 'Sololá', 'San Pedro Sacatepéquez'],
        ];
        
        // Fonction pour créer un pays et ses villes
        $creerPaysEtVilles = function($paysData, $villesParPays, $nbVillesParPays = 10) use (&$indexPays, &$paysCrees, &$villesCrees, $userId) {
            foreach ($paysData as $pays) {
                $paysId = DB::table('pays')->insertGetId([
                    'code_pays_sys' => 'PAYS-DEMO' . str_pad($indexPays + 1, 6, '0', STR_PAD_LEFT),
                    'code_pays' => $pays['code'],
                    'name' => $pays['name'],
                    'slug' => Str::slug($pays['name']),
                    'description' => 'Pays de démonstration - ' . $pays['name'],
                    'status' => true,
                    'created_by' => $userId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $paysCrees[] = $paysId;
                
                // Créer les villes pour ce pays
                $villes = $villesParPays[$pays['code']] ?? [];
                foreach ($villes as $villeIndex => $villeName) {
                    $villeId = DB::table('villes')->insertGetId([
                        'code_ville_sys' => 'VILLE-DEMO' . str_pad($indexPays + 1, 6, '0', STR_PAD_LEFT) . '-' . str_pad($villeIndex + 1, 3, '0', STR_PAD_LEFT),
                        'code_ville' => 'VIL-' . str_pad($indexPays + 1, 3, '0', STR_PAD_LEFT) . '-' . str_pad($villeIndex + 1, 3, '0', STR_PAD_LEFT),
                        'name' => $villeName,
                        'slug' => Str::slug($villeName),
                        'pays_id' => $paysId,
                        'status' => true,
                        'created_by' => $userId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $villesCrees[] = $villeId;
                }
                $indexPays++;
            }
        };
        
        // Créer les pays Europe/Canada (10 pays, 10 villes)
        $this->command->info('  🌍 Europe/Canada : 10 pays avec 10 villes chacun...');
        $creerPaysEtVilles($paysDataEurope, $villesParPaysEurope, 10);
        
        // Créer les pays d'Afrique (10 pays, 10 villes)
        $this->command->info('  🌍 Afrique : 10 pays avec 10 villes chacun...');
        $creerPaysEtVilles($paysDataAfrique, $villesParPaysAfrique, 10);
        
        // Créer les pays d'Amérique (10 pays, 20 villes/états)
        $this->command->info('  🌍 Amérique : 10 pays avec 20 villes/états chacun...');
        $creerPaysEtVilles($paysDataAmerique, $villesParPaysAmerique, 20);
        
        $this->command->info('✅ ' . count($paysCrees) . ' pays créés avec ' . count($villesCrees) . ' villes');

        // 5. Créer les secteurs d'activité et statuts juridiques nécessaires
        $this->command->info('🏢 Création des référentiels entreprise...');

        // Secteurs d'activité
        $secteursData = [
            ['code' => 'SANTE', 'name' => 'Santé'],
            ['code' => 'COMM', 'name' => 'Commerce'],
            ['code' => 'INDUS', 'name' => 'Industrie'],
        ];

        $secteursActivites = [];
        foreach ($secteursData as $index => $secteur) {
            $secteursActivites[] = DB::table('secteur_activites_tiers')->insertGetId([
                'code_secteur_activite_tiers_sys' => 'SECT' . str_pad($index + 1, 6, '0', STR_PAD_LEFT),
                'code_secteur_activite_tiers' => $secteur['code'],
                'name' => $secteur['name'],
                'slug' => strtolower($secteur['code']),
                'status' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Statuts juridiques
        $statutsData = [
            ['code' => 'SARL', 'libelle' => 'Société à Responsabilité Limitée'],
            ['code' => 'SA', 'libelle' => 'Société Anonyme'],
            ['code' => 'SAS', 'libelle' => 'Société par Actions Simplifiée'],
        ];

        $statutsJuridiques = [];
        foreach ($statutsData as $statut) {
            $statutsJuridiques[] = DB::table('statuts_juridiques')->insertGetId([
                'code' => $statut['code'],
                'libelle' => $statut['libelle'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $this->command->info('✅ Référentiels entreprise créés');

        // 5.5. Créer les devises (AVANT les entreprises car elles en ont besoin)
        $this->command->info('💱 Création des devises...');
        try {
            $deviseSeeder = new DeviseSeeder();
            $deviseSeeder->setCommand($this->command);
            $deviseSeeder->run();
        } catch (\Exception $e) {
            $this->command->warn('⚠️  Erreur lors de la création des devises : ' . $e->getMessage());
        }

        // 6. Entreprises
        $this->command->info('🏭 Création des entreprises...');
        $entreprises = [];
        $entreprisesData = [
            ['nom' => 'Clinique du Soleil', 'rc' => 'RC-2024-001', 'nif' => 'NIF-001'],
            ['nom' => 'Hôpital Central', 'rc' => 'RC-2024-002', 'nif' => 'NIF-002'],
            ['nom' => 'Laboratoire BioMed', 'rc' => 'RC-2024-003', 'nif' => 'NIF-003'],
            ['nom' => 'Centre Médical Plus', 'rc' => 'RC-2024-004', 'nif' => 'NIF-004'],
            ['nom' => 'Pharmacie Santé', 'rc' => 'RC-2024-005', 'nif' => 'NIF-005'],
            ['nom' => 'Cabinet Dentaire Expert', 'rc' => 'RC-2024-006', 'nif' => 'NIF-006'],
            ['nom' => 'Radiologie Moderne', 'rc' => 'RC-2024-007', 'nif' => 'NIF-007'],
            ['nom' => 'Urgences 24/7', 'rc' => 'RC-2024-008', 'nif' => 'NIF-008'],
            ['nom' => 'Maternité La Vie', 'rc' => 'RC-2024-009', 'nif' => 'NIF-009'],
            ['nom' => 'Centre de Rééducation', 'rc' => 'RC-2024-010', 'nif' => 'NIF-010'],
        ];

        foreach ($entreprisesData as $index => $entr) {
            $entrepriseId = DB::table('entreprises')->insertGetId([
                'identifiant' => 'ENT' . str_pad($index + 1, 6, '0', STR_PAD_LEFT),
                'nom_commercial' => $entr['nom'],
                'raison_sociale' => $entr['nom'] . ' SARL',
                'numero_registre_commerce' => $entr['rc'],
                'numero_identification_fiscale' => $entr['nif'],
                'numero_tva' => 'TVA-' . str_pad($index + 1, 8, '0', STR_PAD_LEFT),
                'capital_social' => rand(1000000, 10000000),
                'devise' => 'XAF', // Devise par défaut (Franc CFA)
                'statut_juridique_id' => $statutsJuridiques[array_rand($statutsJuridiques)],
                'debut_exercice_fiscal' => '01-01',
                'fin_exercice_fiscal' => '12-31',
                'duree_exercice_mois' => 12,
                'secteur_activite_id' => $secteursActivites[array_rand($secteursActivites)],
                'regime_fiscal' => 'Réel Normal',
                'assujetti_tva' => true,
                'actif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $entreprises[] = $entrepriseId;
        }
        $this->command->info('✅ ' . count($entreprises) . ' entreprises créées');

        // 7. Créer les catégories de prestations (AVANT les taxes pour pouvoir les lier)
        $this->command->info('📦 Création des catégories de prestations...');
        $categoriesPrestations = [];
        $catPrestData = [
            ['name' => 'Produits informatiques', 'code' => 'INFO', 'avec_taxe' => true],
            ['name' => 'Services de maintenance', 'code' => 'MAINT', 'avec_taxe' => true],
            ['name' => 'Fournitures de bureau', 'code' => 'BUREAU', 'avec_taxe' => false],
            ['name' => 'Services de conseil', 'code' => 'CONSEIL', 'avec_taxe' => true],
            ['name' => 'Matériel technique', 'code' => 'MATERIEL', 'avec_taxe' => false],
            ['name' => 'Produits et services exonérés', 'code' => 'EXONERE', 'avec_taxe' => 'exonere'], // Taxe 0%
            ['name' => 'Équipements énergétiques', 'code' => 'ENERGIE', 'avec_taxe' => 'energie'], // Taxe énergétique uniquement
            ['name' => 'Solutions énergétiques complètes', 'code' => 'ENERGIE_COMPLETE', 'avec_taxe' => 'energie_tva'], // TVA + Taxe énergétique
        ];

        foreach ($catPrestData as $index => $cat) {
            $codeSys = 'CATPREST' . str_pad($index + 1, 6, '0', STR_PAD_LEFT);
            
            // Déterminer le type (ARTICLE ou SERVICE)
            $type = 'SERVICE';
            if (strpos($cat['name'], 'Produit') !== false || 
                strpos($cat['name'], 'Matériel') !== false || 
                strpos($cat['name'], 'Équipement') !== false ||
                strpos($cat['name'], 'Fournitures') !== false) {
                $type = 'ARTICLE';
            }
            
            // Utiliser updateOrInsert pour éviter les doublons
            $categorieId = DB::table('categorie_prestations')->updateOrInsert(
                [
                    'code_categorie_prestation_sys' => $codeSys
                ],
                [
                    'code_categorie_prestation' => $cat['code'],
                    'name' => $cat['name'],
                    'slug' => strtolower($cat['code']),
                    'type' => $type,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
            
            // Récupérer l'ID de la catégorie (qu'elle soit nouvelle ou existante)
            $categorie = DB::table('categorie_prestations')->where('code_categorie_prestation_sys', $codeSys)->first();
            $categorieId = $categorie->id;
            
            $categoriesPrestations[] = ['id' => $categorieId, 'avec_taxe' => $cat['avec_taxe'], 'type' => $type];
        }
        $this->command->info('✅ ' . count($categoriesPrestations) . ' catégories de prestations créées');

        // 7.1. Assigner les comptes comptables aux catégories de prestations
        $this->command->info('📊 Assignment des comptes comptables aux catégories de prestations...');
        
        // Récupérer les comptes du plan comptable (chercher par code et niveau pour être sûr)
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
        
        $comptesAssignes = 0;
        foreach ($categoriesPrestations as $catPrest) {
            $categorie = DB::table('categorie_prestations')->where('id', $catPrest['id'])->first();
            if (!$categorie) {
                continue;
            }
            
            $type = $catPrest['type'] ?? ($categorie->type ?? 'SERVICE');
            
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
                    ->where('id', $catPrest['id'])
                    ->update($updateData);
                $comptesAssignes++;
            }
        }
        $this->command->info('✅ Comptes comptables assignés à ' . $comptesAssignes . ' catégories de prestations');
        
        // 7.2. Assigner les comptes comptables à toutes les autres catégories de prestations existantes
        try {
            $assignComptesSeeder = new \Asnec\Stocks\database\seeders\AssignComptesComptablesCategoriePrestationSeeder();
            $assignComptesSeeder->setCommand($this->command);
            $assignComptesSeeder->run();
        } catch (\Exception $e) {
            $this->command->warn('⚠️  Erreur lors de l\'assignment des comptes aux autres catégories : ' . $e->getMessage());
        }

        // 8. Créer les taxes TVA et CA pour la première entreprise
        $this->command->info('💰 Création des taxes TVA et CA...');
        $premiereEntrepriseId = $entreprises[0];
        $typeTaxeTvaId = $typesTaxes[0]; // TVA
        
        // Créer la taxe mère TVA 18%
        $taxeTvaId = DB::table('taxes')->insertGetId([
            'entreprise_id' => $premiereEntrepriseId,
            'code_taxe' => 'TVA-18',
            'nom_taxe' => 'TVA',
            'type_taxe_id' => $typeTaxeTvaId,
            'parent_id' => null,
            'taux' => 18.00,
            'taux_applicable_parent' => null,
            'compte_collecte_id' => null, // Sera configuré manuellement depuis plan_comptable
            'compte_deduction_id' => null, // Sera configuré manuellement depuis plan_comptable
            'compte_refund_collecte_id' => null,
            'periodicite' => 'MENSUELLE',
            'description' => 'Taxe sur la Valeur Ajoutée à 18%',
            'statut' => 'ACTIF',
            'date_debut_validite' => Carbon::now()->subMonths(6),
            'date_fin_validite' => Carbon::now()->addYears(2),
            'created_by' => $userId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        
        // Créer la taxe enfant CA 5% (enfant de TVA)
        $taxeCaId = DB::table('taxes')->insertGetId([
            'entreprise_id' => $premiereEntrepriseId,
            'code_taxe' => 'CA-5',
            'nom_taxe' => 'CA',
            'type_taxe_id' => $typeTaxeTvaId,
            'parent_id' => $taxeTvaId,
            'taux' => 5.00,
            'taux_applicable_parent' => 18.00,
            'compte_collecte_id' => null, // Sera configuré manuellement depuis plan_comptable
            'compte_deduction_id' => null, // Sera configuré manuellement depuis plan_comptable
            'compte_refund_collecte_id' => null,
            'periodicite' => 'MENSUELLE',
            'description' => 'Taxe sur le Chiffre d\'Affaires à 5% (enfant de TVA)',
            'statut' => 'ACTIF',
            'date_debut_validite' => Carbon::now()->subMonths(6),
            'date_fin_validite' => Carbon::now()->addYears(2),
            'created_by' => $userId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        
        // Créer la taxe exonérée (0%)
        $taxeExonereeId = DB::table('taxes')->insertGetId([
            'entreprise_id' => $premiereEntrepriseId,
            'code_taxe' => 'EXO-0',
            'nom_taxe' => 'Exonéré',
            'type_taxe_id' => $typeTaxeTvaId,
            'parent_id' => null,
            'taux' => 0.00,
            'taux_applicable_parent' => null,
            'compte_collecte_id' => null, // Sera configuré manuellement depuis plan_comptable
            'compte_deduction_id' => null, // Sera configuré manuellement depuis plan_comptable
            'compte_refund_collecte_id' => null,
            'periodicite' => 'MENSUELLE',
            'description' => 'Taxe exonérée à 0% - Produits et services exonérés de TVA',
            'statut' => 'ACTIF',
            'date_debut_validite' => Carbon::now()->subMonths(6),
            'date_fin_validite' => Carbon::now()->addYears(2),
            'created_by' => $userId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        
        // Créer la taxe de transition énergétique (5%)
        $taxeEnergétiqueId = DB::table('taxes')->insertGetId([
            'entreprise_id' => $premiereEntrepriseId,
            'code_taxe' => 'TTE-5',
            'nom_taxe' => 'Taxe de transition énergétique',
            'type_taxe_id' => $typeTaxeTvaId,
            'parent_id' => null,
            'taux' => 5.00,
            'taux_applicable_parent' => null,
            'compte_collecte_id' => null, // Sera configuré manuellement depuis plan_comptable
            'compte_deduction_id' => null, // Sera configuré manuellement depuis plan_comptable
            'compte_refund_collecte_id' => null,
            'periodicite' => 'MENSUELLE',
            'description' => 'Taxe de transition énergétique à 5%',
            'statut' => 'ACTIF',
            'date_debut_validite' => Carbon::now()->subMonths(6),
            'date_fin_validite' => Carbon::now()->addYears(2),
            'created_by' => $userId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        
        // Lier les taxes aux catégories qui doivent avoir des taxes
        foreach ($categoriesPrestations as $cat) {
            if ($cat['avec_taxe'] === true) {
                // Lier uniquement la TVA
                DB::table('taxe_categorie_prestation')->insert([
                    'taxe_id' => $taxeTvaId,
                    'categorie_prestation_id' => $cat['id'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } elseif ($cat['avec_taxe'] === 'exonere') {
                // Lier la taxe exonérée à la catégorie exonérée
                DB::table('taxe_categorie_prestation')->insert([
                    'taxe_id' => $taxeExonereeId,
                    'categorie_prestation_id' => $cat['id'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } elseif ($cat['avec_taxe'] === 'energie') {
                // Lier uniquement la taxe énergétique
                DB::table('taxe_categorie_prestation')->insert([
                    'taxe_id' => $taxeEnergétiqueId,
                    'categorie_prestation_id' => $cat['id'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } elseif ($cat['avec_taxe'] === 'energie_tva') {
                // Lier la TVA ET la taxe énergétique (deux taxes pour cette catégorie)
                DB::table('taxe_categorie_prestation')->insert([
                    'taxe_id' => $taxeTvaId,
                    'categorie_prestation_id' => $cat['id'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                DB::table('taxe_categorie_prestation')->insert([
                    'taxe_id' => $taxeEnergétiqueId,
                    'categorie_prestation_id' => $cat['id'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
        
        $this->command->info('✅ Taxes TVA (18%), CA (5%), Exonérée (0%) et Transition Énergétique (5%) créées et liées aux catégories appropriées');

        // 9. Créer les prestations
        $this->command->info('🎯 Création des prestations...');
        $prestations = [];
        $prestationsData = [
            ['name' => 'Ordinateur portable', 'type' => 'ARTICLE', 'categorie_index' => 0],
            ['name' => 'Imprimante multifonction', 'type' => 'ARTICLE', 'categorie_index' => 0],
            ['name' => 'Maintenance informatique', 'type' => 'SERVICE', 'categorie_index' => 1],
            ['name' => 'Support technique', 'type' => 'SERVICE', 'categorie_index' => 1],
            ['name' => 'Papier A4', 'type' => 'ARTICLE', 'categorie_index' => 2],
            ['name' => 'Stylos et crayons', 'type' => 'ARTICLE', 'categorie_index' => 2],
            ['name' => 'Conseil en stratégie', 'type' => 'SERVICE', 'categorie_index' => 3],
            ['name' => 'Audit organisationnel', 'type' => 'SERVICE', 'categorie_index' => 3],
            ['name' => 'Serveur informatique', 'type' => 'ARTICLE', 'categorie_index' => 4],
            ['name' => 'Équipement réseau', 'type' => 'ARTICLE', 'categorie_index' => 4],
        ];

        // Prix par défaut selon le type et la catégorie
        $prixPrestations = [
            'Ordinateur portable' => 450000,
            'Imprimante multifonction' => 180000,
            'Maintenance informatique' => 50000,
            'Support technique' => 35000,
            'Papier A4' => 5000,
            'Stylos et crayons' => 3000,
            'Conseil en stratégie' => 150000,
            'Audit organisationnel' => 200000,
            'Serveur informatique' => 800000,
            'Équipement réseau' => 250000,
        ];
        
        foreach ($prestationsData as $prest) {
            $categorieIndex = $prest['categorie_index'];
            $categorieId = $categoriesPrestations[$categorieIndex]['id'] ?? null;
            $prix = $prixPrestations[$prest['name']] ?? ($prest['type'] === 'ARTICLE' ? rand(10000, 500000) : rand(25000, 300000));
            
            $prestations[] = DB::table('prestations')->insertGetId([
                'name' => $prest['name'],
                'code_prestation' => 'PREST' . str_pad(count($prestations) + 1, 6, '0', STR_PAD_LEFT),
                'designation_commerciale' => $prest['name'],
                'description' => 'Prestation de démonstration - ' . $prest['name'],
                'slug' => strtolower(str_replace(' ', '-', $prest['name'])),
                'type' => $prest['type'],
                'tag' => $prest['type'] === 'ARTICLE' ? 'PRODUIT' : 'SERVICE',
                'module' => 'ENTREPRISE',
                'categorie_prestation_id' => $categorieId,
                'prix' => $prix,
                'is_active' => true,
                'destine_vente' => true,
                'acompte_autorise' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $this->command->info('✅ ' . count($prestations) . ' prestations créées avec leurs catégories');
        
        // Créer 10 prestations supplémentaires (5 articles et 5 services) avec leurs catégories
        $this->command->info('📦 Création de 10 prestations supplémentaires...');
        $prestationsSupplementaires = [
            // Articles supplémentaires
            ['name' => 'Tablette graphique Wacom', 'type' => 'ARTICLE', 'categorie_index' => 0], // Produits informatiques
            ['name' => 'Webcam HD professionnelle', 'type' => 'ARTICLE', 'categorie_index' => 0], // Produits informatiques
            ['name' => 'Clavier mécanique RGB', 'type' => 'ARTICLE', 'categorie_index' => 0], // Produits informatiques
            ['name' => 'Agenda 2025 (lot de 5)', 'type' => 'ARTICLE', 'categorie_index' => 2], // Fournitures de bureau
            ['name' => 'Trousse de bureau complète', 'type' => 'ARTICLE', 'categorie_index' => 2], // Fournitures de bureau
            // Services supplémentaires
            ['name' => 'Dépannage informatique urgent', 'type' => 'SERVICE', 'categorie_index' => 1], // Services de maintenance
            ['name' => 'Mise à jour de sécurité', 'type' => 'SERVICE', 'categorie_index' => 1], // Services de maintenance
            ['name' => 'Formation aux outils bureautiques', 'type' => 'SERVICE', 'categorie_index' => 3], // Services de conseil
            ['name' => 'Accompagnement digital', 'type' => 'SERVICE', 'categorie_index' => 3], // Services de conseil
            ['name' => 'Optimisation de processus', 'type' => 'SERVICE', 'categorie_index' => 3], // Services de conseil
        ];
        
        // Prix pour les prestations supplémentaires
        $prixSupplementaires = [
            'Tablette graphique Wacom' => 120000,
            'Webcam HD professionnelle' => 45000,
            'Clavier mécanique RGB' => 35000,
            'Agenda 2025 (lot de 5)' => 15000,
            'Trousse de bureau complète' => 8000,
            'Dépannage informatique urgent' => 75000,
            'Mise à jour de sécurité' => 40000,
            'Formation aux outils bureautiques' => 100000,
            'Accompagnement digital' => 125000,
            'Optimisation de processus' => 150000,
        ];
        
        foreach ($prestationsSupplementaires as $prest) {
            $categorieIndex = $prest['categorie_index'];
            $categorieId = $categoriesPrestations[$categorieIndex]['id'] ?? null;
            $prix = $prixSupplementaires[$prest['name']] ?? ($prest['type'] === 'ARTICLE' ? rand(10000, 200000) : rand(30000, 200000));
            
            $prestations[] = DB::table('prestations')->insertGetId([
                'name' => $prest['name'],
                'code_prestation' => 'PREST' . str_pad(count($prestations) + 1, 6, '0', STR_PAD_LEFT),
                'designation_commerciale' => $prest['name'],
                'description' => 'Prestation de démonstration - ' . $prest['name'],
                'slug' => strtolower(str_replace(' ', '-', $prest['name'])),
                'type' => $prest['type'],
                'tag' => $prest['type'] === 'ARTICLE' ? 'PRODUIT' : 'SERVICE',
                'module' => 'ENTREPRISE',
                'categorie_prestation_id' => $categorieId,
                'prix' => $prix,
                'is_active' => true,
                'destine_vente' => true,
                'acompte_autorise' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $this->command->info('✅ ' . count($prestationsSupplementaires) . ' prestations supplémentaires créées avec leurs catégories');
        
        // Créer 10 prestations exonérées (5 articles et 5 services)
        $this->command->info('🆓 Création de 10 prestations exonérées...');
        $prestationsExonerees = [
            // Articles exonérés
            ['name' => 'Livre de référence technique', 'type' => 'ARTICLE', 'categorie_index' => 5], // Produits et services exonérés
            ['name' => 'Manuel de formation', 'type' => 'ARTICLE', 'categorie_index' => 5],
            ['name' => 'Documentation imprimée', 'type' => 'ARTICLE', 'categorie_index' => 5],
            ['name' => 'Revue professionnelle (abonnement)', 'type' => 'ARTICLE', 'categorie_index' => 5],
            ['name' => 'Guide pratique éducatif', 'type' => 'ARTICLE', 'categorie_index' => 5],
            // Services exonérés
            ['name' => 'Formation professionnelle certifiante', 'type' => 'SERVICE', 'categorie_index' => 5],
            ['name' => 'Consultation éducative', 'type' => 'SERVICE', 'categorie_index' => 5],
            ['name' => 'Service de recherche documentaire', 'type' => 'SERVICE', 'categorie_index' => 5],
            ['name' => 'Accompagnement pédagogique', 'type' => 'SERVICE', 'categorie_index' => 5],
            ['name' => 'Service de traduction officielle', 'type' => 'SERVICE', 'categorie_index' => 5],
        ];
        
        // Prix pour les prestations exonérées
        $prixExonerees = [
            'Livre de référence technique' => 25000,
            'Manuel de formation' => 15000,
            'Documentation imprimée' => 8000,
            'Revue professionnelle (abonnement)' => 12000,
            'Guide pratique éducatif' => 10000,
            'Formation professionnelle certifiante' => 200000,
            'Consultation éducative' => 50000,
            'Service de recherche documentaire' => 35000,
            'Accompagnement pédagogique' => 75000,
            'Service de traduction officielle' => 60000,
        ];
        
        foreach ($prestationsExonerees as $prest) {
            $categorieIndex = $prest['categorie_index'];
            $categorieId = $categoriesPrestations[$categorieIndex]['id'] ?? null;
            $prix = $prixExonerees[$prest['name']] ?? ($prest['type'] === 'ARTICLE' ? rand(5000, 30000) : rand(30000, 200000));
            
            $prestations[] = DB::table('prestations')->insertGetId([
                'name' => $prest['name'],
                'code_prestation' => 'PREST' . str_pad(count($prestations) + 1, 6, '0', STR_PAD_LEFT),
                'designation_commerciale' => $prest['name'],
                'description' => 'Prestation exonérée de TVA - ' . $prest['name'],
                'slug' => strtolower(str_replace(' ', '-', $prest['name'])),
                'type' => $prest['type'],
                'tag' => $prest['type'] === 'ARTICLE' ? 'PRODUIT' : 'SERVICE',
                'module' => 'ENTREPRISE',
                'categorie_prestation_id' => $categorieId,
                'prix' => $prix,
                'is_active' => true,
                'destine_vente' => true,
                'acompte_autorise' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $this->command->info('✅ ' . count($prestationsExonerees) . ' prestations exonérées créées avec leur catégorie et taxe 0%');
        
        // Créer 5 prestations pour la catégorie "Équipements énergétiques" (taxe énergétique uniquement)
        $this->command->info('⚡ Création de 5 prestations avec taxe énergétique uniquement...');
        $prestationsEnergie = [
            ['name' => 'Panneau solaire photovoltaïque', 'type' => 'ARTICLE', 'categorie_index' => 6], // Équipements énergétiques
            ['name' => 'Batterie de stockage énergétique', 'type' => 'ARTICLE', 'categorie_index' => 6],
            ['name' => 'Éolienne domestique', 'type' => 'ARTICLE', 'categorie_index' => 6],
            ['name' => 'Installation panneaux solaires', 'type' => 'SERVICE', 'categorie_index' => 6],
            ['name' => 'Maintenance équipements renouvelables', 'type' => 'SERVICE', 'categorie_index' => 6],
        ];
        
        // Prix pour les prestations énergétiques
        $prixEnergie = [
            'Panneau solaire photovoltaïque' => 350000,
            'Batterie de stockage énergétique' => 450000,
            'Éolienne domestique' => 800000,
            'Installation panneaux solaires' => 150000,
            'Maintenance équipements renouvelables' => 60000,
        ];
        
        foreach ($prestationsEnergie as $prest) {
            $categorieIndex = $prest['categorie_index'];
            $categorieId = $categoriesPrestations[$categorieIndex]['id'] ?? null;
            $prix = $prixEnergie[$prest['name']] ?? ($prest['type'] === 'ARTICLE' ? rand(200000, 1000000) : rand(50000, 200000));
            
            $prestations[] = DB::table('prestations')->insertGetId([
                'name' => $prest['name'],
                'code_prestation' => 'PREST' . str_pad(count($prestations) + 1, 6, '0', STR_PAD_LEFT),
                'designation_commerciale' => $prest['name'],
                'description' => 'Prestation avec taxe de transition énergétique (5%) - ' . $prest['name'],
                'slug' => strtolower(str_replace(' ', '-', $prest['name'])),
                'type' => $prest['type'],
                'tag' => $prest['type'] === 'ARTICLE' ? 'PRODUIT' : 'SERVICE',
                'module' => 'ENTREPRISE',
                'categorie_prestation_id' => $categorieId,
                'prix' => $prix,
                'is_active' => true,
                'destine_vente' => true,
                'acompte_autorise' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $this->command->info('✅ ' . count($prestationsEnergie) . ' prestations avec taxe énergétique créées');
        
        // Créer 5 prestations pour la catégorie "Solutions énergétiques complètes" (TVA + taxe énergétique)
        $this->command->info('⚡🔋 Création de 5 prestations avec TVA + taxe énergétique...');
        $prestationsEnergieComplete = [
            ['name' => 'Système énergétique complet sur mesure', 'type' => 'SERVICE', 'categorie_index' => 7], // Solutions énergétiques complètes
            ['name' => 'Audit énergétique complet', 'type' => 'SERVICE', 'categorie_index' => 7],
            ['name' => 'Kit solaire complet avec installation', 'type' => 'ARTICLE', 'categorie_index' => 7],
            ['name' => 'Solution énergétique hybride', 'type' => 'SERVICE', 'categorie_index' => 7],
            ['name' => 'Équipement énergétique premium avec service', 'type' => 'ARTICLE', 'categorie_index' => 7],
        ];
        
        // Prix pour les prestations énergétiques complètes
        $prixEnergieComplete = [
            'Système énergétique complet sur mesure' => 2500000,
            'Audit énergétique complet' => 300000,
            'Kit solaire complet avec installation' => 1200000,
            'Solution énergétique hybride' => 1800000,
            'Équipement énergétique premium avec service' => 1500000,
        ];
        
        foreach ($prestationsEnergieComplete as $prest) {
            $categorieIndex = $prest['categorie_index'];
            $categorieId = $categoriesPrestations[$categorieIndex]['id'] ?? null;
            $prix = $prixEnergieComplete[$prest['name']] ?? ($prest['type'] === 'ARTICLE' ? rand(500000, 2000000) : rand(200000, 3000000));
            
            $prestations[] = DB::table('prestations')->insertGetId([
                'name' => $prest['name'],
                'code_prestation' => 'PREST' . str_pad(count($prestations) + 1, 6, '0', STR_PAD_LEFT),
                'designation_commerciale' => $prest['name'],
                'description' => 'Prestation avec TVA (18%) + Taxe de transition énergétique (5%) - ' . $prest['name'],
                'slug' => strtolower(str_replace(' ', '-', $prest['name'])),
                'type' => $prest['type'],
                'tag' => $prest['type'] === 'ARTICLE' ? 'PRODUIT' : 'SERVICE',
                'module' => 'ENTREPRISE',
                'categorie_prestation_id' => $categorieId,
                'prix' => $prix,
                'is_active' => true,
                'destine_vente' => true,
                'acompte_autorise' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $this->command->info('✅ ' . count($prestationsEnergieComplete) . ' prestations avec TVA + taxe énergétique créées');

        // 10. Articles
        $this->command->info('📦 Création des articles...');
        $articlesData = [
            ['designation' => 'Ordinateur portable Dell', 'code' => 'ART-001', 'stock_min' => 10, 'categorie_index' => 0, 'avec_taxe' => true],
            ['designation' => 'Imprimante HP LaserJet', 'code' => 'ART-002', 'stock_min' => 5, 'categorie_index' => 0, 'avec_taxe' => true],
            ['designation' => 'Papier A4 (500 feuilles)', 'code' => 'ART-003', 'stock_min' => 50, 'categorie_index' => 2, 'avec_taxe' => false],
            ['designation' => 'Stylos Bic (lot de 10)', 'code' => 'ART-004', 'stock_min' => 100, 'categorie_index' => 2, 'avec_taxe' => false],
            ['designation' => 'Serveur Dell PowerEdge', 'code' => 'ART-005', 'stock_min' => 3, 'categorie_index' => 4, 'avec_taxe' => false],
            ['designation' => 'Switch réseau 24 ports', 'code' => 'ART-006', 'stock_min' => 8, 'categorie_index' => 4, 'avec_taxe' => false],
            ['designation' => 'Clavier et souris sans fil', 'code' => 'ART-007', 'stock_min' => 20, 'categorie_index' => 0, 'avec_taxe' => true],
            ['designation' => 'Écran LED 24 pouces', 'code' => 'ART-008', 'stock_min' => 15, 'categorie_index' => 0, 'avec_taxe' => true],
            ['designation' => 'Cahiers A4 (pack de 10)', 'code' => 'ART-009', 'stock_min' => 30, 'categorie_index' => 2, 'avec_taxe' => false],
            ['designation' => 'Routeur WiFi professionnel', 'code' => 'ART-010', 'stock_min' => 12, 'categorie_index' => 4, 'avec_taxe' => false],
        ];

        foreach ($articlesData as $index => $art) {
            $categorieIndex = $art['categorie_index'];
            $categorieId = $categoriesPrestations[$categorieIndex]['id'] ?? null;
            $prestationId = $prestations[$index] ?? $prestations[array_rand($prestations)];
            
            DB::table('articles')->insert([
                'code_article' => $art['code'],
                'code_article_sys' => 'ART' . str_pad($index + 1, 6, '0', STR_PAD_LEFT),
                'designation' => $art['designation'],
                'designation_commerciale' => $art['designation'],
                'description' => 'Article de démonstration - ' . $art['designation'],
                'prestation_id' => $prestationId,
                'categorie_prestation_id' => $categorieId,
                'destine_vente' => true,
                'perissable' => false,
                'acompte_autorise' => true,
                'stock_minimum' => $art['stock_min'],
                'unite_mesure' => 'PCS',
                'is_active' => true,
                'created_by' => $userId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $this->command->info('✅ ' . count($articlesData) . ' articles créés (certains avec taxes, d\'autres sans)');

        // 11. Services
        $this->command->info('🛠️ Création des services...');
        $servicesData = [
            ['designation' => 'Maintenance informatique mensuelle', 'categorie_index' => 1, 'avec_taxe' => true],
            ['designation' => 'Support technique à distance', 'categorie_index' => 1, 'avec_taxe' => true],
            ['designation' => 'Conseil en stratégie d\'entreprise', 'categorie_index' => 3, 'avec_taxe' => true],
            ['designation' => 'Audit organisationnel complet', 'categorie_index' => 3, 'avec_taxe' => true],
            ['designation' => 'Formation aux outils informatiques', 'categorie_index' => 3, 'avec_taxe' => true],
            ['designation' => 'Installation de matériel réseau', 'categorie_index' => 1, 'avec_taxe' => true],
            ['designation' => 'Configuration de serveurs', 'categorie_index' => 1, 'avec_taxe' => true],
            ['designation' => 'Conseil en transformation digitale', 'categorie_index' => 3, 'avec_taxe' => true],
            ['designation' => 'Maintenance préventive', 'categorie_index' => 1, 'avec_taxe' => true],
            ['designation' => 'Accompagnement au changement', 'categorie_index' => 3, 'avec_taxe' => true],
        ];

        foreach ($servicesData as $index => $serv) {
            $categorieIndex = $serv['categorie_index'];
            $categorieId = $categoriesPrestations[$categorieIndex]['id'] ?? null;
            $prestationId = $prestations[$index + 2] ?? $prestations[array_rand($prestations)]; // +2 car les 2 premiers sont des articles
            
            DB::table('services')->insert([
                'code_service' => 'SRV-' . str_pad($index + 1, 3, '0', STR_PAD_LEFT),
                'code_service_sys' => 'SRV' . str_pad($index + 1, 6, '0', STR_PAD_LEFT),
                'designation' => $serv['designation'],
                'description' => 'Service de démonstration - ' . $serv['designation'],
                'categorie_prestation_id' => $categorieId,
                'destine_vente' => true,
                'acompte_autorise' => true,
                'is_active' => true,
                'is_free' => false,
                'prestation_id' => $prestationId,
                'created_by' => $userId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $this->command->info('✅ ' . count($servicesData) . ' services créés (tous avec taxes)');

        // 12. Versions de Tarification
        $this->command->info('💵 Création des versions de tarification...');
        $versionTarif = DB::table('version_tarifications')->insertGetId([
            'version' => 'V1.0-2024',
            'date_debut' => Carbon::now()->startOfYear(),
            'date_fin' => Carbon::now()->endOfYear(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->command->info('✅ Version de tarification créée');

        // 13. Tarifications
        $this->command->info('💰 Création des tarifications...');
        $tarifications = [];
        for ($i = 0; $i < 10; $i++) {
            $tarifications[] = DB::table('tarifications')->insertGetId([
                'version_tarification_id' => $versionTarif,
                'price' => rand(500, 50000) + (rand(0, 99) / 100),
                'comments' => 'Tarif de démonstration ' . ($i + 1),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $this->command->info('✅ ' . count($tarifications) . ' tarifications créées');

        // 14. Lier les tarifications aux prestations
        $this->command->info('🔗 Liaison des tarifications aux prestations...');
        foreach ($prestations as $prestationId) {
            $tarifId = $tarifications[array_rand($tarifications)];
            DB::table('prestation_tarification')->insert([
                'prestation_id' => $prestationId,
                'tarification_id' => $tarifId,
                'status' => 'active',
                'type_tarif' => 'standard',
                'date_fin' => Carbon::now()->addYear(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $this->command->info('✅ Tarifications liées aux prestations');

        // 15. Sources de leads
        $this->command->info('🎯 Création des sources de leads...');
        $sourcesLeads = [];
        $sourcesData = [
            ['name' => 'Site Web', 'code' => 'WEB'],
            ['name' => 'Recommandation', 'code' => 'RECO'],
            ['name' => 'Publicité', 'code' => 'PUB'],
            ['name' => 'Réseaux sociaux', 'code' => 'SOCIAL'],
            ['name' => 'Salon/Événement', 'code' => 'EVENT'],
            ['name' => 'Cold Calling', 'code' => 'CALL'],
            ['name' => 'Email Marketing', 'code' => 'EMAIL'],
            ['name' => 'Partenaire', 'code' => 'PART'],
            ['name' => 'Autre', 'code' => 'OTHER'],
            ['name' => 'Prospection directe', 'code' => 'PROSP'],
        ];

        foreach ($sourcesData as $index => $source) {
            $sourcesLeads[] = DB::table('source_leads')->insertGetId([
                'code_source_lead_sys' => 'SRC' . str_pad($index + 1, 6, '0', STR_PAD_LEFT),
                'code_source_lead' => $source['code'],
                'name' => $source['name'],
                'slug' => strtolower(str_replace(' ', '-', $source['name'])),
                'description' => 'Source de lead - ' . $source['name'],
                'status' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $this->command->info('✅ ' . count($sourcesLeads) . ' sources de leads créées');

        // 16. Types d'activité
        $this->command->info('📅 Création des types d\'activité...');
        $typesActivites = [];
        $activitesData = [
            ['name' => 'Appel téléphonique', 'code' => 'CALL'],
            ['name' => 'Réunion', 'code' => 'MEET'],
            ['name' => 'Email', 'code' => 'EMAIL'],
            ['name' => 'Visite client', 'code' => 'VISIT'],
            ['name' => 'Démo produit', 'code' => 'DEMO'],
            ['name' => 'Formation', 'code' => 'TRAIN'],
            ['name' => 'Présentation', 'code' => 'PRES'],
            ['name' => 'Négociation', 'code' => 'NEGO'],
            ['name' => 'Signature contrat', 'code' => 'SIGN'],
            ['name' => 'Suivi', 'code' => 'FOLLOW'],
        ];

        foreach ($activitesData as $index => $activite) {
            $typesActivites[] = DB::table('type_activites_tiers')->insertGetId([
                'code_type_activite_tiers_sys' => 'TACT' . str_pad($index + 1, 6, '0', STR_PAD_LEFT),
                'code_type_activite_tiers' => $activite['code'],
                'name' => $activite['name'],
                'slug' => strtolower(str_replace(' ', '-', $activite['name'])),
                'description' => 'Type d\'activité - ' . $activite['name'],
                'status' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $this->command->info('✅ ' . count($typesActivites) . ' types d\'activité créés');

        // 17. Types de note
        $this->command->info('📝 Création des types de note...');
        $typesNotes = [];
        $notesData = [
            ['name' => 'Note générale', 'code' => 'GEN'],
            ['name' => 'Compte rendu', 'code' => 'CR'],
            ['name' => 'Remarque importante', 'code' => 'IMP'],
            ['name' => 'Action à faire', 'code' => 'TODO'],
            ['name' => 'Information client', 'code' => 'INFO'],
            ['name' => 'Problème signalé', 'code' => 'PROB'],
            ['name' => 'Solution proposée', 'code' => 'SOL'],
            ['name' => 'Feedback', 'code' => 'FEED'],
            ['name' => 'Réclamation', 'code' => 'REC'],
            ['name' => 'Compliment', 'code' => 'COMP'],
        ];

        foreach ($notesData as $index => $note) {
            $typesNotes[] = DB::table('type_note_tiers')->insertGetId([
                'code_type_note_tiers_sys' => 'TNOTE' . str_pad($index + 1, 6, '0', STR_PAD_LEFT),
                'code_type_note_tiers' => $note['code'],
                'name' => $note['name'],
                'slug' => strtolower(str_replace(' ', '-', $note['name'])),
                'description' => 'Type de note - ' . $note['name'],
                'status' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $this->command->info('✅ ' . count($typesNotes) . ' types de note créés');

        // 18. Types de relance
        $this->command->info('🔔 Création des types de relance...');
        $typesRelances = [];
        $relancesData = [
            ['name' => 'Email', 'code' => 'EMAIL'],
            ['name' => 'Téléphone', 'code' => 'PHONE'],
            ['name' => 'SMS', 'code' => 'SMS'],
            ['name' => 'Courrier', 'code' => 'MAIL'],
            ['name' => 'WhatsApp', 'code' => 'WHATS'],
            ['name' => 'Visite', 'code' => 'VISIT'],
            ['name' => 'Rappel automatique', 'code' => 'AUTO'],
            ['name' => 'Notification', 'code' => 'NOTIF'],
            ['name' => 'Réunion', 'code' => 'MEET'],
            ['name' => 'Autre', 'code' => 'OTHER'],
        ];

        foreach ($relancesData as $index => $relance) {
            $typesRelances[] = DB::table('type_relance_tiers')->insertGetId([
                'code_type_relance_tiers_sys' => 'TREL' . str_pad($index + 1, 6, '0', STR_PAD_LEFT),
                'code_type_relance_tiers' => $relance['code'],
                'name' => $relance['name'],
                'slug' => strtolower(str_replace(' ', '-', $relance['name'])),
                'description' => 'Type de relance - ' . $relance['name'],
                'status' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $this->command->info('✅ ' . count($typesRelances) . ' types de relance créés');

        // 19. Objets de relance
        $this->command->info('📋 Création des objets de relance...');
        $objetsRelances = [];
        $objetsData = [
            ['name' => 'Suivi de devis', 'description' => 'Relance pour le suivi d\'un devis envoyé'],
            ['name' => 'Facture impayée', 'description' => 'Relance de paiement pour facture échue'],
            ['name' => 'Renouvellement contrat', 'description' => 'Relance pour renouvellement de contrat'],
            ['name' => 'Rendez-vous confirmé', 'description' => 'Confirmation de rendez-vous'],
            ['name' => 'Information produit', 'description' => 'Partage d\'informations sur un produit'],
            ['name' => 'Satisfaction client', 'description' => 'Enquête de satisfaction'],
            ['name' => 'Nouvelle offre', 'description' => 'Présentation d\'une nouvelle offre commerciale'],
            ['name' => 'Mise à jour dossier', 'description' => 'Demande de mise à jour des informations'],
            ['name' => 'Réactivation compte', 'description' => 'Tentative de réactivation d\'un compte inactif'],
            ['name' => 'Relance générale', 'description' => 'Relance sans objet spécifique'],
        ];

        foreach ($objetsData as $objet) {
            $objetsRelances[] = DB::table('objet_relances')->insertGetId([
                'name' => $objet['name'],
                'description' => $objet['description'],
                'actif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $this->command->info('✅ ' . count($objetsRelances) . ' objets de relance créés');

        // 20. Raisons de perte
        $this->command->info('❌ Création des raisons de perte...');
        $raisonsPertes = [];
        $pertesData = [
            ['name' => 'Prix trop élevé', 'description' => 'Le prospect trouve nos tarifs trop élevés'],
            ['name' => 'Concurrent choisi', 'description' => 'Le prospect a choisi un concurrent'],
            ['name' => 'Budget insuffisant', 'description' => 'Le prospect n\'a pas le budget nécessaire'],
            ['name' => 'Délai trop long', 'description' => 'Nos délais de livraison sont trop longs'],
            ['name' => 'Produit inadapté', 'description' => 'Notre offre ne correspond pas aux besoins'],
            ['name' => 'Projet annulé', 'description' => 'Le projet du prospect a été annulé'],
            ['name' => 'Mauvaise expérience passée', 'description' => 'Retour d\'expérience négatif antérieur'],
            ['name' => 'Manque de confiance', 'description' => 'Le prospect n\'a pas confiance'],
            ['name' => 'Contact perdu', 'description' => 'Impossible de recontacter le prospect'],
            ['name' => 'Autre raison', 'description' => 'Autre raison non spécifiée'],
        ];

        foreach ($pertesData as $perte) {
            $raisonsPertes[] = DB::table('raison_perte')->insertGetId([
                'name' => $perte['name'],
                'description' => $perte['description'],
                'actif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $this->command->info('✅ ' . count($raisonsPertes) . ' raisons de perte créées');

        // 21. Raisons de gain
        $this->command->info('✅ Création des raisons de gain...');
        $raisonsGains = [];
        $gainsData = [
            ['name' => 'Meilleur prix', 'description' => 'Notre offre était la plus compétitive'],
            ['name' => 'Qualité produit', 'description' => 'Qualité supérieure de nos produits'],
            ['name' => 'Service client', 'description' => 'Excellence du service client'],
            ['name' => 'Délai de livraison', 'description' => 'Délais de livraison plus courts'],
            ['name' => 'Recommandation', 'description' => 'Client recommandé par un tiers'],
            ['name' => 'Expérience positive passée', 'description' => 'Bonne expérience antérieure'],
            ['name' => 'Innovation', 'description' => 'Solution innovante proposée'],
            ['name' => 'Proximité géographique', 'description' => 'Proximité avec le client'],
            ['name' => 'Offre personnalisée', 'description' => 'Solution sur mesure adaptée'],
            ['name' => 'Relation de confiance', 'description' => 'Confiance établie avec le client'],
        ];

        foreach ($gainsData as $gain) {
            $raisonsGains[] = DB::table('raison_gagne')->insertGetId([
                'name' => $gain['name'],
                'description' => $gain['description'],
                'actif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $this->command->info('✅ ' . count($raisonsGains) . ' raisons de gain créées');

        // 22. Génération des Leads
        $this->command->info('👥 Création des leads...');
        $leadsCrees = [];
        $faker = \Faker\Factory::create('fr_FR');
        $types = ['Particulier', 'Entreprise', 'Organisation'];
        $etats = ['NOUVEAU', 'QUALIFIE', 'PROPOSITION', 'GAGNE', 'PERDU', 'STANDBY'];
        $interets = ['FAIBLE', 'MOYEN', 'ELEVE'];
        $tailles = ['1-5', '6-10', '11-20', '20-50', '51-100', '101 +'];

        // Distribution pondérée réaliste des états de leads
        $etatsLeadPonderes = array_merge(
            array_fill(0, 15, 'NOUVEAU'),      // 15% — entrants récents
            array_fill(0, 20, 'QUALIFIE'),     // 20% — en cours de qualification
            array_fill(0, 20, 'PROPOSITION'),  // 20% — proposition envoyée
            array_fill(0, 25, 'GAGNE'),        // 25% — deals signés
            array_fill(0, 15, 'PERDU'),        // 15% — perdus face à la concurrence
            array_fill(0, 5,  'STANDBY')       // 5%  — en attente
        );

        // Helper : 60% des dates en 2025 (janv–déc), 40% en 2026 (janv–mars)
        $genererDate = function() use ($faker): Carbon {
            if ($faker->boolean(60)) {
                // 2025 — répartition sur les 12 mois
                return Carbon::create(2025, 1, 1)
                    ->addDays($faker->numberBetween(0, 364));
            } else {
                // 2026 — janv à fin mars
                return Carbon::create(2026, 1, 1)
                    ->addDays($faker->numberBetween(0, 89));
            }
        };

        for ($i = 0; $i < $maxLeads; $i++) {
            $type = $faker->randomElement($types);
            $etatLead = $faker->randomElement($etatsLeadPonderes);
            $interet = $faker->randomElement($interets);
            // 60% en 2025 (12 mois) — 40% en 2026 (janv–mars)
            $createdAt = $genererDate();
            
            $dateQualifie = null;
            $dateProposition = null;
            $dateGagne = null;
            $datePerdu = null;
            $dateStandby = null;
            
            if (in_array($etatLead, ['QUALIFIE', 'PROPOSITION', 'GAGNE', 'PERDU', 'STANDBY'])) {
                $dateQualifie = $createdAt->copy()->addDays($faker->numberBetween(1, 5));
            }
            if (in_array($etatLead, ['PROPOSITION', 'GAGNE', 'PERDU'])) {
                $dateProposition = $dateQualifie ? $dateQualifie->copy()->addDays($faker->numberBetween(1, 10)) : null;
            }
            if ($etatLead === 'GAGNE') {
                $dateGagne = $dateProposition ? $dateProposition->copy()->addDays($faker->numberBetween(1, 15)) : null;
            }
            if ($etatLead === 'PERDU') {
                $datePerdu = $dateProposition ? $dateProposition->copy()->addDays($faker->numberBetween(1, 15)) : null;
            }
            if ($etatLead === 'STANDBY') {
                $dateStandby = $dateQualifie ? $dateQualifie->copy()->addDays($faker->numberBetween(1, 10)) : null;
            }

            $email = 'demo_lead_' . ($i + 1) . '_' . $faker->unique()->numberBetween(10000, 99999) . '@example.com';
            
            $leadId = DB::table('leads')->insertGetId([
                'code_lead_sys' => 'LED' . str_pad($i + 1, 10, '0', STR_PAD_LEFT),
                'nom_complet' => $type === 'Particulier' ? $faker->name() : null,
                'entreprise' => $type !== 'Particulier' ? $faker->company() : null,
                'email' => $email,
                'telephone' => $faker->phoneNumber(),
                'fonction' => $faker->jobTitle(),
                'source_leads_id' => !empty($sourcesLeads) ? $faker->randomElement($sourcesLeads) : null,
                'secteur_activite_id' => !empty($secteursActivites) ? $faker->randomElement($secteursActivites) : null,
                'ville_id' => !empty($villesCrees) ? $faker->randomElement($villesCrees) : null,
                'type' => $type,
                'taille' => $type !== 'Particulier' ? $faker->randomElement($tailles) : null,
                'interet' => $interet,
                'etat_lead' => $etatLead,
                'score' => $faker->numberBetween(0, 100),
                'assujeti_tva' => $type !== 'Particulier' ? $faker->boolean(60) : false,
                'tva_affiche_facture' => $type !== 'Particulier' ? $faker->boolean(60) : false,
                'budget_estimatif' => $faker->numberBetween(10000, 500000),
                'budget_valide' => $etatLead === 'GAGNE' ? $faker->numberBetween(10000, 500000) : null,
                'raison_perte_id' => $etatLead === 'PERDU' && !empty($raisonsPertes) ? $faker->randomElement($raisonsPertes) : null,
                'raison_gagne_id' => $etatLead === 'GAGNE' && !empty($raisonsGains) ? $faker->randomElement($raisonsGains) : null,
                'date_qualifie' => $dateQualifie,
                'date_proposition' => $dateProposition,
                'date_gagne' => $dateGagne,
                'date_perdu' => $datePerdu,
                'date_standby' => $dateStandby,
                'date_derniere_interaction' => $createdAt->copy()->addDays($faker->numberBetween(0, 30)),
                'nombre_relance_planifie' => $faker->numberBetween(0, 10),
                'nombre_relance_realise' => $faker->numberBetween(0, 8),
                'nombre_activite_planifie' => $faker->numberBetween(0, 15),
                'nombre_activite_realise' => $faker->numberBetween(0, 12),
                'nombre_proposition_effectuee' => $faker->numberBetween(0, 5),
                'note_interne' => $faker->sentence(),
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            $leadsCrees[] = $leadId;
        }
        $this->command->info('✅ ' . count($leadsCrees) . ' leads créés');

        // 22.2. Création des tiers (clients) depuis les leads gagnés
        $this->command->info('🏢 Création des tiers (clients) depuis les leads gagnés...');
        $tiersCrees = []; // map: lead_id => tiers_id
        $tiersDemoCount = 0;
        $gaigneLeads = DB::table('leads')->whereIn('id', $leadsCrees)->where('etat_lead', 'GAGNE')->get();
        foreach ($gaigneLeads as $idx => $lead) {
            $codePostal = str_pad($faker->numberBetween(10000, 99999), 5, '0', STR_PAD_LEFT);
            $tiersId = DB::table('tiers')->insertGetId([
                'code_tiers'          => 'CLI-DEMO-' . str_pad($idx + 1, 5, '0', STR_PAD_LEFT),
                'type'                => 'CLIENT',
                'type_tiers'          => 'CLIENT',
                'type_personne'       => in_array($lead->type, ['Particulier', 'Entreprise', 'Organisation']) ? $lead->type : 'Entreprise',
                'raison_sociale'      => $lead->entreprise ?? $lead->nom_complet ?? ('Client Démo ' . ($idx + 1)),
                'nom'                 => $lead->type === 'Particulier' ? $faker->lastName() : null,
                'prenom'              => $lead->type === 'Particulier' ? $faker->firstName() : null,
                'adresse'             => $faker->streetAddress(),
                'ville_id'            => $lead->ville_id,
                'source_leads_id'     => $lead->source_leads_id,
                'secteur_activite_id' => $lead->secteur_activite_id,
                'code_postal'         => $codePostal,
                'telephone'           => $lead->telephone,
                'email'               => $lead->email,
                'taille'              => $lead->taille,
                'actif'               => true,
                'date_premier_contact' => $lead->created_at,
                'created_by'          => $userId,
                'created_at'          => $lead->created_at,
                'updated_at'          => $lead->updated_at,
            ]);
            $tiersCrees[$lead->id] = $tiersId;
            $tiersDemoCount++;
        }
        $this->command->info('✅ ' . $tiersDemoCount . ' tiers (clients) créés depuis les leads gagnés');

        // 22.5. Génération des Catégories d'Opportunité
        $this->command->info('🏷️  Création des catégories d\'opportunité...');
        $categoriesOpportunite = [];
        $nomsCategories = [
            'Nouveau client',
            'Upsell',
            'Renouvellement',
            'Cross-sell',
            'Partenaire stratégique',
            'Projet pilote',
            'Extension de contrat',
            'Migration',
            'Formation',
            'Support technique'
        ];
        
        foreach ($nomsCategories as $nom) {
            $categorie = CategorieOpportunite::create([
                'name' => $nom,
                'description' => $faker->optional()->sentence(),
                'actif' => true,
            ]);
            $categoriesOpportunite[] = $categorie->id;
        }
        $this->command->info('✅ ' . count($categoriesOpportunite) . ' catégories d\'opportunité créées');

        // 23. Génération des Opportunités
        $this->command->info('🎯 Création des opportunités...');
        $opportunitesCrees = [];
        $etapesPipeline = ['QUALIFIE', 'PROPOSITION', 'GAGNE', 'PERDU', 'STANDBY'];
        $priorites = ['Critique', 'Haute', 'Moyenne', 'Basse'];
        $year = now()->year;

        // Garantir au moins une opportunité par lead, puis distribuer le reste aléatoirement
        $leadsPool = $leadsCrees; // un exemplaire de chaque lead
        $extras = max(0, $maxOpportunites - count($leadsCrees));
        for ($r = 0; $r < $extras; $r++) {
            $leadsPool[] = $faker->randomElement($leadsCrees);
        }
        shuffle($leadsPool);

        for ($i = 0; $i < $maxOpportunites; $i++) {
            $leadId = $leadsPool[$i] ?? ($faker->randomElement($leadsCrees));
            $etapePipeline = $faker->randomElement($etapesPipeline);
            $categorieOppId = !empty($categoriesOpportunite) ? $faker->randomElement($categoriesOpportunite) : null;

            $probabilite = match($etapePipeline) {
                'QUALIFIE' => 25,
                'PROPOSITION' => 50,
                'GAGNE' => 100,
                'PERDU' => 0,
                'STANDBY' => $faker->numberBetween(25, 50),
                default => 25
            };

            // 60% en 2025 (12 mois) — 40% en 2026 (janv–mars)
            $dateCreation = $genererDate();
            $joursAvantCloturePrevue = $faker->numberBetween(30, 180);
            $dateCloturePrevue = $dateCreation->copy()->addDays($joursAvantCloturePrevue);
            
            $dateClotureReelle = null;
            if (in_array($etapePipeline, ['GAGNE', 'PERDU'])) {
                $joursApresCreation = $faker->numberBetween(1, 180);
                $dateClotureReelle = $dateCreation->copy()->addDays($joursApresCreation);
            }

            $lead = $leadId ? DB::table('leads')->find($leadId) : null;
            $budgetEstimatif = $lead ? ($lead->budget_estimatif ?? $faker->numberBetween(10000, 500000)) : $faker->numberBetween(10000, 500000);
            
            $codeOpportunite = "OPP-{$year}-" . str_pad($i + 1, 5, '0', STR_PAD_LEFT);
            
            $opportuniteId = DB::table('opportunites')->insertGetId([
                'code_opportunite' => $codeOpportunite,
                'nom_opportunite' => "Opportunité - " . ($lead ? ($lead->entreprise ?? $lead->nom_complet) : $faker->company()),
                'lead_id' => $leadId,
                'tiers_id' => ($etapePipeline === 'GAGNE' && $leadId && isset($tiersCrees[$leadId])) ? $tiersCrees[$leadId] : null,
                'categorie_opportunite_id' => $categorieOppId,
                'date_creation' => $dateCreation->format('Y-m-d H:i:s'),
                'date_cloture_prevue' => $dateCloturePrevue->format('Y-m-d'),
                'date_cloture_reelle' => $dateClotureReelle ? $dateClotureReelle->format('Y-m-d') : null,
                'etape_pipeline' => $etapePipeline,
                'probabilite' => $probabilite,
                'budget_estimatif' => $budgetEstimatif,
                'budget_final' => $etapePipeline === 'GAGNE' ? ($lead ? ($lead->budget_valide ?? $budgetEstimatif) : $budgetEstimatif) : null,
                'raison_perte_id' => $etapePipeline === 'PERDU' && !empty($raisonsPertes) ? $faker->randomElement($raisonsPertes) : null,
                'priorite' => $faker->randomElement($priorites),
                'score_priorite' => $faker->numberBetween(0, 100),
                'description' => $faker->optional()->paragraph(),
                'created_at' => $dateCreation,
                'updated_at' => $dateCreation,
            ]);
            
            $opportunitesCrees[] = $opportuniteId;
        }
        $this->command->info('✅ ' . count($opportunitesCrees) . ' opportunités créées');

        // 24. Génération des Propositions Commerciales
        $this->command->info('📄 Création des propositions commerciales...');
        $propositionsCrees = [];
        
        // Récupérer les prestations disponibles
        $prestationsDisponibles = DB::table('prestations')->where('is_active', true)->pluck('id')->toArray();
        if (empty($prestationsDisponibles)) {
            $prestationsDisponibles = $prestations;
        }

        // Récupérer les modes de règlement si disponibles
        $modesReglement = [];
        if (Schema::hasTable('modes_reglement')) {
            $modesReglement = DB::table('modes_reglement')->where('status', 'actif')->pluck('id')->toArray();
        }

        for ($i = 0; $i < $maxFactures; $i++) {
            if ($i > 0 && $maxFactures > 100 && $i % 500 === 0) {
                $this->command->info('   ... ' . $i . ' propositions créées');
            }
            // Sélectionner une opportunité aléatoire
            $opportuniteId = !empty($opportunitesCrees) ? $faker->randomElement($opportunitesCrees) : null;
            $opportunite = $opportuniteId ? DB::table('opportunites')->find($opportuniteId) : null;
            $leadId = $opportunite ? $opportunite->lead_id : null;
            
            // Créer la facture pro-forma
            $dateProposition = Carbon::now()->subDays($faker->numberBetween(1, 30));
            $montantTotal = 0;
            
            $factureId = DB::table('factures')->insertGetId([
                'opportunite_id' => $opportuniteId,
                'lead_id' => $leadId,
                'tiers_id' => $opportunite && !empty($opportunite->tiers_id) ? $opportunite->tiers_id : null,
                'type' => 'proforma',
                'etat_validation_interne' => 'brouillon',
                'taux_applicable' => 'standard',
                'date_proposition' => $dateProposition->format('Y-m-d'),
                'duree_validite' => $faker->numberBetween(15, 60),
                'mode_reglement_id' => !empty($modesReglement) ? $faker->randomElement($modesReglement) : null,
                'date_expedition' => $faker->boolean(50) ? Carbon::parse($faker->dateTimeBetween($dateProposition, '+30 days'))->format('Y-m-d') : null,
                'date_livraison' => $faker->boolean(50) ? Carbon::parse($faker->dateTimeBetween($dateProposition, '+60 days'))->format('Y-m-d') : null,
                'taux_assurance' => $faker->numberBetween(0, 20),
                'montant_reduction' => $faker->numberBetween(0, 50000),
                'note_public' => $faker->optional()->sentence(),
                'note_privee' => $faker->optional()->sentence(),
                'titre' => 'Proposition commerciale - ' . ($opportunite ? $opportunite->nom_opportunite : 'Démo ' . ($i + 1)),
                'montant_total' => 0, // Sera calculé après
                'montant_a_payer' => 0,
                'montant_paye' => 0,
                'montant_restant' => 0,
                'part_assureur' => 0,
                'part_client' => 0,
                'created_by' => $userId,
                'created_at' => $dateProposition,
                'updated_at' => $dateProposition,
            ]);

            // Ajouter 1 à 5 prestations par proposition
            $nbPrestations = $faker->numberBetween(1, 5);
            for ($j = 0; $j < $nbPrestations; $j++) {
                $prestationId = !empty($prestationsDisponibles) ? $faker->randomElement($prestationsDisponibles) : null;
                if (!$prestationId) continue;
                
                $quantity = $faker->numberBetween(1, 10);
                $montantPrestation = $faker->numberBetween(5000, 100000);
                $montantTotal += $montantPrestation * $quantity;
                
                DB::table('facture_prestations')->insert([
                    'facture_id' => $factureId,
                    'prestation_id' => $prestationId,
                    'quantity' => $quantity,
                    'montant_prestation' => $montantPrestation,
                    'taux_applicable' => null,
                    'contenu' => $faker->optional()->sentence(),
                    'created_by' => $userId,
                    'created_at' => $dateProposition,
                    'updated_at' => $dateProposition,
                ]);
            }

            // Mettre à jour les montants de la facture
            $montantReduction = DB::table('factures')->where('id', $factureId)->value('montant_reduction') ?? 0;
            $montantAPayer = $montantTotal - $montantReduction;
            
            DB::table('factures')->where('id', $factureId)->update([
                'montant_total' => $montantTotal,
                'montant_a_payer' => $montantAPayer,
                'montant_restant' => $montantAPayer,
                'part_client' => $montantAPayer
            ]);

            $propositionsCrees[] = $factureId;
        }
        $this->command->info('✅ ' . count($propositionsCrees) . ' propositions commerciales créées');

        // 25. Génération des Notes pour les Leads
        $this->command->info('📝 Création des notes pour les leads...');
        $notesCrees = 0;
        $titresNotes = [
            'Premier contact établi',
            'Intérêt confirmé',
            'Besoin de suivi',
            'Rendez-vous planifié',
            'Devis envoyé',
            'Feedback positif',
            'Points à clarifier',
            'Réunion productive',
            'Informations complémentaires demandées',
            'Client très intéressé',
        ];
        $contenusNotes = [
            'Contact téléphonique très positif. Client intéressé par notre offre.',
            'Email de confirmation envoyé. En attente de retour.',
            'Réunion productive. Besoins bien identifiés.',
            'Client demande des informations complémentaires sur les tarifs.',
            'Présentation effectuée avec succès. Client satisfait.',
            'Échange constructif avec le prospect. Prochaine étape planifiée.',
            'Le client souhaite réfléchir avant de prendre une décision.',
            'Bonne réception de notre proposition. Retour attendu sous peu.',
        ];

        foreach ($leadsCrees as $leadId) {
            $nombreNotes = $faker->numberBetween(1, 4);
            for ($i = 0; $i < $nombreNotes; $i++) {
                DB::table('notes')->insert([
                    'titre' => $faker->randomElement($titresNotes),
                    'contenu' => $faker->randomElement($contenusNotes),
                    'lead_id' => $leadId,
                    'tiers_id' => null,
                    'opportunite_id' => null,
                    'created_by' => $userId,
                    'created_at' => Carbon::now()->subDays($faker->numberBetween(1, 30)),
                    'updated_at' => Carbon::now()->subDays($faker->numberBetween(1, 30)),
                ]);
                $notesCrees++;
            }
        }
        $this->command->info('✅ ' . $notesCrees . ' notes créées');

        // 26. Génération des Contacts pour les Leads
        $this->command->info('👤 Création des contacts pour les leads...');
        $contactsCrees = 0;
        $prenoms = ['Jean', 'Marie', 'Pierre', 'Sophie', 'Luc', 'Emma', 'Thomas', 'Julie', 'Paul', 'Claire', 'Marc', 'Anne'];
        $noms = ['Dupont', 'Martin', 'Bernard', 'Dubois', 'Thomas', 'Robert', 'Petit', 'Durand', 'Leroy', 'Moreau'];
        $fonctions = ['Directeur Commercial', 'Responsable Achats', 'Chef de Projet', 'Directeur Technique', 'Responsable Marketing', 'Directeur Général'];

        foreach ($leadsCrees as $leadId) {
            $nombreContacts = $faker->numberBetween(1, 3);
            for ($i = 0; $i < $nombreContacts; $i++) {
                $prenom = $faker->randomElement($prenoms);
                $nom = $faker->randomElement($noms);
                DB::table('lead_contacts')->insert([
                    'lead_id' => $leadId,
                    'nom' => $nom,
                    'prenom' => $prenom,
                    'email' => strtolower($prenom . '.' . $nom . '@contact-lead' . $leadId . '.com'),
                    'telephone' => '+33' . $faker->numberBetween(600000000, 699999999),
                    'fonction' => $faker->randomElement($fonctions),
                    'principal' => $i === 0, // Premier contact = principal
                    'created_by' => $userId,
                    'created_at' => Carbon::now()->subDays($faker->numberBetween(1, 30)),
                    'updated_at' => Carbon::now()->subDays($faker->numberBetween(1, 30)),
                ]);
                $contactsCrees++;
            }
        }
        $this->command->info('✅ ' . $contactsCrees . ' contacts créés');

        // 27. Génération des Activités CRM pour les Leads
        $this->command->info('📅 Création des activités CRM pour les leads...');
        $activitesCrees = 0;
        $statutsActivites = ['PLANIFIE', 'EN_COURS', 'TERMINE', 'ANNULE'];
        $prioritesActivites = ['BASSE', 'NORMALE', 'HAUTE', 'URGENTE'];
        $lieux = ['Bureau client', 'Nos locaux', 'Visioconférence', 'Téléphone', 'En ligne'];

        foreach ($leadsCrees as $leadId) {
            $nombreActivites = $faker->numberBetween(1, 3);
            for ($i = 0; $i < $nombreActivites; $i++) {
                $dateDebut = Carbon::now()->addDays($faker->numberBetween(-15, 15))->setTime($faker->numberBetween(8, 17), 0);
                $dateFin = $dateDebut->copy()->addHours($faker->numberBetween(1, 3));
                $statut = $faker->randomElement($statutsActivites);

                DB::table('activite_crm')->insert([
                    'lead_id' => $leadId,
                    'tiers_id' => null,
                    'opportunite_id' => null,
                    'type_activites_tiers_id' => !empty($typesActivites) ? $faker->randomElement($typesActivites) : null,
                    'titre' => 'Activité commerciale - Lead #' . $leadId,
                    'description' => 'Activité planifiée dans le cadre du suivi commercial',
                    'statut' => $statut,
                    'priorite' => $faker->randomElement($prioritesActivites),
                    'date_debut' => $dateDebut,
                    'date_fin' => $statut === 'TERMINE' ? $dateFin : null,
                    'date_echeance' => $dateDebut->copy()->addDays(1),
                    'lieu' => $faker->randomElement($lieux),
                    'created_by' => $userId,
                    'created_at' => Carbon::now()->subDays($faker->numberBetween(1, 30)),
                    'updated_at' => Carbon::now()->subDays($faker->numberBetween(1, 30)),
                ]);
                $activitesCrees++;
            }
        }
        $this->command->info('✅ ' . $activitesCrees . ' activités CRM créées');

        // 28. Génération des Relances pour les Leads
        $this->command->info('🔔 Création des relances pour les leads...');
        $relancesCrees = 0;
        $prioritesRelances = ['BASSE', 'NORMALE', 'HAUTE', 'URGENTE'];
        $statutsRelances = ['PLANIFIE', 'REALISE', 'REPORTE', 'ANNULE'];
        $canaux = ['TEL', 'EMAIL', 'SMS', 'COURRIER', 'VISITE'];

        foreach ($leadsCrees as $leadId) {
            $nombreRelances = $faker->numberBetween(1, 2);
            for ($i = 0; $i < $nombreRelances; $i++) {
                $datePrevue = Carbon::now()->addDays($faker->numberBetween(-10, 20));
                $statut = $faker->randomElement($statutsRelances);

                DB::table('suivi_relances_tiers')->insert([
                    'tiers_id' => null, // Peut être null si lié à un lead
                    'lead_id' => $leadId,
                    'opportunite_id' => null,
                    'objet_relance_id' => !empty($objetsRelances) ? $faker->randomElement($objetsRelances) : null,
                    'priorite' => $faker->randomElement($prioritesRelances),
                    'statut' => $statut,
                    'date_prevue' => $datePrevue,
                    'date_realisee' => $statut === 'REALISE' ? $datePrevue : null,
                    'prochaine_relance' => $statut === 'REALISE' ? $datePrevue->copy()->addDays(7) : null,
                    'canal_communication' => $faker->randomElement($canaux),
                    'contenu_echange' => $faker->optional()->sentence(),
                    'resultat_obtenu' => $statut === 'REALISE' ? $faker->optional()->sentence() : null,
                    'actions_suivre' => $faker->optional()->sentence(),
                    'created_by' => $userId,
                    'created_at' => Carbon::now()->subDays($faker->numberBetween(1, 30)),
                    'updated_at' => Carbon::now()->subDays($faker->numberBetween(1, 30)),
                ]);
                $relancesCrees++;
            }
        }
        $this->command->info('✅ ' . $relancesCrees . ' relances créées');

        // 29. Configuration Email
        $this->command->info('📧 Création de la configuration email...');
        try {
            $emailConfigSeeder = new EmailConfigurationSeeder();
            $emailConfigSeeder->setCommand($this->command);
            $emailConfigSeeder->run();
        } catch (\Exception $e) {
            $this->command->warn('⚠️  Erreur lors de la création de la configuration email : ' . $e->getMessage());
        }

        // 30. Modèles de Facture
        $this->command->info('📄 Création des modèles de facture...');
        try {
            $modeleFactureSeeder = new ModeleFactureSeeder();
            $modeleFactureSeeder->setCommand($this->command);
            $modeleFactureSeeder->run();
        } catch (\Exception $e) {
            $this->command->warn('⚠️  Erreur lors de la création des modèles de facture : ' . $e->getMessage());
        }

        $this->command->info('');
        $this->command->info('🎉 ============================================');
        $this->command->info('🎉 SEEDING TERMINÉ AVEC SUCCÈS !');
        $this->command->info('🎉 ============================================');
        $this->command->info('');
        $this->command->info('📊 Résumé des données créées :');
        $this->command->info('   • 6 devises (XAF, USD, EUR, GBP, CHF, CAD)');
        $this->command->info('   • ' . count($paysCrees) . ' pays');
        $this->command->info('   • ' . count($villesCrees) . ' villes');
        $this->command->info('   • ' . $nombreCategories . ' catégories plan comptable');
        $this->command->info('   • ' . $nombreComptes . ' comptes du plan comptable OHADA (Classes 1 à 8)');
        $this->command->info('   • ' . count($typesTaxes) . ' types de taxe');
        $this->command->info('   • ' . (count($entreprises) * 3) . ' taxes');
        $this->command->info('   • ' . count($entreprises) . ' entreprises');
        $this->command->info('   • ' . count($articlesData) . ' articles');
        $this->command->info('   • ' . count($servicesData) . ' services');
        $this->command->info('   • ' . count($tarifications) . ' tarifications');
        $this->command->info('   • ' . count($sourcesLeads) . ' sources de leads');
        $this->command->info('   • ' . count($typesActivites) . ' types d\'activité');
        $this->command->info('   • ' . count($typesNotes) . ' types de note');
        $this->command->info('   • ' . count($typesRelances) . ' types de relance');
        $this->command->info('   • ' . count($objetsRelances) . ' objets de relance');
        $this->command->info('   • ' . count($raisonsPertes) . ' raisons de perte');
        $this->command->info('   • ' . count($raisonsGains) . ' raisons de gain');
        $this->command->info('   • ' . count($leadsCrees) . ' leads');
        $this->command->info('   • ' . count($opportunitesCrees) . ' opportunités');
        $this->command->info('   • ' . count($propositionsCrees) . ' propositions commerciales');
        $this->command->info('   • ' . $notesCrees . ' notes pour les leads');
        $this->command->info('   • ' . $contactsCrees . ' contacts pour les leads');
        $this->command->info('   • ' . $activitesCrees . ' activités CRM pour les leads');
        $this->command->info('   • ' . $relancesCrees . ' relances pour les leads');
        $this->command->info('   • 1 configuration email');
        $this->command->info('   • 2 modèles de facture (Classique et Moderne)');
        $this->command->info('   â€¢ 3 comptes de dÃ©monstration garantis (mot de passe : password)');
        $this->command->info('      - System / password');
        $this->command->info('      - Commercial / password');
        $this->command->info('      - Admin-Entreprise / password');
        $this->command->info('');
    }

    private function ensureDemoAccessUsers(): array
    {
        $this->ensureDemoModulesAndPermissions();

        $definitions = [
            'System' => [
                'role' => ['name' => 'System', 'description' => 'Administrateur Systeme', 'code_role_sys' => 'SYS-ADM'],
                'user' => ['username' => 'System', 'email' => 'system@demo.local'],
                'personne' => ['nom' => 'Martin', 'prenom' => 'Pierre', 'sexe' => 'M'],
            ],
            'Commercial' => [
                'role' => ['name' => 'Commercial', 'description' => 'Responsable Commercial', 'code_role_sys' => 'COM-RES'],
                'user' => ['username' => 'Commercial', 'email' => 'commercial@demo.local'],
                'personne' => ['nom' => 'Dupont', 'prenom' => 'Jean', 'sexe' => 'M'],
            ],
            'Admin-Entreprise' => [
                'role' => ['name' => 'Admin-Entreprise', 'description' => 'Administrateur Entreprise', 'code_role_sys' => 'ADM-ENT'],
                'user' => ['username' => 'Admin-Entreprise', 'email' => 'admin-entreprise@demo.local'],
                'personne' => ['nom' => 'Bernard', 'prenom' => 'Marie', 'sexe' => 'F'],
            ],
        ];

        $createdUsers = [];

        foreach ($definitions as $label => $definition) {
            $roleId = $this->ensureDemoRole($definition['role']);
            $agentId = $this->ensureDemoAgent($definition['personne'], $definition['user']['email']);
            $userId = $this->ensureDemoUser($definition['user'], $agentId);
            $this->assignDemoPermissionsToRole($definition['role']['code_role_sys'], $roleId);
            $this->ensureUserRole($userId, $roleId);

            $createdUsers[$label] = [
                'user_id' => $userId,
                'role_id' => $roleId,
                'username' => $definition['user']['username'],
                'email' => $definition['user']['email'],
            ];
        }

        $this->command->info('âœ… Comptes de dÃ©monstration garantis : System, Commercial, Admin-Entreprise');

        return $createdUsers;
    }

    private function ensureDemoModulesAndPermissions(): void
    {
        if (!DB::table('modules')->exists()) {
            (new \Asnec\Referentiels\database\seeders\ModuleSeeder())->run();
            $this->command->info('âœ… Modules de base crÃ©Ã©s');
        }

        if (!DB::table('permissions')->exists()) {
            (new \Asnec\Referentiels\database\seeders\PermissionSeeder())->run();
            $this->command->info('âœ… Permissions de base crÃ©Ã©es');
        }
    }

    private function ensureDemoRole(array $roleData): int
    {
        $existingRole = DB::table('roles')
            ->where('code_role_sys', $roleData['code_role_sys'])
            ->first();

        if ($existingRole) {
            return $existingRole->id;
        }

        return DB::table('roles')->insertGetId([
            'name' => $roleData['name'],
            'description' => $roleData['description'],
            'code_role_sys' => $roleData['code_role_sys'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function ensureDemoAgent(array $personneData, string $email): int
    {
        $existingPersonne = DB::table('personnes')
            ->where('nom', $personneData['nom'])
            ->where('prenom', $personneData['prenom'])
            ->first();

        if ($existingPersonne) {
            $existingAgent = DB::table('agents')->where('personne_id', $existingPersonne->id)->first();
            if ($existingAgent) {
                return $existingAgent->id;
            }

            return DB::table('agents')->insertGetId([
                'personne_id' => $existingPersonne->id,
                'email' => $email,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $personneId = DB::table('personnes')->insertGetId([
            'nom' => $personneData['nom'],
            'prenom' => $personneData['prenom'],
            'sexe' => $personneData['sexe'],
            'date_naissance' => '1990-01-01',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return DB::table('agents')->insertGetId([
            'personne_id' => $personneId,
            'email' => $email,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function ensureDemoUser(array $userData, int $agentId): int
    {
        $existingUser = DB::table('users')
            ->where('email', $userData['email'])
            ->first();

        if ($existingUser) {
            if ((int) ($existingUser->agent_id ?? 0) !== $agentId) {
                DB::table('users')->where('id', $existingUser->id)->update([
                    'agent_id' => $agentId,
                    'updated_at' => now(),
                ]);
            }

            return $existingUser->id;
        }

        return DB::table('users')->insertGetId([
            'username' => $userData['username'],
            'email' => $userData['email'],
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'agent_id' => $agentId,
            'remember_token' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function ensureUserRole(int $userId, int $roleId): void
    {
        $exists = DB::table('user_role')
            ->where('user_id', $userId)
            ->where('role_id', $roleId)
            ->exists();

        if ($exists) {
            return;
        }

        DB::table('user_role')->insert([
            'user_id' => $userId,
            'role_id' => $roleId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function assignDemoPermissionsToRole(string $roleCode, int $roleId): void
    {
        $permissionIds = match ($roleCode) {
            'SYS-ADM' => DB::table('permissions')->pluck('id')->all(),
            'ADM-ENT' => DB::table('permissions')
                ->whereIn('slug', [
                    'menu-group', 'list-group', 'create-group', 'update-group', 'delete-group', 'show-group',
                    'menu-user', 'list-user', 'create-user', 'update-user', 'delete-user', 'show-user',
                    'menu-role', 'list-role', 'create-role', 'update-role', 'delete-role', 'show-role',
                    'menu-permission', 'list-permission', 'menu-admin', 'dash-sic', 'admin-system', 'admin-referentiel',
                ])->pluck('id')->all(),
            'COM-RES' => DB::table('permissions')
                ->whereIn('slug', ['menu-user', 'list-user', 'show-user', 'menu-admin', 'dash-sic'])
                ->pluck('id')->all(),
            default => [],
        };

        if (empty($permissionIds)) {
            return;
        }

        DB::table('role_permission')->where('role_id', $roleId)->delete();

        $rows = [];
        foreach ($permissionIds as $permissionId) {
            $rows[] = [
                'role_id' => $roleId,
                'permission_id' => $permissionId,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        DB::table('role_permission')->insert($rows);
    }
}
