<?php

namespace Asnec\Comptabilite\App\Services;

use Asnec\Comptabilite\App\Interfaces\IEntrepriseService;
use Asnec\Comptabilite\App\Models\Entreprise;
use Asnec\Comptabilite\App\Models\IdentifiantFiscal;
use Asnec\Comptabilite\App\Models\DocumentEntreprise;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class EntrepriseService implements IEntrepriseService
{
    public function getAllEntreprises(): Collection
    {
        return Entreprise::with(['statutJuridique', 'secteurActivite', 'identifiantsFiscaux', 'documents'])->get();
    }

    public function getEntrepriseById(int $id): ?Entreprise
    {
        return Entreprise::with(['statutJuridique', 'secteurActivite', 'identifiantsFiscaux', 'documents'])->find($id);
    }

    public function createEntreprise(array $data): Entreprise
    {
        return DB::transaction(function () use ($data) {
            // Extraire les identifiants fiscaux s'ils existent
            $identifiantsFiscaux = $data['identifiants_fiscaux'] ?? [];
            unset($data['identifiants_fiscaux']);

            // Générer l'identifiant si non fourni
            if (!isset($data['identifiant'])) {
                $data['identifiant'] = $this->generateIdentifiant();
            }

            $entreprise = Entreprise::create($data);

            // Créer les identifiants fiscaux
            if (!empty($identifiantsFiscaux)) {
                foreach ($identifiantsFiscaux as $identifiant) {
                    $entreprise->identifiantsFiscaux()->create($identifiant);
                }
            }

            $entreprise->load(['statutJuridique', 'secteurActivite', 'identifiantsFiscaux', 'documents']);

            return $entreprise;
        });
    }

    public function updateEntreprise(int $id, array $data): ?Entreprise
    {
        return DB::transaction(function () use ($id, $data) {
            $entreprise = Entreprise::find($id);
            if (!$entreprise) {
                return null;
            }

            // Extraire les identifiants fiscaux s'ils existent
            $identifiantsFiscaux = $data['identifiants_fiscaux'] ?? null;
            unset($data['identifiants_fiscaux']);

            // Mettre à jour l'entreprise
            $entreprise->update($data);

            // Gérer les identifiants fiscaux
            if ($identifiantsFiscaux !== null) {
                // Supprimer les anciens identifiants
                $entreprise->identifiantsFiscaux()->delete();

                // Créer les nouveaux identifiants
                if (!empty($identifiantsFiscaux)) {
                    foreach ($identifiantsFiscaux as $identifiant) {
                        $entreprise->identifiantsFiscaux()->create($identifiant);
                    }
                }
            }

            $entreprise->load(['statutJuridique', 'secteurActivite', 'identifiantsFiscaux', 'documents']);

            return $entreprise;
        });
    }

    public function deleteEntreprise(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            $entreprise = Entreprise::find($id);
            if ($entreprise) {
                return $entreprise->delete();
            }
            return false;
        });
    }

    public function getActives(): Collection
    {
        return Entreprise::with(['statutJuridique', 'secteurActivite', 'identifiantsFiscaux', 'documents'])->actif()->get();
    }

    public function toggleActif(int $id): ?Entreprise
    {
        $entreprise = Entreprise::find($id);
        if ($entreprise) {
            $entreprise->actif = !$entreprise->actif;
            $entreprise->save();
            $entreprise->load(['statutJuridique', 'secteurActivite', 'identifiantsFiscaux']);
        }
        return $entreprise;
    }

    private function generateIdentifiant(): string
    {
        $prefix = 'ENT';
        $lastEntreprise = Entreprise::latest('id')->first();
        $number = $lastEntreprise ? $lastEntreprise->id + 1 : 1;
        return $prefix . str_pad($number, 6, '0', STR_PAD_LEFT);
    }
}

