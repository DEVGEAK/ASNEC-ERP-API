<?php

/**
 * Exemple d'utilisation du CRUD AssistantConsultation
 * 
 * Ce fichier montre comment utiliser le service AssistantConsultation
 * pour créer, lire, mettre à jour et supprimer des assistants de consultation.
 */

use Asnec\Referentiels\App\Services\AssistantConsultationService;
use Asnec\Referentiels\App\Models\AssistantConsultation;

// Initialisation du service (Laravel IoC)
$assistantService = app(AssistantConsultationService::class);

// ====================================================================
// EXEMPLE 1: Créer un assistant de consultation simple
// ====================================================================

$dataSimple = [
    'nom' => 'Assistant Paludisme Simple',
    'description' => 'Assistant pour le diagnostic et traitement du paludisme simple non compliqué',
    'actif' => true,
    'pathologie_id' => 1, // ID de la pathologie "Paludisme"
    'symptomes' => [
        [
            'symptome_id' => 1, // ID du symptôme "Fièvre"
            'poids' => 3.00,
            'presence_obligatoire' => true,
            'ordre_importance' => 1,
            'commentaire' => 'Fièvre élevée caractéristique du paludisme'
        ],
        [
            'symptome_id' => 2, // ID du symptôme "Céphalées"
            'poids' => 1.50,
            'presence_obligatoire' => false,
            'ordre_importance' => 2
        ]
    ]
];

$assistant = $assistantService->createAssistantConsultation($dataSimple);
echo "Assistant créé avec l'ID: {$assistant->id}\n";

// ====================================================================
// EXEMPLE 2: Créer un assistant de consultation complet avec protocole
// ====================================================================

$dataComplet = [
    // Informations de base
    'nom' => 'Assistant Paludisme Complet',
    'description' => 'Assistant complet pour le diagnostic et traitement du paludisme avec protocole thérapeutique',
    'actif' => true,
    
    // Pathologie
    'pathologie_id' => 1,
    
    // Proposition hypothèse
    'type_presomption' => 'MOYENNE',
    'score_seuil' => 2.50,
    
    // Symptômes avec poids
    'symptomes' => [
        [
            'symptome_id' => 1, // Fièvre
            'poids' => 3.00,
            'presence_obligatoire' => true,
            'ordre_importance' => 1,
            'commentaire' => 'Fièvre > 38.5°C'
        ],
        [
            'symptome_id' => 2, // Céphalées
            'poids' => 1.50,
            'presence_obligatoire' => false,
            'ordre_importance' => 2
        ],
        [
            'symptome_id' => 3, // Frissons
            'poids' => 2.00,
            'presence_obligatoire' => false,
            'ordre_importance' => 3
        ],
        [
            'symptome_id' => 4, // Courbatures
            'poids' => 1.00,
            'presence_obligatoire' => false,
            'ordre_importance' => 4
        ]
    ],
    
    // Informations du protocole
    'source_id' => 1, // Source OMS
    'version_protocole_id' => 1, // Version 2023
    
    // Médicaments (prescriptions)
    'medicaments' => [
        [
            'prestation_id' => 10, // Artémether-Luméfantrine
            'posologie' => '4 comprimés en 1 prise, puis 4 comprimés après 8h, puis 4 comprimés matin et soir pendant 2 jours',
            'duree_jours' => 3,
            'voie_administration' => 'ORALE',
            'condition_prescription' => 'Si poids > 35kg'
        ],
        [
            'prestation_id' => 11, // Paracétamol
            'posologie' => '1g toutes les 6 heures si fièvre',
            'duree_jours' => 5,
            'voie_administration' => 'ORALE',
            'condition_prescription' => 'En cas de fièvre > 38°C'
        ]
    ],
    
    // Examens à prescrire
    'examens' => [
        [
            'prestation_id' => 20, // Goutte épaisse
            'renseignements_cliniques' => 'Fièvre depuis 3 jours',
            'indication' => 'Confirmation du diagnostic de paludisme',
            'niveau_priorite' => 'URGENT',
            'ordre' => 1
        ],
        [
            'prestation_id' => 21, // NFS
            'renseignements_cliniques' => 'Suspicion de paludisme',
            'indication' => 'Évaluation de l\'anémie',
            'niveau_priorite' => 'NORMAL',
            'ordre' => 2
        ]
    ],
    
    // Soins à effectuer
    'soins' => [
        [
            'prestation_id' => 30, // Surveillance température
            'instruction_specifique' => 'Prendre la température toutes les 4 heures',
            'frequence_par_jour' => 6,
            'duree_jours' => 3,
            'niveau_priorite' => 'NORMAL',
            'ordre' => 1
        ],
        [
            'prestation_id' => 31, // Surveillance hydratation
            'instruction_specifique' => 'Assurer une hydratation adéquate (2L/jour minimum)',
            'frequence_par_jour' => 1,
            'duree_jours' => 5,
            'niveau_priorite' => 'NORMAL',
            'ordre' => 2
        ]
    ],
    
    // Médicaments alternatifs en cas d'allergie ou d'indisponibilité
    'medicaments_alternatifs' => [12, 13, 14] // IDs des prestations alternatives
];

