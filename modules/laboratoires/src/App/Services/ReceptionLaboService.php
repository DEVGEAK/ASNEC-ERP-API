<?php

namespace Asnec\Laboratoires\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Facades\ASNEC;
use Asnec\Laboratoires\App\Models\PrescriptionExamen;
use Asnec\Laboratoires\App\Models\ExamenPrescrit;
use Asnec\Raa\App\Models\Assurance;
use Asnec\Raa\App\Models\AssurancePrestation;
use Asnec\Raa\App\Models\Facture;
use Asnec\Raa\App\Models\Patient;
use Asnec\Raa\App\Models\PrestationTarification;
use Asnec\Raa\App\Models\Reception;
use Asnec\Raa\App\Models\TypePatient;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ReceptionLaboService
{
    use AuthUserTrait;

    /**
     * Créer une réception avec prescription d'examens
     *
     * @param array $receptionData
     * @param array $prescriptionData
     * @param array $examensPrescrits
     * @return mixed
     */
    public function createReceptionWithPrescription(array $receptionData, array $prescriptionData, array $examensPrescrits): mixed
    {
        DB::beginTransaction();
        try {
            // Créer la réception
            $reception = new Reception();
            $reception->date_reception = $receptionData['date_reception'];
            $reception->patient_id = $receptionData['patient_id'] ?? null;
            $reception->structure_partenaire_id = $receptionData['structure_partenaire_id'] ?? null;
            $reception->numero_ticket = ASNEC::generateTicketNumber();
            $reception->nep = ASNEC::generateNEP();
            $reception->department_id = $this->getDepartmentId();
            $reception->status = "NC";
            $reception->created_by = $this->getAuthenticatedUserId();
            $reception->save();

            // Créer la prescription d'examen
            $prescription = new PrescriptionExamen();
            $prescription->code = ASNEC::generatePrescriptionCode();
            $prescription->prescripteur_id = $prescriptionData['prescripteur_id'] ?? null;
            $prescription->prescripteur = $prescriptionData['prescripteur'] ?? null;
            $prescription->telephone_prescripteur = $prescriptionData['telephone_prescripteur'] ?? null;
            $prescription->consultation_id = $prescriptionData['consultation_id'] ?? null;
            $prescription->reception_id = $reception->id;
            $prescription->date_prescription = $prescriptionData['date_prescription'] ?? now();
            $prescription->renseignements_cliniques = $prescriptionData['renseignements_cliniques'] ?? null;
            $prescription->diagnostic_provisoire = $prescriptionData['diagnostic_provisoire'] ?? null;
            $prescription->traitement_en_cours = $prescriptionData['traitement_en_cours'] ?? null;
            $prescription->niveau_priorite = $prescriptionData['niveau_priorite'] ?? 'NORMAL';
            $prescription->statut_paiement = $prescriptionData['statut_paiement'] ?? 'NON_PAYE';
            $prescription->statut = $prescriptionData['statut'] ?? 'ENREGISTREE';
            $prescription->created_by = $this->getAuthenticatedUserId();
            $prescription->save();

            // Créer les examens prescrits
            foreach ($examensPrescrits as $examen) {
                $examenPrescrit = new ExamenPrescrit();
                $examenPrescrit->prestation_id = $examen['prestation_id'];
                $examenPrescrit->prescription_examen_id = $prescription->id;
                $examenPrescrit->statut = $examen['statut'] ?? 'DEMANDE';
                $examenPrescrit->created_by = $this->getAuthenticatedUserId();
                $examenPrescrit->save();
            }

            // Créer les factures selon le type de patient
            if (isset($receptionData['patient_id']) && !empty($examensPrescrits)) {
                $this->createFacturesForPatient($receptionData['patient_id'], $reception->id, $examensPrescrits);
            }

            DB::commit();

            return $reception->load([
                "patient.personne",
                "factures" => [
                    "prestations.tarifications"
                ],
                "prescriptions_examens" => [
                    "examens_prescrits.prestation"
                ]
            ]);

        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Créer les factures selon le type de patient
     *
     * @param int $patientId
     * @param int $receptionId
     * @param array $examensPrescrits
     * @return void
     */
    private function createFacturesForPatient(int $patientId, int $receptionId, array $examensPrescrits): void
    {
        $type_patient = TypePatient::where('patient_id', $patientId)
            ->latest('created_at')
            ->first();

        if (!$type_patient) {
            return;
        }

        $type = $type_patient->type;

        // Convertir les examens prescrits en format prestations pour la facturation
        $prestations = collect($examensPrescrits)->map(function ($examen) {
            return [
                'id' => $examen['prestation_id'],
                'quantity' => $examen['quantity'] ?? 1
            ];
        })->toArray();

        // Logique pour les patients assurés
        if ($type == "assuré") {
            $assurance = Assurance::where('patient_id', $patientId)
                ->latest('created_at')
                ->first();

            if ($assurance && $assurance->is_active && $assurance->taux_globale) {
                $this->createFactureTauxGlobal($patientId, $receptionId, $prestations, $assurance);
            } elseif ($assurance && $assurance->is_active && !$assurance->taux_globale) {
                $this->createFactureTauxPartiel($patientId, $receptionId, $prestations, $assurance);
            } else {
                $this->createFactureStandard($patientId, $receptionId, $prestations);
            }
        }
        // Logique pour les patients abonnés
        elseif ($type == "abonné") {
            $assurance = Assurance::where('patient_id', $patientId)
                ->latest('created_at')
                ->first();

            if ($assurance && $assurance->is_active) {
                $this->createFactureTauxPartiel($patientId, $receptionId, $prestations, $assurance);
            }
        }
        // Logique pour les patients standard
        elseif ($type == "standard") {
            $this->createFactureStandard($patientId, $receptionId, $prestations);
        }
    }

    /**
     * Créer une facture avec taux global
     */
    private function createFactureTauxGlobal(int $patientId, int $receptionId, array $prestations, $assurance): void
    {
        $facture = new Facture();
        $facture->patient_id = $patientId;
        $facture->reception_id = $receptionId;
        $facture->status = "en attente";
        $facture->taux_assurance = $assurance->taux;
        $facture->taux_applicable = "taux global";
        $facture->created_by = $this->getAuthenticatedUserId();

        $montantTotal = 0;
        $prestationsMap = collect($prestations)->mapWithKeys(function ($prestation) use (&$montantTotal) {
            $tarification = PrestationTarification::where('prestation_id', $prestation['id'])
                ->where('status', 'active')
                ->where(function ($query) {
                    $query->whereNull('date_fin')
                        ->orWhere('date_fin', '>=', now());
                })
                ->first();

            $price = $tarification ? $tarification->tarification->price : 0;
            $montantPrestation = $price * $prestation['quantity'];
            $montantTotal += $montantPrestation;

            return [
                $prestation['id'] => [
                    'quantity' => $prestation['quantity'],
                    'montant_prestation' => $montantPrestation,
                ],
            ];
        });

        $facture->montant_total = $montantTotal;
        $facture->part_assureur = round($montantTotal * $assurance->taux / 100, 2);
        $facture->part_client = round($montantTotal - $facture->part_assureur, 2);
        $facture->montant_a_payer = $facture->part_client;
        $facture->save();

        $facture->prestations()->sync($prestationsMap);
    }

    /**
     * Créer une facture avec taux partiel
     */
    private function createFactureTauxPartiel(int $patientId, int $receptionId, array $prestations, $assurance): void
    {
        $facture = new Facture();
        $facture->patient_id = $patientId;
        $facture->reception_id = $receptionId;
        $facture->status = "en attente";
        $facture->taux_applicable = "taux partiel";
        $facture->created_by = $this->getAuthenticatedUserId();

        $montantTotal = 0;
        $partAssureurTotal = 0;
        $prestationsData = [];
        $tauxTotal = 0;
        $nombrePrestations = count($prestations);

        foreach ($prestations as $prestation) {
            $assurancePrestation = AssurancePrestation::where('assurance_id', $assurance->id)
                ->where('prestation_id', $prestation['id'])
                ->first();

            $taux = $assurancePrestation ? ($assurancePrestation->taux ?? 0) : 0;
            $tauxTotal += $taux;

            $tarification = PrestationTarification::where('prestation_id', $prestation['id'])
                ->where('status', 'active')
                ->where(function ($query) {
                    $query->whereNull('date_fin')
                        ->orWhere('date_fin', '>=', now());
                })
                ->first();

            $price = $tarification ? $tarification->tarification->price : 0;
            $montantPrestation = $price * $prestation['quantity'];
            $montantTotal += $montantPrestation;

            $partAssureurPrestation = round($montantPrestation * $taux / 100, 2);
            $partAssureurTotal += $partAssureurPrestation;

            $prestationsData[$prestation['id']] = [
                'quantity' => $prestation['quantity'],
                'taux_applicable' => $taux,
                'montant_prestation' => $montantPrestation,
            ];
        }

        $tauxMoyen = $nombrePrestations > 0 ? round($tauxTotal / $nombrePrestations, 2) : 0;
        $partClient = round($montantTotal - $partAssureurTotal, 2);

        $facture->montant_total = $montantTotal;
        $facture->taux_assurance = $tauxMoyen;
        $facture->part_assureur = $partAssureurTotal;
        $facture->part_client = $partClient;
        $facture->montant_a_payer = $partClient;
        $facture->save();

        $facture->prestations()->sync($prestationsData);
    }

    /**
     * Créer une facture standard
     */
    private function createFactureStandard(int $patientId, int $receptionId, array $prestations): void
    {
        $facture = new Facture();
        $facture->patient_id = $patientId;
        $facture->reception_id = $receptionId;
        $facture->status = "en attente";
        $facture->taux_applicable = "standard";
        $facture->created_by = $this->getAuthenticatedUserId();

        $montantTotal = 0;
        $prestationsMap = collect($prestations)->mapWithKeys(function ($prestation) use (&$montantTotal) {
            $tarification = PrestationTarification::where('prestation_id', $prestation['id'])
                ->where('status', 'active')
                ->where(function ($query) {
                    $query->whereNull('date_fin')
                        ->orWhere('date_fin', '>=', now());
                })
                ->first();

            $price = $tarification ? $tarification->tarification->price : 0;
            $montantPrestation = $price * $prestation['quantity'];
            $montantTotal += $montantPrestation;

            return [
                $prestation['id'] => [
                    'quantity' => $prestation['quantity'],
                    'montant_prestation' => $montantPrestation,
                ],
            ];
        });

        $facture->montant_total = $montantTotal;
        $facture->montant_a_payer = $montantTotal;
        $facture->part_client = $montantTotal;
        $facture->save();

        $facture->prestations()->sync($prestationsMap);
    }

    private array $relations = [
        "patient" => [
            "personne",
            "type_patients",
            "patient_assurances.assurance",
            "patient_assurances" => [
                "assurance" => [
                    "assurance_prestations.prestation",
                    "type_patient",
                    "department"
                ]
            ],
        ],
        "factures" => [
            "reductions.reduction_prestations.prestation",
            "prestations.tarifications"
        ],
        "structure_partenaire",
        "prescriptions_examens" => [
            "examens_prescrits.prestation"
        ],
        "created_by",
        "updated_by"
    ];

    private array $relations2 = [
        "patient" => [
            "personne",
        ],
        "prescriptions_examens" => [
            "examens_prescrits.prestation"
        ],
        "structure_partenaire"
    ];

    /**
     * Récupérer toutes les réceptions avec leurs prescriptions
     *
     * @param int $perPage
     * @param string|null $search
     * @param string|null $statut
     * @param string|null $dateFrom
     * @param string|null $dateTo
     * @return mixed
     */
    public function getAllReceptions(int $perPage = 15, ?string $search = null, ?string $statut = null, ?string $dateFrom = null, ?string $dateTo = null): mixed
    {
        try {
            // Utiliser relations2 pour la liste (plus léger)
            $query = Reception::with($this->relations2);

            // Filtre par recherche
            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('numero_ticket', 'like', "%{$search}%")
                      ->orWhere('nep', 'like', "%{$search}%")
                      ->orWhereHas('patient.personne', function ($subQuery) use ($search) {
                          $subQuery->where('nom', 'like', "%{$search}%")
                                   ->orWhere('prenom', 'like', "%{$search}%")
                                   ->orWhere('telephone', 'like', "%{$search}%");
                      })
                      ->orWhereHas('prescriptions_examens', function ($subQuery) use ($search) {
                          $subQuery->where('code', 'like', "%{$search}%")
                                   ->orWhere('prescripteur', 'like', "%{$search}%")
                                   ->orWhere('telephone_prescripteur', 'like', "%{$search}%");
                      });
                });
            }

            // Filtre par statut de prescription
            if ($statut) {
                $query->whereHas('prescriptions_examens', function ($q) use ($statut) {
                    $q->where('statut', $statut);
                });
            }

            // Filtre par date
            if ($dateFrom) {
                $query->whereDate('date_reception', '>=', $dateFrom);
            }
            if ($dateTo) {
                $query->whereDate('date_reception', '<=', $dateTo);
            }

            // Filtrer par département de l'utilisateur connecté
            $departmentId = $this->getDepartmentId();
            $query->where('department_id', $departmentId);

            return $query->orderBy('created_at', 'desc')->paginate($perPage);

        } catch (Exception $e) {
            throw $e;
        }
    }

    /**
     * Récupérer une réception spécifique avec ses prescriptions
     *
     * @param int $id
     * @return Reception
     * @throws Exception
     */
    public function getReceptionById(int $id): Reception
    {
        try {
            // Utiliser relations complètes pour le détail
            $reception = Reception::with($this->relations)->find($id);

            if (!$reception) {
                throw new Exception('Réception non trouvée');
            }

            // Vérifier que la réception appartient au département de l'utilisateur
            $departmentId = $this->getDepartmentId();
            if ($reception->department_id !== $departmentId) {
                throw new Exception('Accès non autorisé à cette réception');
            }

            return $reception;

        } catch (Exception $e) {
            throw $e;
        }
    }

    /**
     * Rechercher des réceptions avec critères avancés
     *
     * @param array $data
     * @return mixed
     */
    public function searchReceptions(array $data): mixed
    {
        try {
            $query = Reception::with($this->relations);

            // Recherche par nom ou prénom dans la table personnes
            if (!empty($data['nom']) || !empty($data['prenom'])) {
                $query->whereHas('patient.personne', function ($q) use ($data) {
                    if (!empty($data['nom'])) {
                        $nomRecherche = strtolower($data['nom']);
                        $q->where(function($subQuery) use ($nomRecherche) {
                            $subQuery->whereRaw('LOWER(nom) LIKE ?', ['%' . $nomRecherche . '%'])
                                ->orWhereRaw('LOWER(prenom) LIKE ?', ['%' . $nomRecherche . '%']);
                        });
                    }

                    if (!empty($data['prenom'])) {
                        $prenomRecherche = strtolower($data['prenom']);
                        $q->whereRaw('LOWER(prenom) LIKE ?', ['%' . $prenomRecherche . '%']);
                    }
                });
            }

            // Recherche par NIP sur le patient
            if (!empty($data['nip'])) {
                $query->whereHas('patient', function ($q) use ($data) {
                    $q->where('nip', 'LIKE', '%' . $data['nip'] . '%');
                });
            }

            // Recherche par NEP sur la réception
            if (!empty($data['nep'])) {
                $query->where('nep', 'LIKE', '%' . $data['nep'] . '%');
            }

            // Recherche par numéro de ticket sur la réception
            if (!empty($data['numero_ticket'])) {
                $query->where('numero_ticket', 'LIKE', '%' . $data['numero_ticket'] . '%');
            }

            // Recherche par téléphone sur le patient
            if (!empty($data['telephone'])) {
                $query->whereHas('patient', function ($q) use ($data) {
                    $q->where('telephone', 'LIKE', '%' . $data['telephone'] . '%');
                });
            }

            // Recherche par prescripteur
            if (!empty($data['prescripteur'])) {
                $query->whereHas('prescriptions_examens', function ($q) use ($data) {
                    $q->where('prescripteur', 'LIKE', '%' . $data['prescripteur'] . '%')
                      ->orWhere('telephone_prescripteur', 'LIKE', '%' . $data['telephone_prescripteur'] . '%');
                });
            }

            // Recherche par code de prescription
            if (!empty($data['code_prescription'])) {
                $query->whereHas('prescriptions_examens', function ($q) use ($data) {
                    $q->where('code', 'LIKE', '%' . $data['code_prescription'] . '%');
                });
            }

            // Recherche par statut de prescription
            if (!empty($data['statut_prescription'])) {
                $query->whereHas('prescriptions_examens', function ($q) use ($data) {
                    $q->where('statut', $data['statut_prescription']);
                });
            }

            // Recherche par numéro de pièce d'identité
            if (!empty($data['numero_piece_identite'])) {
                $query->whereHas('patient.personne', function ($q) use ($data) {
                    $q->where('numero_piece_identite', 'LIKE', '%' . $data['numero_piece_identite'] . '%');
                });
            }

            // Recherche par date de naissance
            if (!empty($data['date_naissance'])) {
                $query->whereHas('patient.personne', function ($q) use ($data) {
                    $q->whereDate('date_naissance', $data['date_naissance']);
                });
            }

            // Recherche par sexe
            if (!empty($data['sexe'])) {
                $query->whereHas('patient.personne', function ($q) use ($data) {
                    $q->where('sexe', $data['sexe']);
                });
            }

            // Recherche par plage de dates de création
            if (!empty($data['date_debut']) && !empty($data['date_fin'])) {
                $query->whereBetween('created_at', [$data['date_debut'], $data['date_fin']]);
            }

            // Recherche par plage de dates de réception
            if (!empty($data['date_reception_debut']) && !empty($data['date_reception_fin'])) {
                $query->whereBetween('date_reception', [$data['date_reception_debut'], $data['date_reception_fin']]);
            }

            // Filtrer par département de l'utilisateur connecté
            $departmentId = $this->getDepartmentId();
            $query->where('department_id', $departmentId);

            return $query->orderBy('created_at', 'desc')->get();

        } catch (Exception $e) {
            throw $e;
        }
    }

    /**
     * Récupérer les réceptions des 30 derniers jours
     *
     * @return mixed
     */
    public function showToDaysReceptions(): mixed
    {
        try {
            $thirtyDaysAgo = now()->subDays(30)->startOfDay();
            $departmentId = $this->getDepartmentId();

            $receptions = Reception::with($this->relations2)
                ->where('created_at', '>=', $thirtyDaysAgo)
                ->where('department_id', $departmentId)
                ->orderBy('created_at', 'desc')
                ->orderBy('updated_at', 'desc')
                ->get();

            return $receptions;

        } catch (Exception $e) {
            throw $e;
        }
    }

    /**
     * Mettre à jour le statut d'une prescription
     *
     * @param int $prescriptionId
     * @param string $statut
     * @return PrescriptionExamen
     */
    public function updatePrescriptionStatus(int $prescriptionId, string $statut): PrescriptionExamen
    {
        $prescription = PrescriptionExamen::findOrFail($prescriptionId);
        $prescription->statut = $statut;
        $prescription->updated_by = $this->getAuthenticatedUserId();
        $prescription->save();

        return $prescription;
    }

    /**
     * Mettre à jour le statut d'un examen prescrit
     *
     * @param int $examenPrescritId
     * @param string $statut
     * @return ExamenPrescrit
     */
    public function updateExamenPrescritStatus(int $examenPrescritId, string $statut): ExamenPrescrit
    {
        $examenPrescrit = ExamenPrescrit::findOrFail($examenPrescritId);
        $examenPrescrit->statut = $statut;
        $examenPrescrit->updated_by = $this->getAuthenticatedUserId();
        $examenPrescrit->save();

        return $examenPrescrit;
    }
}
