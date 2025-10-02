<?php

/**
 * Exemple d'utilisation du système de réception et prélèvement
 * 
 * Ce fichier montre comment utiliser le ReceptionLaboService pour créer
 * une réception avec prescription d'examens et gestion automatique des factures
 */

namespace Examples;

use Asnec\Laboratoires\App\Services\ReceptionLaboService;

class ReceptionLaboExample
{
    protected ReceptionLaboService $receptionLaboService;

    public function __construct(ReceptionLaboService $receptionLaboService)
    {
        $this->receptionLaboService = $receptionLaboService;
    }

    /**
     * Exemple de création d'une réception avec prescription d'examens
     */
    public function createReceptionWithPrescription()
    {
        // Données de la réception
        $receptionData = [
            'patient_id' => 1, // ID du patient (optionnel)
            'date_reception' => now(),
            'structure_partenaire_id' => null, // ID de la structure partenaire (optionnel)
        ];

        // Données de la prescription
        $prescriptionData = [
            'prescripteur_id' => 1, // ID de l'agent prescripteur (optionnel)
            'prescripteur' => 'Dr. Martin', // Nom du prescripteur (optionnel)
            'telephone_prescripteur' => '+237 123 456 789', // Téléphone du prescripteur (optionnel)
            'consultation_id' => null, // ID de la consultation (optionnel)
            'date_prescription' => now(),
            'renseignements_cliniques' => 'Patient présente des symptômes de fièvre et fatigue',
            'diagnostic_provisoire' => 'Suspicion d\'infection',
            'traitement_en_cours' => 'Antibiotiques',
            'niveau_priorite' => 'NORMAL', // NORMAL, URGENT, TRES_URGENT
            'statut_paiement' => 'NON_PAYE', // NON_PAYE, PARTIEL, PAYE, GRATUIT, PREFERENCE_EXTERIEUR
            'statut' => 'ENREGISTREE', // ENREGISTREE, VALIDEE, EN_ATTENTE_PRELEVEMENT, etc.
        ];

        // Examens prescrits
        $examensPrescrits = [
            [
                'prestation_id' => 1, // ID de la prestation (examen)
                'quantity' => 1,
                'statut' => 'DEMANDE', // DEMANDE, EN_ATTENTE_ANALYSE, etc.
            ],
            [
                'prestation_id' => 2,
                'quantity' => 2,
                'statut' => 'DEMANDE',
            ],
        ];

        try {
            // Créer la réception avec prescription
            $reception = $this->receptionLaboService->createReceptionWithPrescription(
                $receptionData,
                $prescriptionData,
                $examensPrescrits
            );

            echo "Réception créée avec succès !\n";
            echo "NEP: " . $reception->nep . "\n";
            echo "Numéro de ticket: " . $reception->numero_ticket . "\n";
            echo "Code de prescription: " . $reception->prescriptions_examens->first()->code . "\n";

            // Le système aura automatiquement créé les factures selon le type de patient :
            // - Patient assuré avec taux global
            // - Patient assuré avec taux partiel
            // - Patient abonné
            // - Patient standard

            return $reception;

        } catch (\Exception $e) {
            echo "Erreur lors de la création: " . $e->getMessage() . "\n";
            return null;
        }
    }

    /**
     * Exemple de mise à jour du statut d'une prescription
     */
    public function updatePrescriptionStatus($prescriptionId)
    {
        try {
            $prescription = $this->receptionLaboService->updatePrescriptionStatus(
                $prescriptionId,
                'VALIDEE' // Nouveau statut
            );

            echo "Statut de la prescription mis à jour: " . $prescription->statut . "\n";
            return $prescription;

        } catch (\Exception $e) {
            echo "Erreur lors de la mise à jour: " . $e->getMessage() . "\n";
            return null;
        }
    }

    /**
     * Exemple de mise à jour du statut d'un examen prescrit
     */
    public function updateExamenPrescritStatus($examenPrescritId)
    {
        try {
            $examenPrescrit = $this->receptionLaboService->updateExamenPrescritStatus(
                $examenPrescritId,
                'ANALYSE_TERMINEE' // Nouveau statut
            );

            echo "Statut de l'examen prescrit mis à jour: " . $examenPrescrit->statut . "\n";
            return $examenPrescrit;

        } catch (\Exception $e) {
            echo "Erreur lors de la mise à jour: " . $e->getMessage() . "\n";
            return null;
        }
    }
}

/**
 * WORKFLOW COMPLET :
 * 
 * 1. CREATE RECEPTION
 *    - Création d'une réception avec patient_id, date_reception, structure_partenaire_id
 *    - Génération automatique du NEP et numéro de ticket
 *    - Génération automatique du department_id
 * 
 * 2. CREATE PRESCRIPTION EXAMEN
 *    - Création d'une prescription avec code unique
 *    - Liaison avec la réception créée
 *    - Informations cliniques et diagnostic
 * 
 * 3. CREATION EXAMEN_PRESCRIT
 *    - Création des examens prescrits liés à la prescription
 *    - Chaque examen a un statut (DEMANDE par défaut)
 * 
 * 4. CREATION FACTURES AUTOMATIQUE
 *    - Selon le type de patient (assuré, abonné, standard)
 *    - Calcul automatique des taux d'assurance
 *    - Création des factures avec montants calculés
 * 
 * 5. GESTION DES STATUTS
 *    - Mise à jour des statuts de prescription
 *    - Mise à jour des statuts d'examens prescrits
 *    - Suivi du workflow complet
 */