$assistantComplet = $assistantService->createAssistantConsultation($dataComplet);
echo "Assistant complet créé avec l'ID: {$assistantComplet->id}\n";

// ====================================================================
// EXEMPLE 3: Récupérer tous les assistants de consultation
// ====================================================================

$tousLesAssistants = $assistantService->getAllAssistantConsultations();
echo "Nombre total d'assistants: " . $tousLesAssistants->count() . "\n";

foreach ($tousLesAssistants as $assist) {
    echo "- {$assist->nom} (Actif: " . ($assist->actif ? 'Oui' : 'Non') . ")\n";
}

// ====================================================================
// EXEMPLE 4: Récupérer uniquement les assistants actifs
// ====================================================================

$assistantsActifs = $assistantService->getActiveAssistantConsultations();
echo "Nombre d'assistants actifs: " . $assistantsActifs->count() . "\n";

// ====================================================================
// EXEMPLE 5: Récupérer un assistant spécifique avec toutes ses relations
// ====================================================================

$assistantDetail = $assistantService->getAllAssistantConsultations($assistantComplet->id);

echo "Détails de l'assistant:\n";
echo "Nom: {$assistantDetail->nom}\n";
echo "Description: {$assistantDetail->description}\n";
echo "Actif: " . ($assistantDetail->actif ? 'Oui' : 'Non') . "\n";

// Afficher les propositions d'hypothèses
foreach ($assistantDetail->propositionHypotheses as $proposition) {
    echo "\nProposition d'hypothèse:\n";
    echo "- Pathologie: {$proposition->pathologie->nom}\n";
    echo "- Type présomption: {$proposition->type_presomption}\n";
    echo "- Score seuil: {$proposition->score_seuil}\n";
    
    echo "- Symptômes:\n";
    foreach ($proposition->symptomes as $symptome) {
        echo "  * {$symptome->nom} (Poids: {$symptome->pivot->poids}, ";
        echo "Obligatoire: " . ($symptome->pivot->presence_obligatoire ? 'Oui' : 'Non') . ")\n";
    }
}

// Afficher les protocoles
foreach ($assistantDetail->protocoles as $protocole) {
    echo "\nProtocole:\n";
    echo "- Nom: {$protocole->nom}\n";
    echo "- Source: " . ($protocole->sourceProtocole->nom ?? 'N/A') . "\n";
    echo "- Version: " . ($protocole->versionProtocole->nom ?? 'N/A') . "\n";
    
    echo "- Prescriptions ({$protocole->prescriptions->count()}):\n";
    foreach ($protocole->prescriptions as $prescription) {
        echo "  * {$prescription->prestation->nom}: {$prescription->posologie}\n";
    }
    
    echo "- Examens ({$protocole->examens->count()}):\n";
    foreach ($protocole->examens as $examen) {
        echo "  * {$examen->prestation->nom} (Priorité: {$examen->niveau_priorite})\n";
    }
    
    echo "- Soins ({$protocole->soins->count()}):\n";
    foreach ($protocole->soins as $soin) {
        echo "  * {$soin->prestation->nom}: {$soin->instruction_specifique}\n";
    }
}

// ====================================================================
// EXEMPLE 6: Rechercher des assistants
// ====================================================================

$resultatRecherche = $assistantService->searchAssistantConsultations('paludisme');
echo "\nRésultats de recherche pour 'paludisme': {$resultatRecherche->count()}\n";

// ====================================================================
// EXEMPLE 7: Mettre à jour un assistant
// ====================================================================

