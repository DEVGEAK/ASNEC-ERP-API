<?php

namespace Asnec\Agenda\App\Services;

use Asnec\Agenda\App\Interfaces\IEvenementAgendaService;
use Asnec\Agenda\App\Models\EvenementAgenda;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class EvenementAgendaService implements IEvenementAgendaService
{
    public function getAllEvenements(array $filters = [])
    {
        $query = EvenementAgenda::with([
            'user:id,username,nom,prenom',
            'rappels',
            'lead:id,entreprise,nom_complet,email',
            'opportunite:id,nom_opportunite,code_opportunite',
            'tiers:id,raison_sociale,nom,prenom,email'
        ]);

        // Filtres
        if (isset($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (isset($filters['statut'])) {
            $query->where('statut', $filters['statut']);
        }

        if (isset($filters['priorite'])) {
            $query->where('priorite', $filters['priorite']);
        }

        if (isset($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        if (isset($filters['module_source'])) {
            $query->where('module_source', $filters['module_source']);
        }

        if (isset($filters['date_debut']) && isset($filters['date_fin'])) {
            $query->entreDates($filters['date_debut'], $filters['date_fin']);
        }

        return $query->orderBy('date_debut', 'desc')->get();
    }

    public function getEvenementById(int $id)
    {
        return EvenementAgenda::with([
            'user',
            'rappels',
            'source',
            'lead:id,entreprise,nom_complet,email',
            'opportunite:id,nom_opportunite,code_opportunite',
            'tiers:id,raison_sociale,nom,prenom,email'
        ])->findOrFail($id);
    }

    public function createEvenement(array $data)
    {
        return DB::transaction(function () use ($data) {
            $evenement = EvenementAgenda::create($data);

            // Créer des rappels si fournis
            if (isset($data['rappels']) && is_array($data['rappels'])) {
                foreach ($data['rappels'] as $rappelData) {
                    $evenement->rappels()->create($rappelData);
                }
            }

            return $evenement->load(['user', 'rappels']);
        });
    }

    public function updateEvenement(int $id, array $data)
    {
        return DB::transaction(function () use ($id, $data) {
            $evenement = EvenementAgenda::findOrFail($id);
            $evenement->update($data);

            return $evenement->load(['user', 'rappels']);
        });
    }

    public function deleteEvenement(int $id)
    {
        $evenement = EvenementAgenda::findOrFail($id);
        return $evenement->delete();
    }

    public function getEvenementsByMonth(int $year, int $month)
    {
        return EvenementAgenda::with([
            'user:id,username',
            'rappels',
            'lead:id,entreprise,nom_complet,email',
            'opportunite:id,nom_opportunite,code_opportunite',
            'tiers:id,raison_sociale,nom,prenom,email'
        ])
            ->duMois($year, $month)
            ->orderBy('date_debut')
            ->get();
    }

    public function getEvenementsByWeek(string $date)
    {
        $debut = Carbon::parse($date)->startOfWeek();
        $fin = Carbon::parse($date)->endOfWeek();

        return EvenementAgenda::with([
            'user:id,username',
            'rappels',
            'lead:id,entreprise,nom_complet,email',
            'opportunite:id,nom_opportunite,code_opportunite',
            'tiers:id,raison_sociale,nom,prenom,email'
        ])
            ->entreDates($debut, $fin)
            ->orderBy('date_debut')
            ->get();
    }

    /**
     * Événements du jour : filtrés uniquement par date_debut (peu importe le statut).
     */
    public function getEvenementsByDay(string $date)
    {
        return EvenementAgenda::with([
            'user:id,username',
            'rappels',
            'lead:id,entreprise,nom_complet,email',
            'opportunite:id,nom_opportunite,code_opportunite',
            'tiers:id,raison_sociale,nom,prenom,email'
        ])
            ->whereDate('date_debut', $date)
            ->orderBy('date_debut')
            ->get();
    }

    public function moveEvenement(int $id, array $data)
    {
        $evenement = EvenementAgenda::findOrFail($id);
        
        // Calculer la durée si date_fin existe
        $duree = null;
        if ($evenement->date_fin && $evenement->date_debut) {
            $duree = $evenement->date_debut->diffInMinutes($evenement->date_fin);
        }

        // Mettre à jour les dates
        $evenement->date_debut = $data['date_debut'];
        
        if ($duree && !isset($data['date_fin'])) {
            $evenement->date_fin = Carbon::parse($data['date_debut'])->addMinutes($duree);
        } else if (isset($data['date_fin'])) {
            $evenement->date_fin = $data['date_fin'];
        }

        $evenement->save();

        return $evenement;
    }

    public function getStatistiques()
    {
        $total = EvenementAgenda::count();
        $planifies = EvenementAgenda::where('statut', 'planifie')->count();
        $en_cours = EvenementAgenda::where('statut', 'en_cours')->count();
        $termines = EvenementAgenda::where('statut', 'termine')->count();
        $annules = EvenementAgenda::where('statut', 'annule')->count();

        $aujourdhui = Carbon::today();
        $ce_mois = EvenementAgenda::duMois($aujourdhui->year, $aujourdhui->month)->count();
        
        $debut_semaine = Carbon::now()->startOfWeek();
        $fin_semaine = Carbon::now()->endOfWeek();
        $cette_semaine = EvenementAgenda::entreDates($debut_semaine, $fin_semaine)->count();
        
        $debut_jour = Carbon::today();
        $fin_jour = Carbon::today()->endOfDay();
        $aujourd_hui = EvenementAgenda::entreDates($debut_jour, $fin_jour)->count();

        return [
            'total' => $total,
            'planifies' => $planifies,
            'en_cours' => $en_cours,
            'termines' => $termines,
            'annules' => $annules,
            'ce_mois' => $ce_mois,
            'cette_semaine' => $cette_semaine,
            'aujourd_hui' => $aujourd_hui,
        ];
    }
}

