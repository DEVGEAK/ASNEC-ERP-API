<?php

namespace Asnec\Comptabilite\App\Services;

use Asnec\Comptabilite\App\Interfaces\ITauxTvaService;
use Asnec\Comptabilite\App\Models\TauxTva;
use Illuminate\Support\Str;

class TauxTvaService implements ITauxTvaService
{
    /**
     * Récupère tous les taux de TVA
     */
    public function all()
    {
        return TauxTva::with(['entreprise', 'createur', 'modificateur'])
            ->orderBy('entreprise_id')
            ->orderBy('ordre_affichage')
            ->get();
    }

    /**
     * Récupère un taux de TVA par son ID
     */
    public function find($id)
    {
        return TauxTva::with(['entreprise', 'createur', 'modificateur'])->findOrFail($id);
    }

    /**
     * Crée un nouveau taux de TVA
     */
    public function create(array $data)
    {
        // Génération de l'identifiant unique
        $data['identifiant'] = $this->generateIdentifiant();

        // Dates d'audit
        $data['date_creation'] = now();
        $data['cree_par'] = auth()->id();

        // Si c'est le taux par défaut, désactiver les autres
        if (isset($data['par_defaut']) && $data['par_defaut']) {
            TauxTva::where('entreprise_id', $data['entreprise_id'])
                ->where('par_defaut', true)
                ->update(['par_defaut' => false]);
        }

        return TauxTva::create($data);
    }

    /**
     * Met à jour un taux de TVA
     */
    public function update($id, array $data)
    {
        $tauxTva = TauxTva::findOrFail($id);

        // Dates d'audit
        $data['date_modification'] = now();
        $data['modifie_par'] = auth()->id();

        // Si on définit ce taux comme par défaut
        if (isset($data['par_defaut']) && $data['par_defaut']) {
            TauxTva::where('entreprise_id', $tauxTva->entreprise_id)
                ->where('id', '!=', $id)
                ->where('par_defaut', true)
                ->update(['par_defaut' => false]);
        }

        $tauxTva->update($data);
        return $tauxTva->fresh();
    }

    /**
     * Supprime un taux de TVA
     */
    public function delete($id)
    {
        $tauxTva = TauxTva::findOrFail($id);

        // Vérifier qu'il n'est pas utilisé
        if ($tauxTva->tvaFactures()->exists() || $tauxTva->lignesDeclarations()->exists()) {
            throw new \Exception("Ce taux de TVA est utilisé et ne peut pas être supprimé.");
        }

        return $tauxTva->delete();
    }

    /**
     * Récupère les taux actifs
     */
    public function getActifs()
    {
        return TauxTva::actif()
            ->with(['entreprise'])
            ->orderBy('ordre_affichage')
            ->get();
    }

    /**
     * Récupère les taux valides aujourd'hui
     */
    public function getValidesAujourdhui()
    {
        return TauxTva::actif()
            ->valideAujourdhui()
            ->with(['entreprise'])
            ->orderBy('ordre_affichage')
            ->get();
    }

    /**
     * Récupère les taux par entreprise
     */
    public function getByEntreprise($entrepriseId)
    {
        return TauxTva::byEntreprise($entrepriseId)
            ->orderBy('ordre_affichage')
            ->get();
    }

    /**
     * Récupère le taux par défaut d'une entreprise
     */
    public function getTauxParDefaut($entrepriseId)
    {
        return TauxTva::byEntreprise($entrepriseId)
            ->parDefaut()
            ->actif()
            ->valideAujourdhui()
            ->first();
    }

    /**
     * Active/Désactive un taux
     */
    public function toggleActif($id)
    {
        $tauxTva = TauxTva::findOrFail($id);
        $tauxTva->actif = !$tauxTva->actif;

        $tauxTva->date_modification = now();
        $tauxTva->modifie_par = auth()->id();

        $tauxTva->save();

        return $tauxTva;
    }

    /**
     * Génère un identifiant unique
     */
    private function generateIdentifiant(): string
    {
        do {
            $identifiant = 'TVA-' . strtoupper(Str::random(8));
        } while (TauxTva::where('identifiant', $identifiant)->exists());

        return $identifiant;
    }
}
