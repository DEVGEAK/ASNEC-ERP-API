<?php

namespace Asnec\Referentiels\Database\Seeders;

use Asnec\Referentiels\App\Models\Pathologie;
use Illuminate\Database\Seeder;

class PathologieSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $pathologies = [
            // Pathologies cardiovasculaires
            ['name' => 'Hypertension artérielle', 'description' => 'Élévation persistante de la pression artérielle'],
            ['name' => 'Infarctus du myocarde', 'description' => 'Nécrose du muscle cardiaque par ischémie'],
            ['name' => 'Angine de poitrine', 'description' => 'Douleur thoracique par ischémie myocardique'],
            ['name' => 'Insuffisance cardiaque', 'description' => 'Incapacité du cœur à assurer un débit suffisant'],
            ['name' => 'Arythmie cardiaque', 'description' => 'Trouble du rythme cardiaque'],
            ['name' => 'Valvulopathie', 'description' => 'Maladie des valves cardiaques'],
            ['name' => 'Péricardite', 'description' => 'Inflammation du péricarde'],
            ['name' => 'Endocardite', 'description' => 'Inflammation de l\'endocarde'],
            ['name' => 'Cardiomyopathie', 'description' => 'Maladie du muscle cardiaque'],
            ['name' => 'Athérosclérose', 'description' => 'Durcissement des artères'],
            ['name' => 'Embolie pulmonaire', 'description' => 'Obstruction d\'une artère pulmonaire'],
            ['name' => 'Thrombose veineuse', 'description' => 'Formation d\'un caillot dans une veine'],
            
            // Pathologies respiratoires
            ['name' => 'Asthme', 'description' => 'Maladie inflammatoire chronique des voies aériennes'],
            ['name' => 'Bronchite chronique', 'description' => 'Inflammation chronique des bronches'],
            ['name' => 'Emphysème', 'description' => 'Destruction des alvéoles pulmonaires'],
            ['name' => 'Pneumonie', 'description' => 'Infection des poumons'],
            ['name' => 'Tuberculose', 'description' => 'Infection par le bacille de Koch'],
            ['name' => 'Pleurésie', 'description' => 'Inflammation de la plèvre'],
            ['name' => 'Pneumothorax', 'description' => 'Présence d\'air dans la cavité pleurale'],
            ['name' => 'Fibrose pulmonaire', 'description' => 'Cicatrisation excessive du poumon'],
            ['name' => 'Apnée du sommeil', 'description' => 'Arrêts respiratoires pendant le sommeil'],
            ['name' => 'Bronchectasie', 'description' => 'Dilatation pathologique des bronches'],
            
            // Pathologies digestives
            ['name' => 'Gastrite', 'description' => 'Inflammation de la muqueuse gastrique'],
            ['name' => 'Ulcère gastroduodénal', 'description' => 'Lésion de la muqueuse gastrique ou duodénale'],
            ['name' => 'Reflux gastro-œsophagien', 'description' => 'Remontée du contenu gastrique vers l\'œsophage'],
            ['name' => 'Maladie de Crohn', 'description' => 'Maladie inflammatoire chronique intestinale'],
            ['name' => 'Rectocolite hémorragique', 'description' => 'Inflammation chronique du côlon'],
            ['name' => 'Syndrome de l\'intestin irritable', 'description' => 'Trouble fonctionnel intestinal'],
            ['name' => 'Hépatite', 'description' => 'Inflammation du foie'],
            ['name' => 'Cirrhose', 'description' => 'Fibrose hépatique avancée'],
            ['name' => 'Pancréatite', 'description' => 'Inflammation du pancréas'],
            ['name' => 'Cholécystite', 'description' => 'Inflammation de la vésicule biliaire'],
            ['name' => 'Lithiase biliaire', 'description' => 'Formation de calculs biliaires'],
            ['name' => 'Occlusion intestinale', 'description' => 'Obstruction du tube digestif'],
            ['name' => 'Appendicite', 'description' => 'Inflammation de l\'appendice'],
            ['name' => 'Diverticulite', 'description' => 'Inflammation des diverticules'],
            ['name' => 'Hernie', 'description' => 'Sortie d\'un organe hors de sa cavité'],
            
            // Pathologies neurologiques
            ['name' => 'Accident vasculaire cérébral', 'description' => 'Lésion cérébrale d\'origine vasculaire'],
            ['name' => 'Épilepsie', 'description' => 'Maladie neurologique caractérisée par des crises'],
            ['name' => 'Maladie d\'Alzheimer', 'description' => 'Démence neurodégénérative'],
            ['name' => 'Maladie de Parkinson', 'description' => 'Maladie neurodégénérative'],
            ['name' => 'Sclérose en plaques', 'description' => 'Maladie démyélinisante'],
            ['name' => 'Migraine', 'description' => 'Céphalées récurrentes'],
            ['name' => 'Méningite', 'description' => 'Inflammation des méninges'],
            ['name' => 'Encéphalite', 'description' => 'Inflammation du cerveau'],
            ['name' => 'Neuropathie', 'description' => 'Atteinte des nerfs périphériques'],
            ['name' => 'Myasthénie', 'description' => 'Faiblesse musculaire'],
            ['name' => 'Syndrome de Guillain-Barré', 'description' => 'Polyradiculonévrite'],
            ['name' => 'Traumatisme crânien', 'description' => 'Lésion cérébrale traumatique'],
            
            // Pathologies musculo-squelettiques
            ['name' => 'Arthrose', 'description' => 'Usure du cartilage articulaire'],
            ['name' => 'Polyarthrite rhumatoïde', 'description' => 'Maladie inflammatoire articulaire'],
            ['name' => 'Spondylarthrite ankylosante', 'description' => 'Maladie inflammatoire du rachis'],
            ['name' => 'Fibromyalgie', 'description' => 'Syndrome douloureux chronique'],
            ['name' => 'Ostéoporose', 'description' => 'Fragilité osseuse'],
            ['name' => 'Fracture', 'description' => 'Rupture de continuité osseuse'],
            ['name' => 'Luxation', 'description' => 'Perte de contact articulaire'],
            ['name' => 'Entorse', 'description' => 'Lésion ligamentaire'],
            ['name' => 'Tendinite', 'description' => 'Inflammation d\'un tendon'],
            ['name' => 'Bursite', 'description' => 'Inflammation d\'une bourse séreuse'],
            ['name' => 'Hernie discale', 'description' => 'Protrusion du disque intervertébral'],
            ['name' => 'Scoliose', 'description' => 'Déformation de la colonne vertébrale'],
            ['name' => 'Lordose', 'description' => 'Courbure excessive du rachis'],
            ['name' => 'Cyphose', 'description' => 'Courbure excessive du rachis'],
            
            // Pathologies endocriniennes
            ['name' => 'Diabète type 1', 'description' => 'Diabète insulino-dépendant'],
            ['name' => 'Diabète type 2', 'description' => 'Diabète non insulino-dépendant'],
            ['name' => 'Hyperthyroïdie', 'description' => 'Hyperfonctionnement thyroïdien'],
            ['name' => 'Hypothyroïdie', 'description' => 'Hypofonctionnement thyroïdien'],
            ['name' => 'Goitre', 'description' => 'Augmentation de volume de la thyroïde'],
            ['name' => 'Maladie de Basedow', 'description' => 'Hyperthyroïdie auto-immune'],
            ['name' => 'Maladie d\'Addison', 'description' => 'Insuffisance surrénalienne'],
            ['name' => 'Syndrome de Cushing', 'description' => 'Hypercortisolisme'],
            ['name' => 'Acromégalie', 'description' => 'Excès d\'hormone de croissance'],
            ['name' => 'Nanisme', 'description' => 'Déficit en hormone de croissance'],
            
            // Pathologies génitales et urinaires
            ['name' => 'Insuffisance rénale', 'description' => 'Altération de la fonction rénale'],
            ['name' => 'Infection urinaire', 'description' => 'Infection des voies urinaires'],
            ['name' => 'Lithiase urinaire', 'description' => 'Calculs dans les voies urinaires'],
            ['name' => 'Glomérulonéphrite', 'description' => 'Inflammation des glomérules rénaux'],
            ['name' => 'Syndrome néphrotique', 'description' => 'Altération de la filtration rénale'],
            ['name' => 'Prostatite', 'description' => 'Inflammation de la prostate'],
            ['name' => 'Hypertrophie prostatique', 'description' => 'Augmentation de volume de la prostate'],
            ['name' => 'Varicocèle', 'description' => 'Dilatation des veines testiculaires'],
            ['name' => 'Hydrocèle', 'description' => 'Accumulation de liquide autour du testicule'],
            ['name' => 'Phimosis', 'description' => 'Étroitesse du prépuce'],
            ['name' => 'Balanite', 'description' => 'Inflammation du gland'],
            
            // Pathologies gynécologiques
            ['name' => 'Endométriose', 'description' => 'Présence d\'endomètre hors de l\'utérus'],
            ['name' => 'Fibrome utérin', 'description' => 'Tumeur bénigne de l\'utérus'],
            ['name' => 'Kystes ovariens', 'description' => 'Cavités remplies de liquide dans l\'ovaire'],
            ['name' => 'Syndrome des ovaires polykystiques', 'description' => 'Trouble hormonal ovarien'],
            ['name' => 'Salpingite', 'description' => 'Inflammation des trompes de Fallope'],
            ['name' => 'Vaginite', 'description' => 'Inflammation du vagin'],
            ['name' => 'Cervicite', 'description' => 'Inflammation du col utérin'],
            ['name' => 'Mastite', 'description' => 'Inflammation de la glande mammaire'],
            
            // Pathologies dermatologiques
            ['name' => 'Eczéma', 'description' => 'Inflammation chronique de la peau'],
            ['name' => 'Psoriasis', 'description' => 'Maladie inflammatoire chronique de la peau'],
            ['name' => 'Dermatite', 'description' => 'Inflammation de la peau'],
            ['name' => 'Urticaire', 'description' => 'Éruption cutanée transitoire'],
            ['name' => 'Acné', 'description' => 'Maladie inflammatoire du follicule pilosébacé'],
            ['name' => 'Vitiligo', 'description' => 'Dépigmentation de la peau'],
            ['name' => 'Alopécie', 'description' => 'Perte de cheveux'],
            ['name' => 'Mycose cutanée', 'description' => 'Infection fongique de la peau'],
            ['name' => 'Impétigo', 'description' => 'Infection cutanée bactérienne'],
            ['name' => 'Zona', 'description' => 'Réactivation du virus varicelle-zona'],
            ['name' => 'Herpès', 'description' => 'Infection virale cutanée'],
            ['name' => 'Verrues', 'description' => 'Infection virale cutanée'],
            ['name' => 'Mélanome', 'description' => 'Cancer de la peau'],
            ['name' => 'Carcinome', 'description' => 'Cancer de la peau'],
            
            // Pathologies ORL
            ['name' => 'Otite moyenne', 'description' => 'Inflammation de l\'oreille moyenne'],
            ['name' => 'Otite externe', 'description' => 'Inflammation du conduit auditif externe'],
            ['name' => 'Sinusite', 'description' => 'Inflammation des sinus'],
            ['name' => 'Rhinite', 'description' => 'Inflammation de la muqueuse nasale'],
            ['name' => 'Pharyngite', 'description' => 'Inflammation du pharynx'],
            ['name' => 'Laryngite', 'description' => 'Inflammation du larynx'],
            ['name' => 'Amygdalite', 'description' => 'Inflammation des amygdales'],
            ['name' => 'Mastoïdite', 'description' => 'Inflammation de la mastoïde'],
            ['name' => 'Polypes nasaux', 'description' => 'Excroissances dans les fosses nasales'],
            ['name' => 'Déviation septale', 'description' => 'Déformation du septum nasal'],
            ['name' => 'Surdité', 'description' => 'Perte auditive'],
            ['name' => 'Acouphènes', 'description' => 'Bruits d\'oreille'],
            ['name' => 'Vertige', 'description' => 'Trouble de l\'équilibre'],
            
            // Pathologies ophtalmologiques
            ['name' => 'Conjonctivite', 'description' => 'Inflammation de la conjonctive'],
            ['name' => 'Glaucome', 'description' => 'Hypertension intraoculaire'],
            ['name' => 'Cataracte', 'description' => 'Opacification du cristallin'],
            ['name' => 'Rétinopathie', 'description' => 'Maladie de la rétine'],
            ['name' => 'Décollement de rétine', 'description' => 'Séparation des couches rétiniennes'],
            ['name' => 'Myopie', 'description' => 'Trouble de la vision de loin'],
            ['name' => 'Hypermétropie', 'description' => 'Trouble de la vision de près'],
            ['name' => 'Astigmatisme', 'description' => 'Déformation de la cornée'],
            ['name' => 'Presbytie', 'description' => 'Trouble de la vision de près lié à l\'âge'],
            ['name' => 'Kératite', 'description' => 'Inflammation de la cornée'],
            ['name' => 'Uvéite', 'description' => 'Inflammation de l\'uvée'],
            ['name' => 'Orgelet', 'description' => 'Infection d\'un follicule pileux de la paupière'],
            ['name' => 'Chalazion', 'description' => 'Inflammation d\'une glande de la paupière'],
            
            // Pathologies psychiatriques
            ['name' => 'Dépression', 'description' => 'Trouble de l\'humeur'],
            ['name' => 'Anxiété généralisée', 'description' => 'Trouble anxieux chronique'],
            ['name' => 'Trouble bipolaire', 'description' => 'Alternance d\'épisodes maniaques et dépressifs'],
            ['name' => 'Schizophrénie', 'description' => 'Trouble psychotique chronique'],
            ['name' => 'Trouble obsessionnel compulsif', 'description' => 'Obsessions et compulsions'],
            ['name' => 'Trouble de stress post-traumatique', 'description' => 'Réaction à un traumatisme'],
            ['name' => 'Trouble de l\'attention', 'description' => 'Déficit d\'attention avec hyperactivité'],
            ['name' => 'Trouble de la personnalité', 'description' => 'Altération persistante de la personnalité'],
            ['name' => 'Trouble de l\'alimentation', 'description' => 'Anorexie, boulimie'],
            ['name' => 'Addiction', 'description' => 'Dépendance à une substance ou comportement'],
            ['name' => 'Insomnie', 'description' => 'Trouble du sommeil'],
            ['name' => 'Démence', 'description' => 'Détérioration cognitive'],
            
            // Pathologies pédiatriques
            ['name' => 'Bronchiolite', 'description' => 'Infection virale des bronchioles'],
            ['name' => 'Coqueluche', 'description' => 'Infection respiratoire bactérienne'],
            ['name' => 'Rougeole', 'description' => 'Infection virale éruptive'],
            ['name' => 'Varicelle', 'description' => 'Infection virale à vésicules'],
            ['name' => 'Oreillons', 'description' => 'Infection virale des glandes salivaires'],
            ['name' => 'Scarlatine', 'description' => 'Infection bactérienne éruptive'],
            ['name' => 'Roséole', 'description' => 'Infection virale du nourrisson'],
            ['name' => 'Maladie pieds-mains-bouche', 'description' => 'Infection virale'],
            ['name' => 'Gastro-entérite', 'description' => 'Infection digestive'],
            ['name' => 'Déshydratation', 'description' => 'Perte excessive d\'eau'],
            ['name' => 'Malnutrition', 'description' => 'Carence nutritionnelle'],
            ['name' => 'Retard de croissance', 'description' => 'Croissance insuffisante'],
            ['name' => 'Malformation congénitale', 'description' => 'Anomalie présente à la naissance'],
            
            // Pathologies infectieuses
            ['name' => 'Paludisme', 'description' => 'Infection parasitaire par Plasmodium'],
            ['name' => 'Typhoïde', 'description' => 'Infection bactérienne par Salmonella'],
            ['name' => 'Méningite', 'description' => 'Infection des méninges'],
            ['name' => 'Septicémie', 'description' => 'Infection généralisée'],
            ['name' => 'Endocardite', 'description' => 'Infection de l\'endocarde'],
            ['name' => 'Abcès', 'description' => 'Collection purulente'],
            ['name' => 'Cellulite', 'description' => 'Infection du tissu cellulaire'],
            ['name' => 'Érysipèle', 'description' => 'Infection cutanée streptococcique'],
            ['name' => 'Tétanos', 'description' => 'Infection par Clostridium tetani'],
            ['name' => 'Hépatite virale', 'description' => 'Infection virale du foie'],
            ['name' => 'VIH/SIDA', 'description' => 'Infection par le virus VIH'],
            ['name' => 'Infections sexuellement transmissibles', 'description' => 'Infections transmises sexuellement'],
            
            // Pathologies cancéreuses
            ['name' => 'Cancer du sein', 'description' => 'Tumeur maligne mammaire'],
            ['name' => 'Cancer du poumon', 'description' => 'Tumeur maligne pulmonaire'],
            ['name' => 'Cancer colorectal', 'description' => 'Tumeur maligne du côlon ou rectum'],
            ['name' => 'Cancer de la prostate', 'description' => 'Tumeur maligne prostatique'],
            ['name' => 'Cancer du col utérin', 'description' => 'Tumeur maligne du col utérin'],
            ['name' => 'Cancer de l\'estomac', 'description' => 'Tumeur maligne gastrique'],
            ['name' => 'Cancer du foie', 'description' => 'Tumeur maligne hépatique'],
            ['name' => 'Leucémie', 'description' => 'Cancer du sang'],
            ['name' => 'Lymphome', 'description' => 'Cancer du système lymphatique'],
            ['name' => 'Cancer de la peau', 'description' => 'Mélanome ou carcinome cutané'],
        ];

        foreach ($pathologies as $pathologie) {
            Pathologie::updateOrCreate(
                ['name' => $pathologie['name']],
                $pathologie
            );
        }

        $this->command->info('✅ ' . count($pathologies) . ' pathologies créées avec succès !');
    }
}