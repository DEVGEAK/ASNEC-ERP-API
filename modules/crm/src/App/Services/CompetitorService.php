<?php

namespace Asnec\Crm\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Crm\App\Interfaces\ICompetitorService;
use Asnec\Crm\App\Models\Competitor;
use Asnec\Crm\App\Models\Opportunite;
use Illuminate\Support\Facades\DB;

class CompetitorService implements ICompetitorService
{
    use AuthUserTrait;
    /**
     * Récupérer tous les concurrents
     */
    public function getAllCompetitors(array $filters = [])
    {
        $query = Competitor::query();

        // Filtres
        if (isset($filters['niveau_menace'])) {
            $query->where('niveau_menace', $filters['niveau_menace']);
        }

        if (isset($filters['actif'])) {
            $query->where('actif', $filters['actif']);
        }

        // Recherche
        if (isset($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('nom_concurrent', 'like', "%{$search}%")
                  ->orWhere('site_web', 'like', "%{$search}%");
            });
        }

        return $query->with(['createdBy', 'updatedBy'])->orderBy('nom_concurrent')->get();
    }

    /**
     * Récupérer un concurrent par son ID
     */
    public function getCompetitorById(int $id)
    {
        return Competitor::with(['opportunites', 'opportunitesGagnees', 'createdBy', 'updatedBy'])->findOrFail($id);
    }

    /**
     * Créer un nouveau concurrent
     */
    public function createCompetitor(array $data)
    {
        // Ajouter l'utilisateur qui crée
        $data['created_by'] = $this->getAuthenticatedUserId();
        return Competitor::create($data);
    }

    /**
     * Mettre à jour un concurrent
     */
    public function updateCompetitor(int $id, array $data)
    {
        $competitor = Competitor::findOrFail($id);
        // Ajouter l'utilisateur qui modifie
        $data['updated_by'] = $this->getAuthenticatedUserId();
        $competitor->update($data);
        return $competitor;
    }

    /**
     * Supprimer un concurrent
     */
    public function deleteCompetitor(int $id)
    {
        $competitor = Competitor::findOrFail($id);
        return $competitor->delete();
    }

    /**
     * Récupérer les concurrents actifs
     */
    public function getCompetitorsActifs()
    {
        return Competitor::actifs()->orderBy('nom_concurrent')->get();
    }

    /**
     * Mettre à jour les statistiques d'un concurrent
     */
    public function updateStatistiques(int $id): void
    {
        $competitor = Competitor::findOrFail($id);

        // Compter les victoires (opportunités perdues où ce concurrent a été choisi)
        $victoires = Opportunite::where('competitor_choisi_id', $id)
            ->where('etape_pipeline', 'PERDU')
            ->count();

        // Compter les défaites (opportunités gagnées par nous où ce concurrent était présent)
        $defaites = $competitor->opportunites()
            ->where('etape_pipeline', 'GAGNE')
            ->count();

        // Calculer le montant perdu
        $montantPerdu = Opportunite::where('competitor_choisi_id', $id)
            ->where('etape_pipeline', 'PERDU')
            ->sum('montant_previsionnel');

        $competitor->update([
            'victoires_total' => $victoires,
            'defaites_total' => $defaites,
            'montant_perdu_total' => $montantPerdu,
        ]);

        $competitor->calculerTauxVictoire();
        $competitor->save();
    }

    /**
     * Obtenir le benchmark des concurrents
     */
    public function getBenchmark(): array
    {
        $competitors = Competitor::actifs()
            ->with(['opportunitesGagnees'])
            ->get();

        $benchmark = $competitors->map(function ($competitor) {
            return [
                'id' => $competitor->id,
                'nom' => $competitor->nom_concurrent,
                'niveau_menace' => $competitor->niveau_menace,
                'victoires' => $competitor->victoires_total,
                'defaites' => $competitor->defaites_total,
                'taux_victoire' => $competitor->taux_victoire,
                'montant_perdu' => $competitor->montant_perdu_total,
                'prix_moyen' => $competitor->prix_moyen,
                'forces' => $competitor->forces,
                'faiblesses' => $competitor->faiblesses,
                'argumentaire' => $competitor->argumentaire_contre,
            ];
        })->sortByDesc('taux_victoire')->values();

        return [
            'competitors' => $benchmark,
            'total_perdu' => $competitors->sum('montant_perdu_total'),
            'concurrent_plus_dangereux' => $competitors->sortByDesc('taux_victoire')->first(),
        ];
    }

    /**
     * Obtenir les opportunités liées à un concurrent
     */
    public function getOpportunites(int $id)
    {
        $competitor = Competitor::findOrFail($id);
        
        return [
            'en_competition' => $competitor->opportunites()
                ->whereIn('etape_pipeline', ['QUALIFIE', 'PROPOSITION', 'NEGOCIATION'])
                ->with(['lead', 'tiers'])
                ->get(),
            'gagnees' => $competitor->opportunitesGagnees()
                ->with(['lead', 'tiers'])
                ->get(),
            'perdues' => $competitor->opportunites()
                ->where('etape_pipeline', 'GAGNE')
                ->with(['lead', 'tiers'])
                ->get(),
        ];
    }

    /**
     * Obtenir les statistiques d'un concurrent
     */
    public function getStatistiques(int $id): array
    {
        $competitor = Competitor::with(['opportunites', 'opportunitesGagnees'])->findOrFail($id);

        $totalOpportunites = $competitor->opportunites()->count();
        $enCompetition = $competitor->opportunites()
            ->whereIn('etape_pipeline', ['QUALIFIE', 'PROPOSITION', 'NEGOCIATION'])
            ->count();

        return [
            'victoires' => $competitor->victoires_total,
            'defaites' => $competitor->defaites_total,
            'taux_victoire' => $competitor->taux_victoire,
            'montant_perdu' => $competitor->montant_perdu_total,
            'total_opportunites' => $totalOpportunites,
            'en_competition' => $enCompetition,
            'niveau_menace' => $competitor->niveau_menace,
            'prix_moyen' => $competitor->prix_moyen,
        ];
    }
}

