<?php

namespace Asnec\Referentiels\Database\Seeders;

use Asnec\Referentiels\App\Models\Plainte;
use Illuminate\Database\Seeder;

class PlainteSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $plaintes = [
            // Plaintes cardiovasculaires
            ['name' => 'Douleur thoracique', 'description' => 'Douleur ou gêne dans la poitrine'],
            ['name' => 'Palpitations', 'description' => 'Sensation de battements cardiaques irréguliers ou rapides'],
            ['name' => 'Essoufflement', 'description' => 'Difficulté respiratoire ou sensation de manque d\'air'],
            ['name' => 'Œdème des jambes', 'description' => 'Gonflement des membres inférieurs'],
            ['name' => 'Syncope', 'description' => 'Perte de connaissance brutale et transitoire'],
            
            // Plaintes respiratoires
            ['name' => 'Toux', 'description' => 'Expulsion forcée et bruyante d\'air des poumons'],
            ['name' => 'Expectoration', 'description' => 'Émission de crachats ou de sécrétions bronchiques'],
            ['name' => 'Dyspnée', 'description' => 'Difficulté respiratoire subjective'],
            ['name' => 'Douleur pleurale', 'description' => 'Douleur thoracique d\'origine pleurale'],
            ['name' => 'Hémoptysie', 'description' => 'Expectoration de sang'],
            
            // Plaintes digestives
            ['name' => 'Nausées', 'description' => 'Sensation de mal de cœur avec envie de vomir'],
            ['name' => 'Vomissements', 'description' => 'Expulsion du contenu gastrique par la bouche'],
            ['name' => 'Diarrhée', 'description' => 'Émission de selles liquides fréquentes'],
            ['name' => 'Constipation', 'description' => 'Difficulté d\'évacuation des selles'],
            ['name' => 'Douleur abdominale', 'description' => 'Douleur localisée dans l\'abdomen'],
            ['name' => 'Brûlures d\'estomac', 'description' => 'Sensation de brûlure dans l\'épigastre'],
            ['name' => 'Ballonnements', 'description' => 'Sensation de distension abdominale'],
            ['name' => 'Perte d\'appétit', 'description' => 'Diminution ou absence d\'appétit'],
            
            // Plaintes neurologiques
            ['name' => 'Céphalées', 'description' => 'Douleurs de tête'],
            ['name' => 'Vertiges', 'description' => 'Sensation de rotation ou d\'instabilité'],
            ['name' => 'Troubles visuels', 'description' => 'Altération de la vision'],
            ['name' => 'Troubles de l\'équilibre', 'description' => 'Difficulté à maintenir l\'équilibre'],
            ['name' => 'Faiblesse musculaire', 'description' => 'Diminution de la force musculaire'],
            ['name' => 'Fourmillements', 'description' => 'Sensation de picotements dans les membres'],
            ['name' => 'Convulsions', 'description' => 'Contractions musculaires involontaires'],
            ['name' => 'Troubles de la mémoire', 'description' => 'Difficultés mnésiques'],
            
            // Plaintes musculo-squelettiques
            ['name' => 'Douleur articulaire', 'description' => 'Douleur au niveau des articulations'],
            ['name' => 'Douleur dorsale', 'description' => 'Douleur au niveau du dos'],
            ['name' => 'Raideur matinale', 'description' => 'Raideur des articulations au réveil'],
            ['name' => 'Gonflement articulaire', 'description' => 'Œdème au niveau des articulations'],
            ['name' => 'Limitation des mouvements', 'description' => 'Difficulté à effectuer certains mouvements'],
            ['name' => 'Douleur musculaire', 'description' => 'Douleur au niveau des muscles'],
            ['name' => 'Crampes', 'description' => 'Contractions musculaires douloureuses'],
            
            // Plaintes dermatologiques
            ['name' => 'Éruption cutanée', 'description' => 'Apparition de lésions sur la peau'],
            ['name' => 'Démangeaisons', 'description' => 'Sensation de prurit cutané'],
            ['name' => 'Rougeur cutanée', 'description' => 'Érythème de la peau'],
            ['name' => 'Sécheresse cutanée', 'description' => 'Peau sèche et rugueuse'],
            ['name' => 'Lésion cutanée', 'description' => 'Altération de la peau'],
            ['name' => 'Chute de cheveux', 'description' => 'Perte anormale de cheveux'],
            
            // Plaintes génito-urinaires
            ['name' => 'Brûlures mictionnelles', 'description' => 'Sensation de brûlure lors de la miction'],
            ['name' => 'Pollakiurie', 'description' => 'Mictions fréquentes'],
            ['name' => 'Hématurie', 'description' => 'Présence de sang dans les urines'],
            ['name' => 'Dysurie', 'description' => 'Difficulté à uriner'],
            ['name' => 'Incontinence urinaire', 'description' => 'Perte involontaire d\'urine'],
            ['name' => 'Douleur pelvienne', 'description' => 'Douleur dans la région pelvienne'],
            ['name' => 'Troubles menstruels', 'description' => 'Irrégularités du cycle menstruel'],
            
            // Plaintes ORL
            ['name' => 'Mal de gorge', 'description' => 'Douleur au niveau de la gorge'],
            ['name' => 'Écoulement nasal', 'description' => 'Rhinorrhée'],
            ['name' => 'Congestion nasale', 'description' => 'Sensation de nez bouché'],
            ['name' => 'Douleur d\'oreille', 'description' => 'Otalgie'],
            ['name' => 'Baisse d\'audition', 'description' => 'Diminution de l\'acuité auditive'],
            ['name' => 'Acouphènes', 'description' => 'Perception de bruits sans source externe'],
            ['name' => 'Enrouement', 'description' => 'Altération de la voix'],
            
            // Plaintes ophtalmologiques
            ['name' => 'Douleur oculaire', 'description' => 'Douleur au niveau des yeux'],
            ['name' => 'Rougeur oculaire', 'description' => 'Conjonctive rouge'],
            ['name' => 'Larmoiement', 'description' => 'Écoulement excessif de larmes'],
            ['name' => 'Vision floue', 'description' => 'Diminution de la netteté visuelle'],
            ['name' => 'Photophobie', 'description' => 'Sensibilité excessive à la lumière'],
            ['name' => 'Diplopie', 'description' => 'Vision double'],
            
            // Plaintes générales
            ['name' => 'Fièvre', 'description' => 'Élévation de la température corporelle'],
            ['name' => 'Frissons', 'description' => 'Tremblement involontaire avec sensation de froid'],
            ['name' => 'Fatigue', 'description' => 'Sensation d\'épuisement physique ou mental'],
            ['name' => 'Perte de poids', 'description' => 'Amaigrissement involontaire'],
            ['name' => 'Prise de poids', 'description' => 'Augmentation du poids corporel'],
            ['name' => 'Sueurs nocturnes', 'description' => 'Transpiration excessive pendant la nuit'],
            ['name' => 'Insomnie', 'description' => 'Difficulté à s\'endormir ou à maintenir le sommeil'],
            ['name' => 'Anorexie', 'description' => 'Perte d\'appétit'],
            ['name' => 'Malaise général', 'description' => 'Sensation de mal-être général'],
            
            // Plaintes pédiatriques spécifiques
            ['name' => 'Pleurs incessants', 'description' => 'Pleurs persistants chez le nourrisson'],
            ['name' => 'Refus de téter', 'description' => 'Refus d\'alimentation chez le nourrisson'],
            ['name' => 'Retard de croissance', 'description' => 'Croissance insuffisante par rapport à l\'âge'],
            ['name' => 'Troubles du sommeil', 'description' => 'Perturbation du rythme de sommeil'],
            ['name' => 'Agitation', 'description' => 'Hyperactivité ou nervosité'],
            
            // Plaintes psychiatriques
            ['name' => 'Anxiété', 'description' => 'Sentiment d\'inquiétude ou d\'appréhension'],
            ['name' => 'Dépression', 'description' => 'Humeur dépressive persistante'],
            ['name' => 'Troubles de l\'humeur', 'description' => 'Variations anormales de l\'humeur'],
            ['name' => 'Agitation psychomotrice', 'description' => 'Hyperactivité motrice et psychique'],
            ['name' => 'Troubles du comportement', 'description' => 'Comportements anormaux ou inadaptés'],
            ['name' => 'Idées délirantes', 'description' => 'Croyances erronées et inébranlables'],
            ['name' => 'Hallucinations', 'description' => 'Perceptions sans objet réel'],
        ];

        foreach ($plaintes as $plainte) {
            Plainte::updateOrCreate(
                ['name' => $plainte['name']],
                $plainte
            );
        }

        $this->command->info('✅ ' . count($plaintes) . ' plaintes créées avec succès !');
    }
}