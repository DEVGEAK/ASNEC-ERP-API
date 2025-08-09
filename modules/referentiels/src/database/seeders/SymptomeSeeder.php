<?php

namespace Asnec\Referentiels\Database\Seeders;

use Asnec\Referentiels\App\Models\Symptome;
use Illuminate\Database\Seeder;

class SymptomeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $symptomes = [
            // Symptômes cardiovasculaires
            ['name' => 'Bradycardie', 'description' => 'Fréquence cardiaque inférieure à 60 bpm'],
            ['name' => 'Tachycardie', 'description' => 'Fréquence cardiaque supérieure à 100 bpm'],
            ['name' => 'Arythmie', 'description' => 'Rythme cardiaque irrégulier'],
            ['name' => 'Souffle cardiaque', 'description' => 'Bruit anormal à l\'auscultation cardiaque'],
            ['name' => 'Hypotension', 'description' => 'Tension artérielle basse'],
            ['name' => 'Hypertension', 'description' => 'Tension artérielle élevée'],
            ['name' => 'Cyanose', 'description' => 'Coloration bleutée de la peau et des muqueuses'],
            ['name' => 'Œdème périphérique', 'description' => 'Gonflement des extrémités'],
            ['name' => 'Turgescence jugulaire', 'description' => 'Distension des veines jugulaires'],
            
            // Symptômes respiratoires
            ['name' => 'Tachypnée', 'description' => 'Fréquence respiratoire augmentée'],
            ['name' => 'Bradypnée', 'description' => 'Fréquence respiratoire diminuée'],
            ['name' => 'Polypnée', 'description' => 'Respiration rapide et superficielle'],
            ['name' => 'Orthopnée', 'description' => 'Dyspnée en position couchée'],
            ['name' => 'Râles pulmonaires', 'description' => 'Bruits anormaux à l\'auscultation pulmonaire'],
            ['name' => 'Sibilants', 'description' => 'Bruits sifflants à l\'auscultation'],
            ['name' => 'Crépitants', 'description' => 'Bruits de crépitement à l\'auscultation'],
            ['name' => 'Tirage intercostal', 'description' => 'Dépression des espaces intercostaux'],
            ['name' => 'Battement des ailes du nez', 'description' => 'Mouvement des narines lors de la respiration'],
            
            // Symptômes digestifs
            ['name' => 'Distension abdominale', 'description' => 'Augmentation du volume abdominal'],
            ['name' => 'Défense abdominale', 'description' => 'Contracture des muscles abdominaux'],
            ['name' => 'Signe de Blumberg', 'description' => 'Douleur à la décompression abdominale'],
            ['name' => 'Borborygmes', 'description' => 'Bruits intestinaux audibles'],
            ['name' => 'Méléna', 'description' => 'Selles noires et goudronneuses'],
            ['name' => 'Rectorragies', 'description' => 'Émission de sang rouge par l\'anus'],
            ['name' => 'Ictère', 'description' => 'Coloration jaune de la peau et des muqueuses'],
            ['name' => 'Hépatomégalie', 'description' => 'Augmentation du volume du foie'],
            ['name' => 'Splénomégalie', 'description' => 'Augmentation du volume de la rate'],
            ['name' => 'Ascite', 'description' => 'Accumulation de liquide dans la cavité abdominale'],
            
            // Symptômes neurologiques
            ['name' => 'Rigidité de la nuque', 'description' => 'Raideur douloureuse de la nuque'],
            ['name' => 'Signe de Kernig', 'description' => 'Signe d\'irritation méningée'],
            ['name' => 'Signe de Brudzinski', 'description' => 'Signe d\'irritation méningée'],
            ['name' => 'Hyporéflexie', 'description' => 'Diminution des réflexes tendineux'],
            ['name' => 'Hyperréflexie', 'description' => 'Augmentation des réflexes tendineux'],
            ['name' => 'Babinski positif', 'description' => 'Réflexe plantaire en extension'],
            ['name' => 'Anisocorie', 'description' => 'Inégalité des pupilles'],
            ['name' => 'Mydriase', 'description' => 'Dilatation de la pupille'],
            ['name' => 'Myosis', 'description' => 'Constriction de la pupille'],
            ['name' => 'Apraxie', 'description' => 'Incapacité à effectuer des gestes volontaires'],
            ['name' => 'Aphasie', 'description' => 'Trouble du langage'],
            ['name' => 'Dysarthrie', 'description' => 'Trouble de l\'articulation'],
            ['name' => 'Ataxie', 'description' => 'Trouble de la coordination motrice'],
            
            // Symptômes musculo-squelettiques
            ['name' => 'Arthrite', 'description' => 'Inflammation articulaire'],
            ['name' => 'Arthrose', 'description' => 'Usure du cartilage articulaire'],
            ['name' => 'Synovite', 'description' => 'Inflammation de la membrane synoviale'],
            ['name' => 'Contracture musculaire', 'description' => 'Contraction prolongée du muscle'],
            ['name' => 'Atrophie musculaire', 'description' => 'Diminution du volume musculaire'],
            ['name' => 'Hypertrophie musculaire', 'description' => 'Augmentation du volume musculaire'],
            ['name' => 'Déformation articulaire', 'description' => 'Altération de la forme articulaire'],
            ['name' => 'Instabilité articulaire', 'description' => 'Perte de stabilité articulaire'],
            ['name' => 'Épanchement articulaire', 'description' => 'Accumulation de liquide dans l\'articulation'],
            
            // Symptômes dermatologiques
            ['name' => 'Érythème', 'description' => 'Rougeur de la peau'],
            ['name' => 'Macule', 'description' => 'Tache cutanée plane'],
            ['name' => 'Papule', 'description' => 'Élévation cutanée solide'],
            ['name' => 'Vésicule', 'description' => 'Petite élévation cutanée remplie de liquide'],
            ['name' => 'Bulle', 'description' => 'Grande élévation cutanée remplie de liquide'],
            ['name' => 'Pustule', 'description' => 'Élévation cutanée remplie de pus'],
            ['name' => 'Nodule', 'description' => 'Élévation cutanée profonde'],
            ['name' => 'Ulcération', 'description' => 'Perte de substance cutanée'],
            ['name' => 'Desquamation', 'description' => 'Élimination de squames cutanées'],
            ['name' => 'Hyperpigmentation', 'description' => 'Augmentation de la pigmentation'],
            ['name' => 'Hypopigmentation', 'description' => 'Diminution de la pigmentation'],
            ['name' => 'Pétéchies', 'description' => 'Petites taches rouges punctiformes'],
            ['name' => 'Purpura', 'description' => 'Taches rouges ou violacées'],
            ['name' => 'Ecchymoses', 'description' => 'Taches bleutées ou violacées'],
            
            // Symptômes ORL
            ['name' => 'Rhinorrhée', 'description' => 'Écoulement nasal'],
            ['name' => 'Obstruction nasale', 'description' => 'Congestion nasale'],
            ['name' => 'Anosmie', 'description' => 'Perte de l\'odorat'],
            ['name' => 'Hyposmie', 'description' => 'Diminution de l\'odorat'],
            ['name' => 'Hypoacousie', 'description' => 'Diminution de l\'audition'],
            ['name' => 'Surdité', 'description' => 'Perte de l\'audition'],
            ['name' => 'Otorrhée', 'description' => 'Écoulement auriculaire'],
            ['name' => 'Tympan rouge', 'description' => 'Inflammation du tympan'],
            ['name' => 'Tympan perforé', 'description' => 'Perforation tympanique'],
            ['name' => 'Pharyngite', 'description' => 'Inflammation du pharynx'],
            ['name' => 'Amygdalite', 'description' => 'Inflammation des amygdales'],
            ['name' => 'Laryngite', 'description' => 'Inflammation du larynx'],
            ['name' => 'Glossite', 'description' => 'Inflammation de la langue'],
            
            // Symptômes ophtalmologiques
            ['name' => 'Conjonctivite', 'description' => 'Inflammation de la conjonctive'],
            ['name' => 'Blépharite', 'description' => 'Inflammation des paupières'],
            ['name' => 'Kératite', 'description' => 'Inflammation de la cornée'],
            ['name' => 'Uvéite', 'description' => 'Inflammation de l\'uvée'],
            ['name' => 'Ptosis', 'description' => 'Chute de la paupière supérieure'],
            ['name' => 'Exophtalmie', 'description' => 'Saillie anormale de l\'œil'],
            ['name' => 'Nystagmus oculaire', 'description' => 'Mouvements oculaires involontaires rythmés'],
            ['name' => 'Strabisme', 'description' => 'Défaut de parallélisme des yeux'],
            ['name' => 'Scotome', 'description' => 'Zone aveugle du champ visuel'],
            
            // Symptômes généraux
            ['name' => 'Hyperthermie', 'description' => 'Élévation de la température corporelle'],
            ['name' => 'Hypothermie', 'description' => 'Diminution de la température corporelle'],
            ['name' => 'Hypersudation', 'description' => 'Transpiration excessive'],
            ['name' => 'Pâleur', 'description' => 'Coloration pâle de la peau'],
            ['name' => 'Asthénie', 'description' => 'Affaiblissement général'],
            ['name' => 'Cachexie', 'description' => 'Amaigrissement extrême'],
            ['name' => 'Obésité', 'description' => 'Surpoids important'],
            ['name' => 'Déshydratation', 'description' => 'Perte excessive d\'eau'],
            ['name' => 'Œdème généralisé', 'description' => 'Gonflement généralisé'],
            ['name' => 'Adénopathie', 'description' => 'Augmentation de volume des ganglions'],
            
            // Symptômes métaboliques
            ['name' => 'Polyurie', 'description' => 'Augmentation du volume urinaire'],
            ['name' => 'Oligurie', 'description' => 'Diminution du volume urinaire'],
            ['name' => 'Anurie', 'description' => 'Absence de production d\'urine'],
            ['name' => 'Polydipsie', 'description' => 'Soif excessive'],
            ['name' => 'Polyphagie', 'description' => 'Appétit excessif'],
            ['name' => 'Glycosurie', 'description' => 'Présence de glucose dans les urines'],
            ['name' => 'Protéinurie', 'description' => 'Présence de protéines dans les urines'],
            ['name' => 'Cétonurie', 'description' => 'Présence de cétones dans les urines'],
            
            // Symptômes psychiatriques
            ['name' => 'Agitation', 'description' => 'Hyperactivité motrice'],
            ['name' => 'Stupeur', 'description' => 'Ralentissement psychomoteur'],
            ['name' => 'Mutisme', 'description' => 'Absence de parole'],
            ['name' => 'Logorrhée', 'description' => 'Flux verbal excessif'],
            ['name' => 'Bradypsychie', 'description' => 'Ralentissement de la pensée'],
            ['name' => 'Tachypsychie', 'description' => 'Accélération de la pensée'],
            ['name' => 'Désorientation', 'description' => 'Perte de repères spatio-temporels'],
            ['name' => 'Confusion', 'description' => 'Altération de la conscience'],
            ['name' => 'Délire', 'description' => 'Altération aiguë de la conscience'],
            
            // Symptômes pédiatriques
            ['name' => 'Retard staturo-pondéral', 'description' => 'Retard de croissance'],
            ['name' => 'Retard psychomoteur', 'description' => 'Retard de développement'],
            ['name' => 'Hypotonie', 'description' => 'Diminution du tonus musculaire'],
            ['name' => 'Hypertonie', 'description' => 'Augmentation du tonus musculaire'],
            ['name' => 'Fontanelle bombée', 'description' => 'Bombement de la fontanelle'],
            ['name' => 'Fontanelle déprimée', 'description' => 'Dépression de la fontanelle'],
            ['name' => 'Pli cutané persistant', 'description' => 'Signe de déshydratation'],
            ['name' => 'Marbrures', 'description' => 'Aspect marbré de la peau'],
            
            // Symptômes gynéco-obstétricaux
            ['name' => 'Métrorragies', 'description' => 'Saignements utérins anormaux'],
            ['name' => 'Ménorragies', 'description' => 'Règles abondantes'],
            ['name' => 'Aménorrhée', 'description' => 'Absence de règles'],
            ['name' => 'Dysménorrhée', 'description' => 'Règles douloureuses'],
            ['name' => 'Leucorrhées', 'description' => 'Pertes vaginales blanches'],
            ['name' => 'Galactorrhée', 'description' => 'Écoulement mammaire de lait'],
            ['name' => 'Mastodynie', 'description' => 'Douleur mammaire'],
            
            // Symptômes urologiques
            ['name' => 'Rétention urinaire', 'description' => 'Impossibilité d\'uriner'],
            ['name' => 'Énurésie', 'description' => 'Émission involontaire d\'urine'],
            ['name' => 'Urgenturie', 'description' => 'Besoin urgent d\'uriner'],
            ['name' => 'Nycturie', 'description' => 'Mictions nocturnes'],
            ['name' => 'Strangurie', 'description' => 'Miction goutte à goutte'],
            ['name' => 'Ténesme vésical', 'description' => 'Sensation de vidange incomplète'],
            ['name' => 'Colique néphrétique', 'description' => 'Douleur rénale intense'],
        ];

        foreach ($symptomes as $symptome) {
            Symptome::updateOrCreate(
                ['name' => $symptome['name']],
                $symptome
            );
        }

        $this->command->info('✅ ' . count($symptomes) . ' symptômes créés avec succès !');
    }
}