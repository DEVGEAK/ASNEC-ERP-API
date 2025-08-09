<?php

/**
 * Script de démonstration pour les factories de patients
 * 
 * Ce script montre comment utiliser les factories créées pour générer
 * des données de patients réalistes.
 * 
 * Usage: php scripts/demo_patient_factory.php
 */

require_once __DIR__ . '/../vendor/autoload.php';

use App\Models\Personne;
use Asnec\Raa\App\Models\Patient;
use Asnec\Referentiels\App\Models\Profession;
use Asnec\Users\App\Models\User;

// Initialiser Laravel
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "🚀 Démonstration des Factories de Patients ASNEC Health\n";
echo "==================================================\n\n";

try {
    // Vérifier les prérequis
    echo "🔍 Vérification des prérequis...\n";
    
    $usersCount = User::count();
    $professionsCount = Profession::count();
    
    echo "   • Utilisateurs: {$usersCount}\n";
    echo "   • Professions: {$professionsCount}\n";
    
    if ($usersCount === 0) {
        echo "   ⚠️  Création d'un utilisateur de test...\n";
        \Modules\Users\Database\factories\UserFactory::new()->create();
    }
    
    if ($professionsCount === 0) {
        echo "   ⚠️  Création de professions de test...\n";
        Profession::create(['name' => 'Médecin', 'slug' => 'medecin']);
        Profession::create(['name' => 'Infirmier', 'slug' => 'infirmier']);
        Profession::create(['name' => 'Pharmacien', 'slug' => 'pharmacien']);
    }
    
    echo "   ✅ Prérequis OK\n\n";
    
    // Démonstration 1: Création d'un patient simple
    echo "📋 Démonstration 1: Patient simple\n";
    echo "--------------------------------\n";
    $patient1 = Patient::factory()->create();
    echo "   • NIP: {$patient1->nip}\n";
    echo "   • Nom: {$patient1->personne->nom}\n";
    echo "   • Prénom: {$patient1->personne->prenom}\n";
    echo "   • Téléphone: {$patient1->telephone}\n";
    echo "   • Religion: {$patient1->religion}\n";
    echo "   • Niveau d'études: {$patient1->niveau_etudes}\n\n";
    
    // Démonstration 2: Patient en urgence
    echo "🚨 Démonstration 2: Patient en urgence\n";
    echo "-----------------------------------\n";
    $patient2 = Patient::factory()->urgence()->create();
    echo "   • NIP: {$patient2->nip}\n";
    echo "   • Urgence: " . ($patient2->urgence ? 'Oui' : 'Non') . "\n";
    echo "   • Circonstance: {$patient2->urgence_circonstance}\n";
    echo "   • Date d'arrivée: {$patient2->urgence_date_arrivee}\n\n";
    
    // Démonstration 3: Patient avec caractéristiques spécifiques
    echo "🎓 Démonstration 3: Patient universitaire chrétien\n";
    echo "---------------------------------------------\n";
    $patient3 = Patient::factory()
        ->universitaire()
        ->chretien()
        ->avecEmail()
        ->avecTelephone2()
        ->create();
    echo "   • NIP: {$patient3->nip}\n";
    echo "   • Niveau d'études: {$patient3->niveau_etudes}\n";
    echo "   • Religion: {$patient3->religion}\n";
    echo "   • Email: {$patient3->email}\n";
    echo "   • Téléphone 2: {$patient3->telephone2}\n\n";
    
    // Démonstration 4: Personne avec âge spécifique
    echo "👤 Démonstration 4: Personne majeure\n";
    echo "--------------------------------\n";
    $personne = Personne::factory()->majeur()->create();
    $age = now()->diffInYears($personne->date_naissance);
    echo "   • Nom: {$personne->nom}\n";
    echo "   • Prénom: {$personne->prenom}\n";
    echo "   • Âge: {$age} ans\n";
    echo "   • Groupe sanguin: {$personne->groupe_sanguin}\n\n";
    
    // Démonstration 5: Génération en lot
    echo "📦 Démonstration 5: Génération en lot (5 patients)\n";
    echo "---------------------------------------------\n";
    $patients = Patient::factory(5)->create();
    echo "   • Nombre de patients créés: " . $patients->count() . "\n";
    
    $nips = $patients->pluck('nip')->toArray();
    $uniqueNips = array_unique($nips);
    echo "   • NIPs uniques: " . count($uniqueNips) . "\n";
    
    $religions = $patients->groupBy('religion')->map->count();
    echo "   • Répartition par religion:\n";
    foreach ($religions as $religion => $count) {
        echo "     - {$religion}: {$count}\n";
    }
    echo "\n";
    
    // Démonstration 6: Statistiques globales
    echo "📊 Statistiques globales\n";
    echo "----------------------\n";
    $totalPatients = Patient::count();
    $patientsUrgence = Patient::where('urgence', true)->count();
    $patientsAvecEmail = Patient::whereNotNull('email')->count();
    
    echo "   • Total patients: {$totalPatients}\n";
    echo "   • Patients en urgence: {$patientsUrgence}\n";
    echo "   • Patients avec email: {$patientsAvecEmail}\n";
    
    $religionsGlobal = Patient::selectRaw('religion, COUNT(*) as count')
        ->groupBy('religion')
        ->orderBy('count', 'desc')
        ->get();
    
    echo "   • Répartition globale par religion:\n";
    foreach ($religionsGlobal as $religion) {
        $percentage = round(($religion->count / $totalPatients) * 100, 1);
        echo "     - {$religion->religion}: {$religion->count} ({$percentage}%)\n";
    }
    
    echo "\n✅ Démonstration terminée avec succès !\n";
    echo "\n💡 Pour générer 10 000 patients, utilisez:\n";
    echo "   php artisan patients:generate\n";
    
} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
    echo "Trace: " . $e->getTraceAsString() . "\n";
} 