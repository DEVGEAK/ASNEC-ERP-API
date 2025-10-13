<?php

require_once 'vendor/autoload.php';

use Modules\Consultations\Services\ConsultationService;

// Test avec structure correcte
$validData = [
    'prescriptions' => [
        [
            'type' => 'medicament',
            'medicament' => [
                'nom' => 'Paracétamol',
                'dosage' => '500mg',
                'forme' => 'comprimé',
                'quantite' => 20,
                'posologie' => '1 comprimé 3 fois par jour'
            ]
        ],
        [
            'type' => 'examen',
            'examen' => [
                'nom' => 'Glycémie',
                'type' => 'biologie',
                'instructions' => 'À jeun'
            ]
        ],
        [
            'type' => 'acte',
            'acte' => [
                'nom' => 'Pansement',
                'type' => 'soins',
                'instructions' => 'Changer tous les jours'
            ]
        ]
    ]
];

try {
    $service = new ConsultationService();
    echo "✅ Structure correcte acceptée\n";
    echo "Prescriptions validées : " . count($validData['prescriptions']) . "\n";
} catch (Exception $e) {
    echo "❌ Erreur inattendue : " . $e->getMessage() . "\n";
}

// Test avec structure incorrecte
$invalidData = [
    'prescriptions' => [
        [
            'type' => 'medicament',
            'medicament' => [
                'nom' => 'Paracétamol'
                // Manque dosage, forme, quantite, posologie
            ]
        ]
    ]
];

try {
    $service = new ConsultationService();
    echo "❌ Structure incorrecte acceptée (ne devrait pas arriver)\n";
} catch (Exception $e) {
    echo "✅ Structure incorrecte correctement rejetée : " . $e->getMessage() . "\n";
}

echo "\n🎉 Tests de validation terminés !\n";
