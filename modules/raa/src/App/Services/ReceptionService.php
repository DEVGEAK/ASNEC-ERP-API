<?php

namespace Asnec\Raa\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Facades\ASNEC;
use Asnec\Raa\App\Interfaces\ReceptionInterface;
use Asnec\Raa\App\Models\Admission;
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

class ReceptionService implements ReceptionInterface
{
    use AuthUserTrait;
    private array $relations = [
        "patient"=>[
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
        "factures"=>[
            "reductions.reduction_prestations.prestation",
            "prestations.tarifications"
        ],
        "structure_reference",
        "archived_by",
        "admissions.department",
        "created_by",
        "updated_by",
        "parent",
        "enfants"
    ];

    private array $relations2 = [
        "patient"=>[
            "personne",
        ],
        "admissions.department",
    ];

    public $new_admission;

    public function getAllReceptions(int $id = null)
    {
        try {
            // Utiliser relations2 pour la liste (plus léger)
            // Utiliser relations pour le détail (plus complet)
            $relations = $id ? $this->relations : $this->relations2;
            $data = Reception::with($relations);
            
            if ($id) {
                return $data->findOrFail($id);
            }
            return $data->get();
        }catch (\Exception $e){
            throw $e;
        }
    }
    /**
     * @param array $receptionData
     * @param array $prestations
     * @param array $admissionData
     * @return mixed
     */

    public function createReception(array $receptionData, array $prestations, array $admissionData): mixed
    {
        DB::beginTransaction();
        try {
            // Créer la réception
            $reception = new Reception();
            $reception->date_reception = $receptionData['date_reception'];
            $reception->patient_id = $receptionData['patient_id'] ?? null; // Optionnel
            $reception->numero_personne_contact = $receptionData['numero_personne_contact'] ?? null;
            $reception->nom_personne_contact = $receptionData['nom_personne_contact'] ?? null;
            $reception->parent_id = $receptionData['parent_id'] ?? null; // Optionnel
            $reception->relation = $receptionData['relation'] ?? null;
            $reception->reference_motif = $receptionData['reference_motif'] ?? null;
            $reception->reference_motif_id = $receptionData['reference_motif_id'] ?? null;
            $reception->reference_structure_id = $receptionData['reference_structure_id'] ?? null;
            $reception->structure_partenaire_id = $receptionData['structure_partenaire_id'] ?? null;
            $reception->department_id = $this->getDepartmentId();

            $reception->type_arrive = $receptionData['type_arrive'] ?? null;
            $reception->numero_ticket = ASNEC::generateTicketNumber();
            $reception->created_by = $this->getAuthenticatedUserId();

            $reception->urgence_motif = $receptionData['urgence_motif'];
            $reception->urgence_provenance = $receptionData['urgence_provenance'] ?? null;
            $reception->urgence_etat_patient = $receptionData['urgence_etat_patient'] ?? null;
            $reception->urgence_motif_id = $receptionData['urgence_motif_id'] ?? null;

            if(isset($receptionData['urgence_motif_id'])  || isset($receptionData['urgence_motif'])){
                $reception->urgence = true;
            }


            /**
             * Ce traitement est pour les anciens cas (Patient suivi)
             */
            if ($receptionData['parent_id'] !== null) {
                $reception_find = Reception::where("id", $receptionData['parent_id'])->first();
                $admission = Admission::where("reception_id", $receptionData['parent_id'])->first();

                $reception->nep = null;
                $reception->status = "AC";
                $reception->parent_id = $receptionData['parent_id']; // ou autre logique selon votre besoin
                $reception->nom_personne_contact = $reception_find->nom_personne_contact;
                $reception->relation = $reception_find->relation;
                $reception->numero_personne_contact = $reception_find->numero_personne_contact;
                $reception->save();

                $new_admission = new Admission();
                $new_admission->type_admission = "Ordinaire";
                $new_admission->reception_id = $reception->id;
                $new_admission->patient_id = $receptionData['patient_id'] ?? null;
                $new_admission->department_id = $admission->department_id;
                $new_admission->consultation_id = $admission->consultation_id;
                $new_admission->save();
            } else {
                $reception->nep = ASNEC::generateNEP();
                $reception->status = "NC";
                $reception->save();
            }


            // Si patient_id est présent, rechercher le type de patient
            if (isset($receptionData['patient_id'])) {
                $type_patient = TypePatient::where('patient_id', $receptionData['patient_id'])
                    ->latest('created_at')
                    ->first();

                if ($type_patient) {
                    $type = $type_patient->type;

                    // Vérifier que les prestations sont renseignées et non vides avant toute création de facture
                    if (!empty($prestations)) {
                        // Logique pour les patients assurés
                        if ($type == "assuré") {
                            $assurance = Assurance::where('patient_id', $receptionData['patient_id'])
                                ->latest('created_at')
                                ->first();

                            if ($assurance && $assurance->is_active && $assurance->taux_globale) {
                                // Création de la facture avec taux global
                                $facture = new Facture();
                                $facture->patient_id = $receptionData['patient_id'];
                                $facture->reception_id = $reception->id;
                                $facture->status = "en attente";
                                $facture->taux_assurance = $assurance->taux;
                                $facture->taux_applicable = "taux global";
                                $facture->created_by = $this->getAuthenticatedUserId();

                                // Initialiser le montant total
                                $montantTotal = 0;

                                // Calculer le montant total sans appliquer le taux
                                $prestationsMap = collect($prestations)->mapWithKeys(function ($prestation) use (&$montantTotal) {
                                    // Récupérer la tarification active pour chaque prestation
                                    $tarification = PrestationTarification::where('prestation_id', $prestation['id'])
                                        ->where('status', 'active')
                                        ->where(function ($query) {
                                            $query->whereNull('date_fin')
                                                ->orWhere('date_fin', '>=', now());
                                        })
                                        ->first();

                                    // Calcul du montant total pour cette prestation (quantité * prix unitaire)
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

                                // Calculer les parts assureur et client
                                $facture->montant_total = $montantTotal;
                                $facture->part_assureur = round($montantTotal * $assurance->taux / 100, 2);
                                $facture->part_client = round($montantTotal - $facture->part_assureur, 2);
                                $facture->montant_a_payer = $facture->part_client;

                                // Enregistrer la facture
                                $facture->save();

                                // Synchroniser les prestations avec la facture
                                $facture->prestations()->sync($prestationsMap);
                            } elseif ($assurance && $assurance->is_active && !$assurance->taux_globale) {
                                // Patient assuré avec taux partiel/par prestation
                                $facture = new Facture();
                                $facture->patient_id = $receptionData['patient_id'];
                                $facture->reception_id = $reception->id;
                                $facture->status = "en attente";
                                $facture->taux_applicable = "taux partiel";
                                $facture->created_by = $this->getAuthenticatedUserId();

                                $montantTotal = 0;
                                $partAssureurTotal = 0;
                                $prestationsData = [];
                                $tauxTotal = 0;
                                $nombrePrestations = count($prestations);

                                // Calcul des prestations et leurs taux
                                foreach ($prestations as $prestation) {
                                    // Récupération du taux d'assurance pour la prestation
                                    $assurancePrestation = AssurancePrestation::where('assurance_id', $assurance->id)
                                        ->where('prestation_id', $prestation['id'])
                                        ->first();

                                    $taux = $assurancePrestation ? ($assurancePrestation->taux ?? 0) : 0;
                                    $tauxTotal += $taux; // Accumulation pour calcul de moyenne

                                    // Récupération de la tarification active
                                    $tarification = PrestationTarification::where('prestation_id', $prestation['id'])
                                        ->where('status', 'active')
                                        ->where(function ($query) {
                                            $query->whereNull('date_fin')
                                                ->orWhere('date_fin', '>=', now());
                                        })
                                        ->first();

                                    // Calcul du montant de la prestation
                                    $price = $tarification ? $tarification->tarification->price : 0;
                                    $montantPrestation = $price * $prestation['quantity'];
                                    $montantTotal += $montantPrestation;

                                    // Calcul de la part assureur pour cette prestation spécifique
                                    $partAssureurPrestation = round($montantPrestation * $taux / 100, 2);
                                    $partAssureurTotal += $partAssureurPrestation;

                                    // Stocker les données de la prestation pour la sync plus tard
                                    $prestationsData[$prestation['id']] = [
                                        'quantity' => $prestation['quantity'],
                                        'taux_applicable' => $taux,
                                        'montant_prestation' => $montantPrestation,
                                    ];
                                }

                                // Calcul du taux moyen des prestations
                                $tauxMoyen = $nombrePrestations > 0 ? round($tauxTotal / $nombrePrestations, 2) : 0;

                                // Calcul des parts assureur et client
                                $partClient = round($montantTotal - $partAssureurTotal, 2);

                                // Sauvegarde des données dans la facture
                                $facture->montant_total = $montantTotal;
                                $facture->taux_assurance = $tauxMoyen; // Taux moyen des prestations
                                $facture->part_assureur = $partAssureurTotal;
                                $facture->part_client = $partClient; // Montant que le patient doit payer
                                $facture->montant_a_payer = $partClient;
                                $facture->save();

                                // Synchroniser les prestations avec la facture sans le champ 'part_assureur'
                                $facture->prestations()->sync($prestationsData);
                            } else {
                                // Si le patient est assuré mais que l'assurance n'est pas active, facture standard
                                $facture = new Facture();
                                $facture->patient_id = $receptionData['patient_id'];
                                $facture->reception_id = $reception->id;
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
                        }
                        // Logique pour les patients abonnés
                        elseif ($type == "abonné") {
                            $assurance = Assurance::where('patient_id', $receptionData['patient_id'])
                                ->latest('created_at')
                                ->first();

                            if ($assurance && $assurance->is_active) {
                                // Création de la facture
                                $facture = new Facture();
                                $facture->patient_id = $receptionData['patient_id'];
                                $facture->reception_id = $reception->id;
                                $facture->status = "en attente";
                                $facture->taux_applicable = "taux partiel";
                                $facture->created_by = $this->getAuthenticatedUserId();

                                $montantTotal = 0;
                                $partAssureurTotal = 0;
                                $prestationsData = [];
                                $tauxTotal = 0;
                                $nombrePrestations = count($prestations);

                                // Calcul des prestations et leurs taux
                                foreach ($prestations as $prestation) {
                                    // Récupération du taux d'assurance pour la prestation
                                    $assurancePrestation = AssurancePrestation::where('assurance_id', $assurance->id)
                                        ->where('prestation_id', $prestation['id'])
                                        ->first();

                                    $taux = $assurancePrestation ? ($assurancePrestation->taux ?? 0) : 0;
                                    $tauxTotal += $taux; // Accumulation pour calcul de moyenne

                                    // Récupération de la tarification active
                                    $tarification = PrestationTarification::where('prestation_id', $prestation['id'])
                                        ->where('status', 'active')
                                        ->where(function ($query) {
                                            $query->whereNull('date_fin')
                                                ->orWhere('date_fin', '>=', now());
                                        })
                                        ->first();

                                    // Calcul du montant de la prestation
                                    $price = $tarification ? $tarification->tarification->price : 0;
                                    $montantPrestation = $price * $prestation['quantity'];
                                    $montantTotal += $montantPrestation;

                                    // Calcul de la part assureur pour cette prestation spécifique
                                    $partAssureurPrestation = round($montantPrestation * $taux / 100, 2);
                                    $partAssureurTotal += $partAssureurPrestation;

                                    // Stocker les données de la prestation pour la sync plus tard
                                    $prestationsData[$prestation['id']] = [
                                        'quantity' => $prestation['quantity'],
                                        'taux_applicable' => $taux,
                                        'montant_prestation' => $montantPrestation,
                                    ];
                                }

                                // Calcul du taux moyen des prestations
                                $tauxMoyen = $nombrePrestations > 0 ? round($tauxTotal / $nombrePrestations, 2) : 0;

                                // Calcul des parts assureur et client
                                $partClient = round($montantTotal - $partAssureurTotal, 2);

                                // Sauvegarde des données dans la facture
                                $facture->montant_total = $montantTotal;
                                $facture->taux_assurance = $tauxMoyen; // Taux moyen des prestations
                                $facture->part_assureur = $partAssureurTotal;
                                $facture->part_client = $partClient; // Montant que le patient doit payer
                                $facture->montant_a_payer = $partClient;
                                $facture->save();

                                // Synchroniser les prestations avec la facture sans le champ 'part_assureur'
                                $facture->prestations()->sync($prestationsData);
                            }
                        }
                        // Logique pour les patients standard
                        elseif ($type == "standard") {
                            // Création de la facture
                            $facture = new Facture();
                            $facture->patient_id = $receptionData['patient_id'];
                            $facture->reception_id = $reception->id;
                            $facture->status = "en attente";
                            $facture->taux_applicable = "standard";
                            $facture->created_by = $this->getAuthenticatedUserId();

                            // Initialiser le montant total
                            $montantTotal = 0;

                            // Calculer le montant total des prestations
                            $prestationsMap = collect($prestations)->mapWithKeys(function ($prestation) use (&$montantTotal) {
                                // Récupérer la tarification active pour chaque prestation
                                $tarification = PrestationTarification::where('prestation_id', $prestation['id'])
                                    ->where('status', 'active')
                                    ->where(function ($query) {
                                        $query->whereNull('date_fin')
                                            ->orWhere('date_fin', '>=', now());
                                    })
                                    ->first();

                                // Calcul du montant total pour cette prestation (quantité * prix unitaire)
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

                            // Assigner le montant total et enregistrer la facture
                            $facture->montant_total = $montantTotal;
                            $facture->montant_a_payer = $montantTotal;
                            $facture->part_client = $montantTotal;
                            $facture->save();

                            // Synchroniser les prestations avec la facture
                            $facture->prestations()->sync($prestationsMap);
                        }
                    }
                }
            }

            // Créer l'admission
            if($admissionData['department_id'] != null){
                $admission = new Admission();
                $admission->type_admission = "Ordinaire";
                $admission->reception_id = $reception->id;
                $admission->patient_id = $receptionData['patient_id'] ?? null;
                $admission->department_id = $admissionData['department_id'] ?? null;
                $admission->save();
            }

            DB::commit();

            return $reception->load(["patient.personne", "factures" => [
                "prestations.tarifications"
            ], "admissions.department"]);
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * @param int $id
     * @param array $receptionData
     * @param array $prestations
     * @param array $admissionData
     * @return mixed
     */
    public function updateReception(int $id, array $receptionData, array $prestations = [], array $admissionData = []): mixed
    {
        DB::beginTransaction();
        try {
            $reception = Reception::findOrFail($id);

            // Vérifier si la réception a déjà été traitée
            if ($reception->traite === true) {
                throw new Exception('Cette réception ne peut pas être modifiée car elle a déjà été traitée.');
            }

            // Mettre à jour les champs de la réception
            if (isset($receptionData['date_reception'])) {
                $reception->date_reception = $receptionData['date_reception'];
            }
            if (isset($receptionData['patient_id'])) {
                $reception->patient_id = $receptionData['patient_id'];
            }
            if (isset($receptionData['numero_personne_contact'])) {
                $reception->numero_personne_contact = $receptionData['numero_personne_contact'];
            }
            if (isset($receptionData['nom_personne_contact'])) {
                $reception->nom_personne_contact = $receptionData['nom_personne_contact'];
            }
            if (isset($receptionData['parent_id'])) {
                $reception->parent_id = $receptionData['parent_id'];
            }
            if (isset($receptionData['relation'])) {
                $reception->relation = $receptionData['relation'];
            }
            if (isset($receptionData['reference_motif'])) {
                $reception->motif_reference = $receptionData['reference_motif'];
            }
            if (isset($receptionData['reference_motif_id'])) {
                $reception->motif_reference_id = $receptionData['reference_motif_id'];
            }
            if (isset($receptionData['urgence_motif_id'])) {
                $reception->motif_urgence_id = $receptionData['urgence_motif_id'];
            }
            if (isset($receptionData['reference_structure_id'])) {
                $reception->structure_id_reference = $receptionData['reference_structure_id'];
            }
            if (isset($receptionData['structure_partenaire_id'])) {
                $reception->structure_partenaire_id = $receptionData['structure_partenaire_id'];
            }
            if (isset($receptionData['type_arrive'])) {
                $reception->type_arrive = $receptionData['type_arrive'];
            }
            if (isset($receptionData['status'])) {
                $reception->status = $receptionData['status'];
            }

            $reception->updated_by = $this->getAuthenticatedUserId();
            $reception->save();

            // Mettre à jour l'admission si fournie
            if (!empty($admissionData) && isset($admissionData['department_id'])) {
                $admission = Admission::where('reception_id', $reception->id)->first();
                if ($admission) {
                    $admission->department_id = $admissionData['department_id'];
                    if (isset($admissionData['patient_id'])) {
                        $admission->patient_id = $admissionData['patient_id'];
                    }
                    $admission->save();
                }
            }

            // Mettre à jour les factures si des prestations sont fournies
            if (!empty($prestations) && isset($receptionData['patient_id'])) {
                // Supprimer les anciennes factures
                $reception->factures()->delete();

                // Recréer les factures avec les nouvelles prestations
                $type_patient = TypePatient::where('patient_id', $receptionData['patient_id'])
                    ->latest('created_at')
                    ->first();

                if ($type_patient) {
                    $type = $type_patient->type;

                    // Logique pour les patients assurés
                    if ($type == "assuré") {
                        $assurance = Assurance::where('patient_id', $receptionData['patient_id'])
                            ->latest('created_at')
                            ->first();

                        if ($assurance && $assurance->is_active && $assurance->taux_globale) {
                            $facture = new Facture();
                            $facture->patient_id = $receptionData['patient_id'];
                            $facture->reception_id = $reception->id;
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
                        } elseif ($assurance && $assurance->is_active && !$assurance->taux_globale) {
                            // Patient assuré avec taux partiel/par prestation
                            $facture = new Facture();
                            $facture->patient_id = $receptionData['patient_id'];
                            $facture->reception_id = $reception->id;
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
                                $tauxTotal += $taux; // Accumulation pour calcul de moyenne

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

                            // Calcul du taux moyen des prestations
                            $tauxMoyen = $nombrePrestations > 0 ? round($tauxTotal / $nombrePrestations, 2) : 0;

                            $partClient = round($montantTotal - $partAssureurTotal, 2);

                            $facture->montant_total = $montantTotal;
                            $facture->taux_assurance = $tauxMoyen; // Taux moyen des prestations
                            $facture->part_assureur = $partAssureurTotal;
                            $facture->part_client = $partClient; // Montant que le patient doit payer
                            $facture->montant_a_payer = $partClient;
                            $facture->save();

                            $facture->prestations()->sync($prestationsData);
                        } else {
                            // Si le patient est assuré mais que l'assurance n'est pas active, facture standard
                            $facture = new Facture();
                            $facture->patient_id = $receptionData['patient_id'];
                            $facture->reception_id = $reception->id;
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
                    }
                    // Logique pour les patients abonnés
                    elseif ($type == "abonné") {
                        $assurance = Assurance::where('patient_id', $receptionData['patient_id'])
                            ->latest('created_at')
                            ->first();

                        if ($assurance && $assurance->is_active) {
                            $facture = new Facture();
                            $facture->patient_id = $receptionData['patient_id'];
                            $facture->reception_id = $reception->id;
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
                                $tauxTotal += $taux; // Accumulation pour calcul de moyenne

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

                            // Calcul du taux moyen des prestations
                            $tauxMoyen = $nombrePrestations > 0 ? round($tauxTotal / $nombrePrestations, 2) : 0;

                            $partClient = round($montantTotal - $partAssureurTotal, 2);

                            $facture->montant_total = $montantTotal;
                            $facture->taux_assurance = $tauxMoyen; // Taux moyen des prestations
                            $facture->part_assureur = $partAssureurTotal;
                            $facture->part_client = $partClient; // Montant que le patient doit payer
                            $facture->montant_a_payer = $partClient;
                            $facture->save();

                            $facture->prestations()->sync($prestationsData);
                        }
                    }
                    // Logique pour les patients standard
                    elseif ($type == "standard") {
                        $facture = new Facture();
                        $facture->patient_id = $receptionData['patient_id'];
                        $facture->reception_id = $reception->id;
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
                }
            }

            DB::commit();

            return $reception->load(["patient.personne", "factures" => [
                "prestations.tarifications"
            ], "admissions.department"]);
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * @return mixed
     */
    public function showToDaysReceptions()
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
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * @param array $data
     * @return mixed
     */
    public function searchReceptions(array $data): mixed {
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

        return $query->get();
    }

    /**
     * @return mixed
     */
    public function getAllReceptionsServices()
    {
        try {
            $departmentId = $this->getDepartmentId();

            // Filtrer les réceptions qui ont des admissions correspondant au department_id
            $data = Reception::whereHas('admissions', function($query) use ($departmentId) {
                $query->where('department_id', $departmentId);
            })->with(array_merge($this->relations, [
                'admissions' => function($query) use ($departmentId) {
                    $query->where('department_id', $departmentId);
                }
            ]));
            return $data->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Archive une réception.
     *
     * @param int $receptionId
     * @param string|null $raison
     * @return Reception
     * @throws Exception
     */
    public function archiveReception(int $receptionId, ?string $raison = null): Reception
    {
        $reception = Reception::findOrFail($receptionId);
        if ($reception->is_archived) {
            throw new Exception('Cette réception est déjà archivée.');
        }
        $reception->is_archived = true;
        $reception->raison_archivage = $raison;
        $reception->archived_by = $this->getAuthenticatedUserId();
        $reception->date_archivage = now();
        $reception->save();
        return $reception;
    }
}
