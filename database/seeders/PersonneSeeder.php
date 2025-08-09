<?php

namespace Database\Seeders;

use App\Models\Personne;
use Carbon\Carbon;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PersonneSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $personnes = [
            // 1. Développeur/Admin
            [
                'nom' => 'NGOUARI',
                'ref_systeme' => 'REF001',
                'ref_pays' => 'REFPAYS001',
                'prenom' => 'Prosper',
                'date_naissance' => Carbon::parse('1990-01-01'),
                'lieu_naissance' => 'Brazzaville',
                'sexe' => 'M',
                'groupe_sanguin' => 'A+',
                'statut_vie' => 'en vie',
                'nom_pere' => 'NGOUARI',
                'prenom_pere' => 'Paul',
                'nom_mere' => 'NGOUARI',
                'prenom_mere' => 'Marie',
                'type_piece_identite' => 'CNI',
                'numero_piece_identite' => 'CG0010001',
                'created_by' => null,
                'updated_by' => null,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now()
            ],
            
            // 2. Direction Générale
            [
                'nom' => 'AWELE',
                'ref_systeme' => 'REF002',
                'ref_pays' => 'REFPAYS002',
                'prenom' => 'Jean Luc',
                'date_naissance' => Carbon::parse('1975-03-15'),
                'lieu_naissance' => 'Pointe-Noire',
                'sexe' => 'M',
                'groupe_sanguin' => 'O+',
                'statut_vie' => 'en vie',
                'nom_pere' => 'AWELE',
                'prenom_pere' => 'Pierre',
                'nom_mere' => 'AWELE',
                'prenom_mere' => 'Catherine',
                'type_piece_identite' => 'CNI',
                'numero_piece_identite' => 'CG0020001',
                'created_by' => null,
                'updated_by' => null,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now()
            ],
            
            // 3. Direction des Finances
            [
                'nom' => 'IBATA',
                'ref_systeme' => 'REF003',
                'ref_pays' => 'REFPAYS003',
                'prenom' => 'Gérard',
                'date_naissance' => Carbon::parse('1980-07-20'),
                'lieu_naissance' => 'Dolisie',
                'sexe' => 'M',
                'groupe_sanguin' => 'B+',
                'statut_vie' => 'en vie',
                'nom_pere' => 'IBATA',
                'prenom_pere' => 'Michel',
                'nom_mere' => 'IBATA',
                'prenom_mere' => 'Jeanne',
                'type_piece_identite' => 'CNI',
                'numero_piece_identite' => 'CG0030001',
                'created_by' => null,
                'updated_by' => null,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now()
            ],
            
            // 4. Direction du Contrôle Budgétaire
            [
                'nom' => 'MBOUNGOU',
                'ref_systeme' => 'REF004',
                'ref_pays' => 'REFPAYS004',
                'prenom' => 'Christine',
                'date_naissance' => Carbon::parse('1978-11-10'),
                'lieu_naissance' => 'Brazzaville',
                'sexe' => 'F',
                'groupe_sanguin' => 'AB+',
                'statut_vie' => 'en vie',
                'nom_pere' => 'MBOUNGOU',
                'prenom_pere' => 'André',
                'nom_mere' => 'MBOUNGOU',
                'prenom_mere' => 'Sylvie',
                'type_piece_identite' => 'CNI',
                'numero_piece_identite' => 'CG0040001',
                'created_by' => null,
                'updated_by' => null,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now()
            ],
            
            // 5. Direction Logistique et Approvisionnements
            [
                'nom' => 'OKOKO',
                'ref_systeme' => 'REF005',
                'ref_pays' => 'REFPAYS005',
                'prenom' => 'François',
                'date_naissance' => Carbon::parse('1982-05-25'),
                'lieu_naissance' => 'Owendo',
                'sexe' => 'M',
                'groupe_sanguin' => 'O-',
                'statut_vie' => 'en vie',
                'nom_pere' => 'OKOKO',
                'prenom_pere' => 'Gilbert',
                'nom_mere' => 'OKOKO',
                'prenom_mere' => 'Antoinette',
                'type_piece_identite' => 'CNI',
                'numero_piece_identite' => 'CG0050001',
                'created_by' => null,
                'updated_by' => null,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now()
            ],
            
            // 6. Direction des Ressources Humaines
            [
                'nom' => 'MOUANDA',
                'ref_systeme' => 'REF006',
                'ref_pays' => 'REFPAYS006',
                'prenom' => 'Béatrice',
                'date_naissance' => Carbon::parse('1976-09-12'),
                'lieu_naissance' => 'Nkayi',
                'sexe' => 'F',
                'groupe_sanguin' => 'A-',
                'statut_vie' => 'en vie',
                'nom_pere' => 'MOUANDA',
                'prenom_pere' => 'Théophile',
                'nom_mere' => 'MOUANDA',
                'prenom_mere' => 'Rose',
                'type_piece_identite' => 'CNI',
                'numero_piece_identite' => 'CG0060001',
                'created_by' => null,
                'updated_by' => null,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now()
            ],
            
            // 7. Direction Générale des Malades
            [
                'nom' => 'BABACKAS',
                'ref_systeme' => 'REF007',
                'ref_pays' => 'REFPAYS007',
                'prenom' => 'David',
                'date_naissance' => Carbon::parse('1973-12-08'),
                'lieu_naissance' => 'Impfondo',
                'sexe' => 'M',
                'groupe_sanguin' => 'B-',
                'statut_vie' => 'en vie',
                'nom_pere' => 'BABACKAS',
                'prenom_pere' => 'Emmanuel',
                'nom_mere' => 'BABACKAS',
                'prenom_mere' => 'Thérèse',
                'type_piece_identite' => 'CNI',
                'numero_piece_identite' => 'CG0070001',
                'created_by' => null,
                'updated_by' => null,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now()
            ],
            
            // 8. Service Budget
            [
                'nom' => 'NKEOUA',
                'ref_systeme' => 'REF008',
                'ref_pays' => 'REFPAYS008',
                'prenom' => 'Sylvain',
                'date_naissance' => Carbon::parse('1985-04-18'),
                'lieu_naissance' => 'Kinkala',
                'sexe' => 'M',
                'groupe_sanguin' => 'O+',
                'statut_vie' => 'en vie',
                'nom_pere' => 'NKEOUA',
                'prenom_pere' => 'Alphonse',
                'nom_mere' => 'NKEOUA',
                'prenom_mere' => 'Henriette',
                'type_piece_identite' => 'CNI',
                'numero_piece_identite' => 'CG0080001',
                'created_by' => null,
                'updated_by' => null,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now()
            ],
            
            // 9. Service Économie
            [
                'nom' => 'MALONGA',
                'ref_systeme' => 'REF009',
                'ref_pays' => 'REFPAYS009',
                'prenom' => 'Marthe',
                'date_naissance' => Carbon::parse('1987-08-30'),
                'lieu_naissance' => 'Madingou',
                'sexe' => 'F',
                'groupe_sanguin' => 'A+',
                'statut_vie' => 'en vie',
                'nom_pere' => 'MALONGA',
                'prenom_pere' => 'Joseph',
                'nom_mere' => 'MALONGA',
                'prenom_mere' => 'Agnès',
                'type_piece_identite' => 'CNI',
                'numero_piece_identite' => 'CG0090001',
                'created_by' => null,
                'updated_by' => null,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now()
            ],
            
            // 10. Agent Comptable
            [
                'nom' => 'NGOMA',
                'ref_systeme' => 'REF010',
                'ref_pays' => 'REFPAYS010',
                'prenom' => 'Patrick',
                'date_naissance' => Carbon::parse('1972-06-14'),
                'lieu_naissance' => 'Ouesso',
                'sexe' => 'M',
                'groupe_sanguin' => 'AB-',
                'statut_vie' => 'en vie',
                'nom_pere' => 'NGOMA',
                'prenom_pere' => 'Félicien',
                'nom_mere' => 'NGOMA',
                'prenom_mere' => 'Célestine',
                'type_piece_identite' => 'CNI',
                'numero_piece_identite' => 'CG0100001',
                'created_by' => null,
                'updated_by' => null,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now()
            ],
            
            // 11. Service Dépense
            [
                'nom' => 'MBANI',
                'ref_systeme' => 'REF011',
                'ref_pays' => 'REFPAYS011',
                'prenom' => 'Claire',
                'date_naissance' => Carbon::parse('1988-02-22'),
                'lieu_naissance' => 'Gamboma',
                'sexe' => 'F',
                'groupe_sanguin' => 'B+',
                'statut_vie' => 'en vie',
                'nom_pere' => 'MBANI',
                'prenom_pere' => 'Roger',
                'nom_mere' => 'MBANI',
                'prenom_mere' => 'Julienne',
                'type_piece_identite' => 'CNI',
                'numero_piece_identite' => 'CG0110001',
                'created_by' => null,
                'updated_by' => null,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now()
            ],
            
            // 12. Service Fonds et Valeurs
            [
                'nom' => 'MANKESSI',
                'ref_systeme' => 'REF012',
                'ref_pays' => 'REFPAYS012',
                'prenom' => 'Fabrice',
                'date_naissance' => Carbon::parse('1983-10-05'),
                'lieu_naissance' => 'Sibiti',
                'sexe' => 'M',
                'groupe_sanguin' => 'O-',
                'statut_vie' => 'en vie',
                'nom_pere' => 'MANKESSI',
                'prenom_pere' => 'Daniel',
                'nom_mere' => 'MANKESSI',
                'prenom_mere' => 'Francine',
                'type_piece_identite' => 'CNI',
                'numero_piece_identite' => 'CG0120001',
                'created_by' => null,
                'updated_by' => null,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now()
            ],
            
            // 13. Service Comptabilité
            [
                'nom' => 'MASSAMBA',
                'ref_systeme' => 'REF013',
                'ref_pays' => 'REFPAYS013',
                'prenom' => 'Élise',
                'date_naissance' => Carbon::parse('1986-01-17'),
                'lieu_naissance' => 'Mossendjo',
                'sexe' => 'F',
                'groupe_sanguin' => 'A-',
                'statut_vie' => 'en vie',
                'nom_pere' => 'MASSAMBA',
                'prenom_pere' => 'Gaston',
                'nom_mere' => 'MASSAMBA',
                'prenom_mere' => 'Pauline',
                'type_piece_identite' => 'CNI',
                'numero_piece_identite' => 'CG0130001',
                'created_by' => null,
                'updated_by' => null,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now()
            ],
            
            // 14. Service Compte de Gestion
            [
                'nom' => 'OBAMI',
                'ref_systeme' => 'REF014',
                'ref_pays' => 'REFPAYS014',
                'prenom' => 'Robert',
                'date_naissance' => Carbon::parse('1979-12-03'),
                'lieu_naissance' => 'Ewo',
                'sexe' => 'M',
                'groupe_sanguin' => 'B-',
                'statut_vie' => 'en vie',
                'nom_pere' => 'OBAMI',
                'prenom_pere' => 'Constant',
                'nom_mere' => 'OBAMI',
                'prenom_mere' => 'Germaine',
                'type_piece_identite' => 'CNI',
                'numero_piece_identite' => 'CG0140001',
                'created_by' => null,
                'updated_by' => null,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now()
            ],
            
            // 15. Service Pharmacie
            [
                'nom' => 'MIAKAYIZILA',
                'ref_systeme' => 'REF015',
                'ref_pays' => 'REFPAYS015',
                'prenom' => 'Jeanne',
                'date_naissance' => Carbon::parse('1981-05-28'),
                'lieu_naissance' => 'Makoua',
                'sexe' => 'F',
                'groupe_sanguin' => 'AB+',
                'statut_vie' => 'en vie',
                'nom_pere' => 'MIAKAYIZILA',
                'prenom_pere' => 'Bernard',
                'nom_mere' => 'MIAKAYIZILA',
                'prenom_mere' => 'Victoire',
                'type_piece_identite' => 'CNI',
                'numero_piece_identite' => 'CG0150001',
                'created_by' => null,
                'updated_by' => null,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now()
            ],
            
            // 16. Service Solde
            [
                'nom' => 'NGOUALA',
                'ref_systeme' => 'REF016',
                'ref_pays' => 'REFPAYS016',
                'prenom' => 'Alain',
                'date_naissance' => Carbon::parse('1984-09-11'),
                'lieu_naissance' => 'Djambala',
                'sexe' => 'M',
                'groupe_sanguin' => 'O+',
                'statut_vie' => 'en vie',
                'nom_pere' => 'NGOUALA',
                'prenom_pere' => 'Léon',
                'nom_mere' => 'NGOUALA',
                'prenom_mere' => 'Pierrette',
                'type_piece_identite' => 'CNI',
                'numero_piece_identite' => 'CG0160001',
                'created_by' => null,
                'updated_by' => null,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now()
            ],
            
            // 17. Service Informatique
            [
                'nom' => 'BITSINDOU',
                'ref_systeme' => 'REF017',
                'ref_pays' => 'REFPAYS017',
                'prenom' => 'Serge',
                'date_naissance' => Carbon::parse('1989-03-07'),
                'lieu_naissance' => 'Brazzaville',
                'sexe' => 'M',
                'groupe_sanguin' => 'A+',
                'statut_vie' => 'en vie',
                'nom_pere' => 'BITSINDOU',
                'prenom_pere' => 'Marcel',
                'nom_mere' => 'BITSINDOU',
                'prenom_mere' => 'Yvonne',
                'type_piece_identite' => 'CNI',
                'numero_piece_identite' => 'CG0170001',
                'created_by' => null,
                'updated_by' => null,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now()
            ],
            
            // 18. Gestionnaire de Crédit
            [
                'nom' => 'MAKAYA',
                'ref_systeme' => 'REF018',
                'ref_pays' => 'REFPAYS018',
                'prenom' => 'Martine',
                'date_naissance' => Carbon::parse('1977-11-19'),
                'lieu_naissance' => 'Loandjili',
                'sexe' => 'F',
                'groupe_sanguin' => 'B+',
                'statut_vie' => 'en vie',
                'nom_pere' => 'MAKAYA',
                'prenom_pere' => 'Norbert',
                'nom_mere' => 'MAKAYA',
                'prenom_mere' => 'Odette',
                'type_piece_identite' => 'CNI',
                'numero_piece_identite' => 'CG0180001',
                'created_by' => null,
                'updated_by' => null,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now()
            ],
            
            // 19. Secrétariat DG
            [
                'nom' => 'MOUNDELE',
                'ref_systeme' => 'REF019',
                'ref_pays' => 'REFPAYS019',
                'prenom' => 'Grace',
                'date_naissance' => Carbon::parse('1991-07-13'),
                'lieu_naissance' => 'Pointe-Noire',
                'sexe' => 'F',
                'groupe_sanguin' => 'O-',
                'statut_vie' => 'en vie',
                'nom_pere' => 'MOUNDELE',
                'prenom_pere' => 'Jacques',
                'nom_mere' => 'MOUNDELE',
                'prenom_mere' => 'Solange',
                'type_piece_identite' => 'CNI',
                'numero_piece_identite' => 'CG0190001',
                'created_by' => null,
                'updated_by' => null,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now()
            ],
            
            // 20. Fondé 1
            [
                'nom' => 'TCHICAYA',
                'ref_systeme' => 'REF020',
                'ref_pays' => 'REFPAYS020',
                'prenom' => 'Hervé',
                'date_naissance' => Carbon::parse('1974-04-26'),
                'lieu_naissance' => 'Kayes',
                'sexe' => 'M',
                'groupe_sanguin' => 'AB-',
                'statut_vie' => 'en vie',
                'nom_pere' => 'TCHICAYA',
                'prenom_pere' => 'Urbain',
                'nom_mere' => 'TCHICAYA',
                'prenom_mere' => 'Brigitte',
                'type_piece_identite' => 'CNI',
                'numero_piece_identite' => 'CG0200001',
                'created_by' => null,
                'updated_by' => null,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now()
            ],
            
            // 21. Fondé 2
            [
                'nom' => 'NSONA',
                'ref_systeme' => 'REF021',
                'ref_pays' => 'REFPAYS021',
                'prenom' => 'Ange',
                'date_naissance' => Carbon::parse('1980-08-15'),
                'lieu_naissance' => 'Mindouli',
                'sexe' => 'F',
                'groupe_sanguin' => 'A-',
                'statut_vie' => 'en vie',
                'nom_pere' => 'NSONA',
                'prenom_pere' => 'Placide',
                'nom_mere' => 'NSONA',
                'prenom_mere' => 'Albertine',
                'type_piece_identite' => 'CNI',
                'numero_piece_identite' => 'CG0210001',
                'created_by' => null,
                'updated_by' => null,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now()
            ],
            
            // 22. Fondé 3
            [
                'nom' => 'MAKOSSO',
                'ref_systeme' => 'REF022',
                'ref_pays' => 'REFPAYS022',
                'prenom' => 'Éric',
                'date_naissance' => Carbon::parse('1985-12-09'),
                'lieu_naissance' => 'Boko',
                'sexe' => 'M',
                'groupe_sanguin' => 'B-',
                'statut_vie' => 'en vie',
                'nom_pere' => 'MAKOSSO',
                'prenom_pere' => 'Hilaire',
                'nom_mere' => 'MAKOSSO',
                'prenom_mere' => 'Claudine',
                'type_piece_identite' => 'CNI',
                'numero_piece_identite' => 'CG0220001',
                'created_by' => null,
                'updated_by' => null,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now()
            ],
            
            // 23. Régisseur
            [
                'nom' => 'MOSSOBA',
                'ref_systeme' => 'REF023',
                'ref_pays' => 'REFPAYS023',
                'prenom' => 'Lucienne',
                'date_naissance' => Carbon::parse('1982-06-01'),
                'lieu_naissance' => 'Zanaga',
                'sexe' => 'F',
                'groupe_sanguin' => 'O+',
                'statut_vie' => 'en vie',
                'nom_pere' => 'MOSSOBA',
                'prenom_pere' => 'Joachim',
                'nom_mere' => 'MOSSOBA',
                'prenom_mere' => 'Ernestine',
                'type_piece_identite' => 'CNI',
                'numero_piece_identite' => 'CG0230001',
                'created_by' => null,
                'updated_by' => null,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now()
            ],
            
            // 24. Comité de Réception
            [
                'nom' => 'MBEMBA',
                'ref_systeme' => 'REF024',
                'ref_pays' => 'REFPAYS024',
                'prenom' => 'Charles',
                'date_naissance' => Carbon::parse('1978-10-23'),
                'lieu_naissance' => 'Loubomo',
                'sexe' => 'M',
                'groupe_sanguin' => 'AB+',
                'statut_vie' => 'en vie',
                'nom_pere' => 'MBEMBA',
                'prenom_pere' => 'Anatole',
                'nom_mere' => 'MBEMBA',
                'prenom_mere' => 'Honorine',
                'type_piece_identite' => 'CNI',
                'numero_piece_identite' => 'CG0240001',
                'created_by' => null,
                'updated_by' => null,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now()
            ],
            
            // 25. Teneur de Compte 1
            [
                'nom' => 'MOUKOUYOU',
                'ref_systeme' => 'REF025',
                'ref_pays' => 'REFPAYS025',
                'prenom' => 'Sylvie',
                'date_naissance' => Carbon::parse('1987-01-14'),
                'lieu_naissance' => 'Owando',
                'sexe' => 'F',
                'groupe_sanguin' => 'A+',
                'statut_vie' => 'en vie',
                'nom_pere' => 'MOUKOUYOU',
                'prenom_pere' => 'Gérard',
                'nom_mere' => 'MOUKOUYOU',
                'prenom_mere' => 'Bernadette',
                'type_piece_identite' => 'CNI',
                'numero_piece_identite' => 'CG0250001',
                'created_by' => null,
                'updated_by' => null,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now()
            ],
            
            // 26. Teneur de Compte 2
            [
                'nom' => 'NKODIA',
                'ref_systeme' => 'REF026',
                'ref_pays' => 'REFPAYS026',
                'prenom' => 'Pascal',
                'date_naissance' => Carbon::parse('1983-05-07'),
                'lieu_naissance' => 'Okoyo',
                'sexe' => 'M',
                'groupe_sanguin' => 'B+',
                'statut_vie' => 'en vie',
                'nom_pere' => 'NKODIA',
                'prenom_pere' => 'Eugène',
                'nom_mere' => 'NKODIA',
                'prenom_mere' => 'Marguerite',
                'type_piece_identite' => 'CNI',
                'numero_piece_identite' => 'CG0260001',
                'created_by' => null,
                'updated_by' => null,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now()
            ],
            
            // 27. Service Médecine
            [
                'nom' => 'LOUFOUA',
                'ref_systeme' => 'REF027',
                'ref_pays' => 'REFPAYS027',
                'prenom' => 'Docteur Marie',
                'date_naissance' => Carbon::parse('1975-03-18'),
                'lieu_naissance' => 'Brazzaville',
                'sexe' => 'F',
                'groupe_sanguin' => 'O-',
                'statut_vie' => 'en vie',
                'nom_pere' => 'LOUFOUA',
                'prenom_pere' => 'Vincent',
                'nom_mere' => 'LOUFOUA',
                'prenom_mere' => 'Anastasie',
                'type_piece_identite' => 'CNI',
                'numero_piece_identite' => 'CG0270001',
                'created_by' => null,
                'updated_by' => null,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now()
            ],
            
            // 28. Service Chirurgie
            [
                'nom' => 'BAMONA',
                'ref_systeme' => 'REF028',
                'ref_pays' => 'REFPAYS028',
                'prenom' => 'Docteur André',
                'date_naissance' => Carbon::parse('1970-11-25'),
                'lieu_naissance' => 'Pointe-Noire',
                'sexe' => 'M',
                'groupe_sanguin' => 'AB-',
                'statut_vie' => 'en vie',
                'nom_pere' => 'BAMONA',
                'prenom_pere' => 'Philippe',
                'nom_mere' => 'BAMONA',
                'prenom_mere' => 'Cécile',
                'type_piece_identite' => 'CNI',
                'numero_piece_identite' => 'CG0280001',
                'created_by' => null,
                'updated_by' => null,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now()
            ],
            
            // 29. Service Maintenance
            [
                'nom' => 'KOUKA',
                'ref_systeme' => 'REF029',
                'ref_pays' => 'REFPAYS029',
                'prenom' => 'Thierry',
                'date_naissance' => Carbon::parse('1986-07-12'),
                'lieu_naissance' => 'Mbomo',
                'sexe' => 'M',
                'groupe_sanguin' => 'O+',
                'statut_vie' => 'en vie',
                'nom_pere' => 'KOUKA',
                'prenom_pere' => 'Firmin',
                'nom_mere' => 'KOUKA',
                'prenom_mere' => 'Justine',
                'type_piece_identite' => 'CNI',
                'numero_piece_identite' => 'CG0290001',
                'created_by' => null,
                'updated_by' => null,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now()
            ],
            
            // 30. Service Sécurité
            [
                'nom' => 'LOEMBA',
                'ref_systeme' => 'REF030',
                'ref_pays' => 'REFPAYS030',
                'prenom' => 'Gaston',
                'date_naissance' => Carbon::parse('1981-09-04'),
                'lieu_naissance' => 'Kellé',
                'sexe' => 'M',
                'groupe_sanguin' => 'A-',
                'statut_vie' => 'en vie',
                'nom_pere' => 'LOEMBA',
                'prenom_pere' => 'Simon',
                'nom_mere' => 'LOEMBA',
                'prenom_mere' => 'Véronique',
                'type_piece_identite' => 'CNI',
                'numero_piece_identite' => 'CG0300001',
                'created_by' => null,
                'updated_by' => null,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now()
            ]
        ];

        foreach ($personnes as $personne) {
            DB::table('personnes')->insert($personne);
        }
    }
}
