<?php

namespace Asnec\Raa\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Facades\ASNEC;
use Asnec\Raa\App\Interfaces\RendezVousInterface;
use Asnec\Raa\App\Models\RendezVous;
use Illuminate\Support\Facades\Log;

class RendezVousService implements RendezVousInterface
{
    use AuthUserTrait;
    public $relations = ["patient.personne", "agent.personne",
        "department", "consultation", "created_by", "updated_by",
        "enfants"=>[
            "created_by",
            "updated_by",
        ],
        "parent"=>[
            "created_by",
            "updated_by",
        ]
    ];
    public function getAllRendezVous(int $id = null)
    {
        $rendez_vous = RendezVous::with($this->relations);
        if ($id) {
            return $rendez_vous->findOrFail($id);
        }
        return $rendez_vous->get();
    }

    /**
     * @param array $data
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function searchRendezVous(array $data): \Illuminate\Database\Eloquent\Collection
    {
        $query = RendezVous::with($this->relations);

        // Recherche par nom du médecin
        if (isset($data['medecin'])) {
            $query->whereHas('agent.personne', function ($q) use ($data) {
                $q->where('nom', 'LIKE', '%' . $data['medecin'] . '%')
                    ->orWhere('prenom', 'LIKE', '%' . $data['medecin'] . '%');
            });
        }

        // Recherche par nom du patient
        if (isset($data['patient'])) {
            $query->whereHas('patient.personne', function ($q) use ($data) {
                $q->where('nom', 'LIKE', '%' . $data['patient'] . '%')
                    ->orWhere('prenom', 'LIKE', '%' . $data['patient'] . '%');
            });
        }

        // Recherche par nom du patient
        if (isset($data['nip'])) {
            $query->whereHas('patient', function ($q) use ($data) {
                $q->where('nip', 'LIKE', '%' . $data['nip'] . '%');
            });
        }

        // Filtrer par statut
        if (isset($data['statut'])) {
            $query->where('statut', $data['statut']);
        }

        // Filtrer par état
        if (isset($data['etat'])) {
            $query->where('etat', $data['etat']);
        }

        // Filtrer par état
        if (isset($data['date_rappel'])) {
            $query->where('date_rappel', $data['date_rappel']);
        }

        // Filtrer par état
        if (isset($data['date_programme'])) {
            $query->where('date_programme', $data['date_programme']);
        }

        // Filtrer par période
        if (isset($data['date_debut']) && isset($data['date_fin'])) {
            $query->whereBetween('date', [
                $data['date_debut'],
                $data['date_fin']
            ]);
        }

        return $query->get();
    }

    /**
     * @param array $data
     * @return \Illuminate\Database\Eloquent\Model
     */
    public function createRendezVous(array $data): \Illuminate\Database\Eloquent\Model
    {
        // Nettoyer les données pour s'assurer qu'on utilise patient_id
        if (isset($data['patient'])) {
            $data['patient_id'] = $data['patient'];
            unset($data['patient']);
        }

        // Si consultation_id est fourni, récupérer le patient depuis la consultation
        if (isset($data['consultation_id'])) {
            $consultation = \Asnec\Consultations\App\Models\Consultation::findOrFail($data['consultation_id']);
            $data['patient_id'] = $consultation->patient_id;
        }

        // Exclure le champ 'ref' des données car il sera généré automatiquement
        $dataToCreate = collect($data)->except(['ref'])->toArray();

        $rendezVous = RendezVous::create($dataToCreate);
        $userId = optional(auth())->id() ?? 1;
        $rendezVous->created_by = $userId;
        $rendezVous->ref = $this->generateUniqueRef();
        $rendezVous->save();

        // Envoi du SMS au patient
        $patient = $rendezVous->patient;
        $personne = $patient?->personne;
        $agent = $rendezVous->agent;
        $medecin = $agent?->personne;
        $date = $rendezVous->date_programme ?? $rendezVous->date ?? '';
        $heure = $rendezVous->heure_debut ?? '';
        $nom_patient = $personne ? ($personne->prenom . ' ' . $personne->nom) : '';
        $nom_medecin = $medecin ? ($medecin->prenom . ' ' . $medecin->nom) : '';
        $telephone = $patient?->telephone;

        if ($telephone) {
            $message = "Bonjour {$personne->prenom}, Votre RDV est confirme pour le {$date} a {$heure}";
            sms()->send($telephone, $message);
        }

        return $rendezVous;
    }