$dataUpdate = [
    'nom' => 'Assistant Paludisme Complet - Mis à jour',
    'description' => 'Description mise à jour avec nouvelles directives 2024',
    'actif' => true,
    // Vous pouvez mettre à jour n'importe quel champ, y compris symptômes, médicaments, etc.
    'symptomes' => [
        [
            'symptome_id' => 1,
            'poids' => 3.50, // Poids augmenté
            'presence_obligatoire' => true,
            'ordre_importance' => 1
        ],
        [
            'symptome_id' => 5, // Nouveau symptôme ajouté
            'poids' => 1.20,
            'presence_obligatoire' => false,
            'ordre_importance' => 5
        ]
    ]
];

$assistantMisAJour = $assistantService->updateAssistantConsultation($dataUpdate, $assistantComplet->id);
echo "Assistant mis à jour: {$assistantMisAJour->nom}\n";

// ====================================================================
// EXEMPLE 8: Activer/désactiver un assistant
// ====================================================================

// Désactiver
$assistantToggle = $assistantService->toggleActif($assistantComplet->id);
echo "Statut après toggle: " . ($assistantToggle->actif ? 'Actif' : 'Inactif') . "\n";

// Réactiver
$assistantToggle = $assistantService->toggleActif($assistantComplet->id);
echo "Statut après second toggle: " . ($assistantToggle->actif ? 'Actif' : 'Inactif') . "\n";

// ====================================================================
// EXEMPLE 9: Utiliser les scopes du modèle directement
// ====================================================================

// Récupérer uniquement les assistants actifs avec le scope
$assistantsActifsDirects = AssistantConsultation::actif()->get();
echo "\nAssistants actifs (via scope): {$assistantsActifsDirects->count()}\n";

// Récupérer uniquement les assistants inactifs
$assistantsInactifs = AssistantConsultation::inactif()->get();
echo "Assistants inactifs: {$assistantsInactifs->count()}\n";

// Recherche avec scope
$assistantsRecherche = AssistantConsultation::search('paludisme')->get();
echo "Résultats recherche (via scope): {$assistantsRecherche->count()}\n";

// Combinaison de scopes
$assistantsActifsRecherche = AssistantConsultation::actif()->search('paludisme')->get();
echo "Assistants actifs correspondant à 'paludisme': {$assistantsActifsRecherche->count()}\n";

// ====================================================================
// EXEMPLE 10: Supprimer un assistant (soft delete)
// ====================================================================

$assistantService->deleteAssistantConsultation($assistant->id);
echo "\nAssistant supprimé (soft delete): {$assistant->id}\n";

// Vérifier que l'assistant est bien supprimé
$assistantsSansSupprimes = AssistantConsultation::all();
echo "Assistants non supprimés: {$assistantsSansSupprimes->count()}\n";

// Récupérer y compris les supprimés
$tousYComprisSupprime = AssistantConsultation::withTrashed()->get();
echo "Tous les assistants (y compris supprimés): {$tousYComprisSupprime->count()}\n";

// ====================================================================
// EXEMPLE 11: Gestion des erreurs
// ====================================================================

try {
    // Tentative de récupération d'un assistant inexistant
    $assistantInexistant = $assistantService->getAllAssistantConsultations(99999);
} catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
    echo "\nErreur: Assistant introuvable\n";
}

try {
    // Tentative de création avec données invalides
    $dataInvalide = [
        'nom' => '', // Nom vide
        'pathologie_id' => 99999, // Pathologie inexistante
        'symptomes' => [] // Pas de symptômes
    ];
    $assistantInvalide = $assistantService->createAssistantConsultation($dataInvalide);
} catch (\Exception $e) {
    echo "Erreur lors de la création: {$e->getMessage()}\n";
}

// ====================================================================
// RÉSUMÉ DES BONNES PRATIQUES
// ====================================================================

/**
 * BONNES PRATIQUES:
 * 
 * 1. Toujours utiliser le service au lieu du modèle directement pour les opérations CRUD
 * 2. Les transactions sont gérées automatiquement par le service
 * 3. Les relations sont chargées automatiquement (eager loading)
 * 4. Utiliser les scopes pour des requêtes personnalisées
 * 5. Gérer les erreurs avec try-catch
 * 6. Valider les données en amont avec les Request classes dans les contrôleurs
 * 7. Le soft delete permet de conserver l'historique
 * 8. Les timestamps (created_at, updated_at) sont gérés automatiquement
 * 9. Les champs created_by et updated_by sont remplis automatiquement par le service
 * 10. Utiliser toggleActif() plutôt que de mettre à jour manuellement le champ actif
 */

