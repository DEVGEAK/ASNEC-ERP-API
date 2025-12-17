<?php

namespace Asnec\Etablissement\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Etablissement\App\Interfaces\InscriptionInterface;
use Asnec\Etablissement\App\Models\Inscription;
use Asnec\Etablissement\App\Models\Eleve;
use Asnec\Etablissement\App\Models\AnneeScolaire;
use Asnec\Referentiels\App\Models\Prestation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class InscriptionService implements InscriptionInterface
{
    use AuthUserTrait;

    public $relations = ['eleve', 'department', 'anneeScolaire', 'classe.niveau.cycle', 'inscriptionPrestations.prestation'];

    /**
     * Récupère toutes les inscriptions de l'année scolaire en cours (status = true)
     * @param int|null $id
     * @return mixed
     */
    public function getAllInscriptions(int $id = null): mixed
    {
        $departmentId = $this->getDepartmentId();
        
        // Récupérer l'année scolaire active pour ce département
        $anneeScolaireActive = AnneeScolaire::where('department_id', $departmentId)
            ->where('status', true)
            ->first();
        
        if (!$anneeScolaireActive) {
            // Si aucune année scolaire active, retourner un tableau vide
            return $id ? null : collect([]);
        }
        
        $inscription = Inscription::with($this->relations)
            ->where('department_id', $departmentId)
            ->where('annee_scolaire_id', $anneeScolaireActive->id);
        
        if ($id) {
            return $inscription->findOrFail($id);
        }
        return $inscription->get();
    }

    /**
     * Crée une inscription pour l'année scolaire en cours (status = true)
     * @param array $data
     * @return mixed
     */
    public function createInscription(array $data): mixed
    {
        try {
            return DB::transaction(function () use ($data) {
                $departmentId = $this->getDepartmentId();
                
                // Récupérer automatiquement l'année scolaire active
                $anneeScolaireActive = AnneeScolaire::where('department_id', $departmentId)
                    ->where('status', true)
                    ->first();
                
                if (!$anneeScolaireActive) {
                    throw new \Exception('Aucune année scolaire active trouvée pour ce département');
                }
                
                // Créer ou récupérer l'élève
                $eleveData = [
                    'nom' => $data['nom'],
                    'prenom' => $data['prenom'],
                    'sexe' => $data['sexe'],
                    'lieu_naissance' => $data['lieu_naissance'] ?? null,
                    'date_naissance' => $data['date_naissance'] ?? now()->subYears(6)->format('Y-m-d'), // Par défaut 6 ans si non fourni
                    'nom_responsable' => $data['nom_responsable'] ?? null,
                    'telephone_responsable' => $data['telephone_responsable'] ?? null,
                    'etablissement_id' => $departmentId,
                    'date_inscription' => $data['date_inscription'],
                    'statut' => 'preinscrit',
                ];

                // Chercher un élève existant par nom, prénom et date de naissance
                $eleve = Eleve::where('nom', $eleveData['nom'])
                    ->where('prenom', $eleveData['prenom'])
                    ->where('date_naissance', $eleveData['date_naissance'])
                    ->first();

                if (!$eleve) {
                    // Créer un nouvel élève
                    $eleve = Eleve::create($eleveData);
                } else {
                    // Mettre à jour les informations de l'élève existant si nécessaire
                    $eleve->update([
                        'lieu_naissance' => $eleveData['lieu_naissance'] ?? $eleve->lieu_naissance,
                        'nom_responsable' => $eleveData['nom_responsable'] ?? $eleve->nom_responsable,
                        'telephone_responsable' => $eleveData['telephone_responsable'] ?? $eleve->telephone_responsable,
                    ]);
                }

                // Calculer les montants à partir des prestations (prix * qte)
                $montantAPayer = 0;
                $prestationsToAttach = [];
                
                if (isset($data['prestations']) && is_array($data['prestations'])) {
                    foreach ($data['prestations'] as $prestationData) {
                        $prestation = Prestation::find($prestationData['prestation_id']);
                        if ($prestation) {
                            $qte = $prestationData['qte'] ?? 1;
                            $prix = $prestation->prix ?? 0;
                            $montantPrestation = $prix * $qte;
                            $montantAPayer += $montantPrestation;
                            
                            $prestationsToAttach[] = [
                                'prestation_id' => $prestation->id,
                                'qte' => $qte,
                                'montant' => $montantPrestation,
                            ];
                        }
                    }
                }

                // Récupérer le montant versé depuis les données
                $montantVerse = isset($data['montant_verse']) ? (int)$data['montant_verse'] : 0;
                
                // Calculer le reste à payer
                $resteAPayer = $montantAPayer - $montantVerse;
                
                // Déterminer l'état de paiement
                $etatPaiement = 'en_attente';
                if ($montantVerse > 0) {
                    if ($montantVerse >= $montantAPayer) {
                        $etatPaiement = 'paye';
                    } else {
                        $etatPaiement = 'partiellement_paye';
                    }
                }

                // Créer l'inscription avec l'année scolaire active
                $inscriptionData = [
                    'eleve_id' => $eleve->id,
                    'department_id' => $departmentId,
                    'annee_scolaire_id' => $anneeScolaireActive->id, // Utiliser automatiquement l'année scolaire active
                    'classe_id' => $data['classe_id'],
                    'date_inscription' => $data['date_inscription'],
                    'statut_inscription' => $data['statut_inscription'] ?? 'inscription',
                    'montant_a_payer' => $montantAPayer,
                    'montant_paye' => $montantVerse,
                    'reste_a_payer' => $resteAPayer,
                    'etat_paiement' => $etatPaiement,
                ];

                $inscription = Inscription::create($inscriptionData);

                // Créer les prestations associées
                if (!empty($prestationsToAttach)) {
                    foreach ($prestationsToAttach as $pData) {
                        DB::table('inscription_prestation')->insert([
                            'inscription_id' => $inscription->id,
                            'prestation_id' => $pData['prestation_id'],
                            'qte' => $pData['qte'],
                            'montant' => $pData['montant'],
                            'statut' => 'en_attente',
                            'created_by' => $this->getAuthenticatedUserId(),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }

                return $inscription->load($this->relations);
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage() . " " . $e->getTraceAsString() . " " . $e->getFile() . " " . $e->getLine());
            throw $e;
        }
    }

    /**
     * @param array $data
     * @param int $id
     * @return mixed
     */
    public function updateInscription(array $data, int $id): mixed
    {
        try {
            return DB::transaction(function () use ($data, $id) {
                $inscription = Inscription::findOrFail($id);
                $departmentId = $this->getDepartmentId();
                
                // Vérifier que l'inscription appartient au département de l'utilisateur
                if ($inscription->department_id !== $departmentId) {
                    throw new \Exception('Vous n\'avez pas accès à cette inscription');
                }

                // Mettre à jour l'élève si les informations sont fournies
                if (isset($data['nom']) || isset($data['prenom']) || isset($data['sexe']) || 
                    isset($data['lieu_naissance']) || isset($data['nom_responsable']) || 
                    isset($data['telephone_responsable'])) {
                    $eleveData = [];
                    if (isset($data['nom'])) $eleveData['nom'] = $data['nom'];
                    if (isset($data['prenom'])) $eleveData['prenom'] = $data['prenom'];
                    if (isset($data['sexe'])) $eleveData['sexe'] = $data['sexe'];
                    if (isset($data['lieu_naissance'])) $eleveData['lieu_naissance'] = $data['lieu_naissance'];
                    if (isset($data['nom_responsable'])) $eleveData['nom_responsable'] = $data['nom_responsable'];
                    if (isset($data['telephone_responsable'])) $eleveData['telephone_responsable'] = $data['telephone_responsable'];
                    
                    $inscription->eleve->update($eleveData);
                }

                // Calculer les montants à partir des prestations si fournies
                if (isset($data['prestations']) && is_array($data['prestations'])) {
                    // Supprimer les anciennes prestations
                    DB::table('inscription_prestation')
                        ->where('inscription_id', $inscription->id)
                        ->delete();
                    
                    // Calculer le nouveau montant total
                    $montantAPayer = 0;
                    foreach ($data['prestations'] as $prestationData) {
                        $prestation = Prestation::find($prestationData['prestation_id']);
                        if ($prestation) {
                            $qte = $prestationData['qte'] ?? 1;
                            $prix = $prestation->prix ?? 0;
                            $montantPrestation = $prix * $qte;
                            $montantAPayer += $montantPrestation;
                            
                            // Créer la nouvelle prestation
                            DB::table('inscription_prestation')->insert([
                                'inscription_id' => $inscription->id,
                                'prestation_id' => $prestation->id,
                                'qte' => $qte,
                                'montant' => $montantPrestation,
                                'statut' => 'en_attente',
                                'created_by' => $this->getAuthenticatedUserId(),
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }
                    }
                    
                    // Récupérer le montant versé depuis les données
                    $montantVerse = isset($data['montant_verse']) ? (int)$data['montant_verse'] : $inscription->montant_paye;
                    
                    // Calculer le reste à payer
                    $resteAPayer = $montantAPayer - $montantVerse;
                    
                    // Déterminer l'état de paiement
                    $etatPaiement = 'en_attente';
                    if ($montantVerse > 0) {
                        if ($montantVerse >= $montantAPayer) {
                            $etatPaiement = 'paye';
                        } else {
                            $etatPaiement = 'partiellement_paye';
                        }
                    }
                    
                    // Mettre à jour les montants
                    $inscriptionData['montant_a_payer'] = $montantAPayer;
                    $inscriptionData['montant_paye'] = $montantVerse;
                    $inscriptionData['reste_a_payer'] = $resteAPayer;
                    $inscriptionData['etat_paiement'] = $etatPaiement;
                } else {
                    // Si seulement montant_verse est fourni, recalculer
                    if (isset($data['montant_verse'])) {
                        $montantVerse = (int)$data['montant_verse'];
                        $montantAPayer = $inscription->montant_a_payer;
                        $resteAPayer = $montantAPayer - $montantVerse;
                        
                        $etatPaiement = 'en_attente';
                        if ($montantVerse > 0) {
                            if ($montantVerse >= $montantAPayer) {
                                $etatPaiement = 'paye';
                            } else {
                                $etatPaiement = 'partiellement_paye';
                            }
                        }
                        
                        $inscriptionData['montant_paye'] = $montantVerse;
                        $inscriptionData['reste_a_payer'] = $resteAPayer;
                        $inscriptionData['etat_paiement'] = $etatPaiement;
                    }
                }
                
                // Mettre à jour l'inscription
                if (!isset($inscriptionData)) {
                    $inscriptionData = [];
                }
                // Ne pas permettre de modifier l'année scolaire (elle reste celle de l'année active lors de la création)
                // Ne pas permettre de modifier le department_id
                unset($data['annee_scolaire_id'], $data['department_id']);
                
                if (isset($data['classe_id'])) $inscriptionData['classe_id'] = $data['classe_id'];
                if (isset($data['date_inscription'])) $inscriptionData['date_inscription'] = $data['date_inscription'];
                if (isset($data['date_sortie'])) $inscriptionData['date_sortie'] = $data['date_sortie'];
                if (isset($data['statut_inscription'])) $inscriptionData['statut_inscription'] = $data['statut_inscription'];
                
                $inscription->update($inscriptionData);
                return $inscription->load($this->relations);
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage() . " " . $e->getTraceAsString() . " " . $e->getFile() . " " . $e->getLine());
            throw $e;
        }
    }

    /**
     * Récupère une inscription de l'année scolaire en cours par ID
     * @param int $id
     * @return mixed
     */
    public function showInscription(int $id): mixed
    {
        $departmentId = $this->getDepartmentId();
        
        // Récupérer l'année scolaire active pour ce département
        $anneeScolaireActive = AnneeScolaire::where('department_id', $departmentId)
            ->where('status', true)
            ->first();
        
        if (!$anneeScolaireActive) {
            throw new \Exception('Aucune année scolaire active trouvée pour ce département');
        }
        
        $inscription = Inscription::with($this->relations)
            ->where('department_id', $departmentId)
            ->where('annee_scolaire_id', $anneeScolaireActive->id)
            ->findOrFail($id);
        
        return $inscription;
    }
}

