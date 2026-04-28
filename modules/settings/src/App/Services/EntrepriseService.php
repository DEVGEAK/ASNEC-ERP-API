<?php

namespace Asnec\Settings\App\Services;

use Asnec\Settings\App\Interfaces\IEntrepriseService;
use Asnec\Settings\App\Models\Entreprise;
use Asnec\Settings\App\Models\IdentifiantFiscal;
use Asnec\Settings\App\Models\DocumentEntreprise;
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
            $identifiantsFiscaux = $data['identifiants_fiscaux'] ?? [];
            unset($data['identifiants_fiscaux']);

            if (!isset($data['identifiant'])) {
                $data['identifiant'] = $this->generateIdentifiant();
            }

            $entreprise = Entreprise::create($data);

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

            $identifiantsFiscaux = $data['identifiants_fiscaux'] ?? null;
            unset($data['identifiants_fiscaux']);

            $entreprise->update($data);

            if ($identifiantsFiscaux !== null) {
                $entreprise->identifiantsFiscaux()->delete();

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