    /**
     * @param array $data
     * @param int $id
     * @return \Illuminate\Database\Eloquent\Model
     */
    public function updateRendezVous(array $data, int $id): \Illuminate\Database\Eloquent\Model
    {
        $rendezVous = RendezVous::findOrFail($id);

        // Exclure le champ 'ref' lors de la mise à jour pour éviter les conflits de contrainte unique
        $dataToUpdate = collect($data)->except(['ref'])->toArray();

        $rendezVous->update($dataToUpdate);
        $userId = optional(auth())->id() ?? 1;
        $rendezVous->updated_by = $userId;
        $rendezVous->save();
        return $rendezVous;
    }

    /**
     * @param int $id
     * @return bool
     */
    public function deleteRendezVous(int $id): bool
    {
        $rendezVous = RendezVous::findOrFail($id);
        return $rendezVous->delete();
    }

    /**
     * @return mixed
     */
    public function showToDaysRendezvous(): mixed
    {
        try {
            $today = now()->format('Y-m-d');

            $rendez_vous = RendezVous::with($this->relations)
                ->whereDate('created_at', $today)
                ->orderBy("created_at", "desc")
                ->get();
            return $rendez_vous;
        } catch (\Exception $e) {
            // Log de l'erreur recommandé
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Retourne les rendez-vous du jour pour un département donné
     * @return mixed
     */
    public function showToDaysRendezVousByDepartment(): mixed
    {
        try {
            $today = now()->format('Y-m-d');

            $rendez_vous = RendezVous::with($this->relations)
                ->whereDate('created_at', $today)
                ->where('department_id', $this->getDepartmentId())
                ->orderBy('created_at', 'desc')
                ->get();
            return $rendez_vous;
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Traite un rendez-vous en remplissant contenu_traite, traited_by et statut (Effectué ou Annulé)
     * @param int $id
     * @param string $contenu_traite
     * @param string $statut
     * @return \Illuminate\Database\Eloquent\Model
     * @throws \Exception
     */
    public function traiterRendezVous(int $id, string $contenu_traite, string $statut): \Illuminate\Database\Eloquent\Model
    {
        if (!in_array($statut, ['Effectué', 'Annulé'])) {
            throw new \InvalidArgumentException('Le statut doit être "Effectué" ou "Annulé".');
        }
        $rendezVous = RendezVous::findOrFail($id);
        $rendezVous->contenu_traite = $contenu_traite;
        $userId = optional(auth())->id() ?? 1;
        $rendezVous->traited_by = $userId;
        $rendezVous->statut = $statut;
        $rendezVous->save();
        return $rendezVous;
    }

    /**
     * Vérifie si un créneau est disponible pour un agent donné
     * @param int $agentId
     * @param string $date
     * @param string $heureDebut
     * @param string $heureFin
     * @param int|null $rendezVousId - ID du rendez-vous à exclure lors des modifications
     * @return bool
     */
    public function creneauDisponible(int $agentId, string $date, string $heureDebut, string $heureFin, ?int $rendezVousId = null): bool
    {
        try {
            // Log des paramètres pour debug
            Log::channel('asnec-health')->info('Vérification créneau', [
                'agent_id' => $agentId,
                'date' => $date,
                'heure_debut' => $heureDebut,
                'heure_fin' => $heureFin,
                'rendez_vous_id' => $rendezVousId
            ]);

            $query = RendezVous::where('agent_id', $agentId)
                ->where('date_programme', $date)
                ->whereIn('statut', ['Prévu', 'Terminé']); // Exclure les annulés et reportés

            // Exclure le rendez-vous actuel lors de la modification
            if ($rendezVousId) {
                $query->where('id', '!=', $rendezVousId);
            }

            $rendezVousExistants = $query->get();

            Log::channel('asnec-health')->info('Rendez-vous existants trouvés', [
                'count' => $rendezVousExistants->count(),
                'rendez_vous' => $rendezVousExistants->toArray()
            ]);

            // Si aucun rendez-vous n'existe pour cet agent à cette date, le créneau est disponible
            if ($rendezVousExistants->isEmpty()) {
                return true;
            }

            foreach ($rendezVousExistants as $rdv) {
                if ($this->creneauxSeChevauchent($heureDebut, $heureFin, $rdv->heure_debut, $rdv->heure_fin)) {
                    Log::channel('asnec-health')->warning('Conflit de créneau détecté', [
                        'nouveau_creneau' => ['debut' => $heureDebut, 'fin' => $heureFin],
                        'creneau_existant' => ['debut' => $rdv->heure_debut, 'fin' => $rdv->heure_fin]
                    ]);
                    return false;
                }
            }

            return true;
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error('Erreur lors de la vérification du créneau', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'agent_id' => $agentId,
                'date' => $date,
                'heure_debut' => $heureDebut,
                'heure_fin' => $heureFin
            ]);
            
            // En cas d'erreur technique, on assume que le créneau est disponible
            // plutôt que de bloquer la création
            return true;
        }
    }

    /**
     * Vérifie si deux créneaux horaires se chevauchent
     * @param string $debut1
     * @param string $fin1
     * @param string $debut2
     * @param string $fin2
     * @return bool
     */
    private function creneauxSeChevauchent(string $debut1, string $fin1, string $debut2, string $fin2): bool
    {
        try {
            // Utiliser une date de référence pour convertir les heures en timestamp
            $dateRef = '2024-01-01'; // Date arbitraire pour la comparaison
            
            // Convertir les heures en timestamp avec une date de référence
            $debut1Time = strtotime($dateRef . ' ' . $debut1);
            $fin1Time = strtotime($dateRef . ' ' . $fin1);
            $debut2Time = strtotime($dateRef . ' ' . $debut2);
            $fin2Time = strtotime($dateRef . ' ' . $fin2);

            // Log pour debug
            Log::channel('asnec-health')->debug('Vérification chevauchement', [
                'creneau1' => ['debut' => $debut1, 'fin' => $fin1, 'debut_ts' => $debut1Time, 'fin_ts' => $fin1Time],
                'creneau2' => ['debut' => $debut2, 'fin' => $fin2, 'debut_ts' => $debut2Time, 'fin_ts' => $fin2Time]
            ]);

            // Vérifier si les conversions ont échoué
            if ($debut1Time === false || $fin1Time === false || $debut2Time === false || $fin2Time === false) {
                Log::channel('asnec-health')->error('Erreur conversion horaire', [
                    'debut1' => $debut1, 'fin1' => $fin1, 'debut2' => $debut2, 'fin2' => $fin2
                ]);
                return false; // En cas d'erreur, considérer qu'il n'y a pas de chevauchement
            }

            // Cas de chevauchement :
            // 1. Le nouveau créneau commence avant la fin d'un créneau existant ET finit après le début du créneau existant
            $chevauchement = ($debut1Time < $fin2Time && $fin1Time > $debut2Time);
            
            Log::channel('asnec-health')->debug('Résultat chevauchement', [
                'chevauchement' => $chevauchement,
                'condition1' => $debut1Time < $fin2Time,
                'condition2' => $fin1Time > $debut2Time
            ]);

            return $chevauchement;
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error('Erreur dans creneauxSeChevauchent', [
                'message' => $e->getMessage(),
                'debut1' => $debut1, 'fin1' => $fin1, 'debut2' => $debut2, 'fin2' => $fin2
            ]);
            return false; // En cas d'erreur, considérer qu'il n'y a pas de chevauchement
        }
    }

    /**
     * Récupère les créneaux occupés pour un agent à une date donnée
     * @param int $agentId
     * @param string $date
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getCreneauxOccupes(int $agentId, string $date): \Illuminate\Database\Eloquent\Collection
    {
        try {
            return RendezVous::with(['patient.personne'])
                ->where('agent_id', $agentId)
                ->where('date_programme', $date)
                ->whereIn('statut', ['Prévu', 'Terminé'])
                ->orderBy('heure_debut')
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error('Erreur lors de la récupération des créneaux occupés: ' . $e->getMessage());
            return collect();
        }
    }

    /**
     * Suggère des créneaux libres pour un agent à une date donnée
     * @param int $agentId
     * @param string $date
     * @param int $dureeMinutes - Durée souhaitée en minutes
     * @param string $heureOuverture - Heure d'ouverture (par défaut 08:00)
     * @param string $heureFermeture - Heure de fermeture (par défaut 17:00)
     * @return array
     */
    public function suggererCreneauxLibres(int $agentId, string $date, int $dureeMinutes = 30, string $heureOuverture = '08:00', string $heureFermeture = '17:00'): array
    {
        try {
            $creneauxOccupes = $this->getCreneauxOccupes($agentId, $date);
            $creneauxLibres = [];
            
            $heureActuelle = $heureOuverture;
            
            foreach ($creneauxOccupes as $rdv) {
                // Vérifier s'il y a un créneau libre avant ce rendez-vous
                if (strtotime($heureActuelle) < strtotime($rdv->heure_debut)) {
                    $finPossible = date('H:i', strtotime($heureActuelle) + ($dureeMinutes * 60));
                    
                    if (strtotime($finPossible) <= strtotime($rdv->heure_debut)) {
                        $creneauxLibres[] = [
                            'heure_debut' => $heureActuelle,
                            'heure_fin' => $finPossible,
                            'duree_minutes' => $dureeMinutes
                        ];
                    }
                }
                
                // Mettre à jour l'heure actuelle après ce rendez-vous
                $heureActuelle = $rdv->heure_fin;
            }
            
            // Vérifier s'il reste du temps après le dernier rendez-vous
            if (strtotime($heureActuelle) < strtotime($heureFermeture)) {
                $finPossible = date('H:i', strtotime($heureActuelle) + ($dureeMinutes * 60));
                
                if (strtotime($finPossible) <= strtotime($heureFermeture)) {
                    $creneauxLibres[] = [
                        'heure_debut' => $heureActuelle,
                        'heure_fin' => $finPossible,
                        'duree_minutes' => $dureeMinutes
                    ];
                }
            }
            
            return $creneauxLibres;
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error('Erreur lors de la suggestion de créneaux libres: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Génère une référence unique pour un rendez-vous
     * @return string
     */
    private function generateUniqueRef(): string
    {
        try {
            $today = now()->format('Y-m-d');
            $prefix = 'RDV-' . $today;

            // Trouver le dernier numéro pour aujourd'hui
            $lastRendezVous = RendezVous::where('ref', 'like', $prefix . '-%')
                ->orderBy('ref', 'desc')
                ->first();

            $nextNumber = 1;
            if ($lastRendezVous && $lastRendezVous->ref) {
                // Extraire le numéro de la dernière référence
                $parts = explode('-', $lastRendezVous->ref);
                if (count($parts) >= 4) {
                    $lastNumber = intval(end($parts));
                    $nextNumber = $lastNumber + 1;
                }
            }

            // Formater le numéro avec des zéros à gauche (4 chiffres)
            $formattedNumber = str_pad($nextNumber, 4, '0', STR_PAD_LEFT);

            return $prefix . '-' . $formattedNumber;

        } catch (\Exception $e) {
            Log::channel('asnec-health')->error('Erreur lors de la génération de référence unique: ' . $e->getMessage());
            // Fallback: utiliser timestamp + random pour éviter les conflits
            return 'RDV-' . now()->format('Y-m-d') . '-' . time() . '-' . rand(1000, 9999);
        }
    }

    /**
     * Filtre les rendez-vous selon les critères fournis
     * @param array $filters
     * @return Collection
     */
    public function filterRendezVous(array $filters = []): \Illuminate\Support\Collection
    {
        try {
            $query = RendezVous::with($this->relations);
            
            // Filtrer par état
            if (isset($filters['etat']) && $filters['etat'] !== null) {
                $query->where('etat', $filters['etat']);
            }
            
            // Filtrer par statut
            if (isset($filters['statut']) && $filters['statut'] !== null) {
                $query->where('statut', $filters['statut']);
            }
            
            // Filtrer par motif
            if (isset($filters['motif']) && !empty($filters['motif'])) {
                $query->where('motif', 'LIKE', '%' . $filters['motif'] . '%');
            }
            
            // Filtrer par création du jour
            if (isset($filters['aujourdhui']) && ($filters['aujourdhui'] === true || $filters['aujourdhui'] === 'true' || $filters['aujourdhui'] === '1')) {
                $today = now()->format('Y-m-d');
                $query->whereDate('created_at', $today);
            }
            
            // Filtrer par rendez-vous du mois
            if (isset($filters['mois']) && ($filters['mois'] === true || $filters['mois'] === 'true' || $filters['mois'] === '1')) {
                $query->whereMonth('created_at', now()->month)
                      ->whereYear('created_at', now()->year);
            }
            
            // Filtrer par rendez-vous de l'année
            if (isset($filters['annee']) && ($filters['annee'] === true || $filters['annee'] === 'true' || $filters['annee'] === '1')) {
                $query->whereYear('created_at', now()->year);
            }
            
            // Filtrer par date rappel aujourd'hui
            if (isset($filters['date_rappel_aujourdhui']) && ($filters['date_rappel_aujourdhui'] === true || $filters['date_rappel_aujourdhui'] === 'true' || $filters['date_rappel_aujourdhui'] === '1')) {
                $today = now()->format('Y-m-d');
                $query->whereDate('date_rappel', $today);
            }
            
            // Filtrer par date programmée aujourd'hui
            if (isset($filters['date_programme_aujourdhui']) && ($filters['date_programme_aujourdhui'] === true || $filters['date_programme_aujourdhui'] === 'true' || $filters['date_programme_aujourdhui'] === '1')) {
                $today = now()->format('Y-m-d');
                $query->whereDate('date_programme', $today);
            }
            
            return $query->get();
            
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }
}
