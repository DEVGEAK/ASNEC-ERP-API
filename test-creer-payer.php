<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Asnec\Comptabilite\App\Services\Facture\FactureCreationPaiementService;

echo "=== TEST CREATION ET PAIEMENT FACTURE ===\n\n";

// Préparer les données de test
$data = [
    'type_tiers' => 'CLIENT',
    'tiers_id' => 1,
    'entreprise_id' => 1,
    'date_facture' => '2025-12-19',
    'date_echeance' => '2026-01-19',
    'titre' => 'Facture de test - Création et paiement automatique',
    'note_public' => 'Test de l\'API creer-et-payer',
    'note_privee' => 'Test technique',
    'prestations' => [
        [
            'prestation_id' => 1,
            'quantite' => 2,
            'prix_unitaire' => 500.00,
            'designation' => 'Prestation de test 1',
            'taxes' => [
                [
                    'taxe_id' => 1,
                    'taux' => 18,
                    'montant' => 180.00
                ]
            ]
        ],
        [
            'prestation_id' => 2,
            'quantite' => 1,
            'prix_unitaire' => 300.00,
            'designation' => 'Prestation de test 2',
            'taxes' => [
                [
                    'taxe_id' => 1,
                    'taux' => 18,
                    'montant' => 54.00
                ]
            ]
        ]
    ],
    'paiement' => [
        'moyen_paiement_id' => 3,
        'date_paiement' => '2025-12-19',
        'reference' => 'VIR-TEST-20251219',
        'notes' => 'Paiement de test par virement'
    ]
];

echo "Données de test préparées:\n";
echo "  Type: {$data['type_tiers']}\n";
echo "  Tiers ID: {$data['tiers_id']}\n";
echo "  Nombre de prestations: " . count($data['prestations']) . "\n";
echo "  Moyen de paiement ID: {$data['paiement']['moyen_paiement_id']}\n\n";

try {
    // Créer une instance du service
    $service = app(FactureCreationPaiementService::class);

    echo "Appel du service creerEtPayerFacture...\n\n";

    // Appeler la méthode
    $result = $service->creerEtPayerFacture($data);

    echo "✓ SUCCÈS!\n\n";

    echo "=== RÉSULTAT ===\n";
    echo "Message: {$result['message']}\n\n";

    echo "FACTURE:\n";
    echo "  ID: {$result['facture']->id}\n";
    echo "  Numéro: {$result['facture']->numero_facture}\n";
    echo "  Montant HT: {$result['facture']->montant_ht}\n";
    echo "  Montant TVA: {$result['facture']->montant_tva}\n";
    echo "  Montant TTC: {$result['facture']->montant_ttc}\n";
    echo "  État validation: {$result['facture']->etat_validation_interne}\n";
    echo "  État paiement: {$result['facture']->etat_paiement}\n";
    echo "  Montant payé: {$result['facture']->montant_paye}\n";
    echo "  Montant restant: {$result['facture']->montant_restant}\n\n";

    echo "PAIEMENT:\n";
    echo "  ID: {$result['paiement']->id}\n";
    echo "  Montant: {$result['paiement']->montant}\n";
    echo "  Type: {$result['paiement']->type}\n";
    echo "  État: {$result['paiement']->etat}\n";
    echo "  Date: {$result['paiement']->date_paiement}\n";
    echo "  Référence: {$result['paiement']->reference}\n\n";

    echo "ÉCRITURE FACTURE:\n";
    echo "  ID: {$result['ecriture_facture']->id}\n";
    echo "  Identifiant: {$result['ecriture_facture']->identifiant}\n";
    echo "  Journal: {$result['ecriture_facture']->journal->code}\n";
    echo "  Total débit: {$result['ecriture_facture']->total_debit}\n";
    echo "  Total crédit: {$result['ecriture_facture']->total_credit}\n";
    echo "  Est équilibrée: " . ($result['ecriture_facture']->est_equilibree ? 'OUI' : 'NON') . "\n\n";

    echo "ÉCRITURE PAIEMENT:\n";
    echo "  ID: {$result['ecriture_paiement']->id}\n";
    echo "  Identifiant: {$result['ecriture_paiement']->identifiant}\n";
    echo "  Journal: {$result['ecriture_paiement']->journal->code}\n";
    echo "  Total débit: {$result['ecriture_paiement']->total_debit}\n";
    echo "  Total crédit: {$result['ecriture_paiement']->total_credit}\n";
    echo "  Est équilibrée: " . ($result['ecriture_paiement']->est_equilibree ? 'OUI' : 'NON') . "\n\n";

    echo "=== TEST RÉUSSI ===\n";

} catch (\Illuminate\Validation\ValidationException $e) {
    echo "✗ ERREUR DE VALIDATION:\n";
    foreach ($e->errors() as $field => $errors) {
        echo "  {$field}:\n";
        foreach ($errors as $error) {
            echo "    - {$error}\n";
        }
    }
} catch (\Exception $e) {
    echo "✗ ERREUR:\n";
    echo "  Message: {$e->getMessage()}\n";
    echo "  Fichier: {$e->getFile()}:{$e->getLine()}\n\n";
    echo "  Trace:\n";
    echo $e->getTraceAsString();
}
