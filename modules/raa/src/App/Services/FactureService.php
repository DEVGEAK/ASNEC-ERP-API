<?php

namespace Asnec\Raa\App\Services;

use Asnec\Raa\App\Interfaces\FactureInterface;
use Asnec\Raa\App\Models\Facture;

class FactureService implements FactureInterface
{
    /**
     * @var array
     */
    private array $relations = [
        "patient"=>[
            "personne",
            "current_type"=>[
                "assurances"=>[
                    "department",
                    "assurance_prestations.prestation"
                ]
            ]
        ],
        "facture_prestations.prestation.current_tarification",
        "prestations.current_tarification",
        "reception",
        "reductions.reduction_prestations",
        "paiments.paiementPrestations.prestation"
    ];

    /**
     * @param int|null $id
     * @return mixed
     */
    public function getAllFactures(int $id = null): mixed
    {
        try {
            $query = Facture::with($this->relations);

            if ($id) {
                return $query->findOrFail($id);
            }

            return $query->get();
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * @return mixed
     */
    public function getFacturePartiellementPaye()
    {
        try {
            $query = Facture::with($this->relations)
                ->where('status', '=', 'partielle');
            return $query->get();
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * @return mixed
     */
    public function getFactureEnAttentePaiement()
    {
        try {
            $query = Facture::with($this->relations)
                ->where('status', '=', 'en attente')
                ->orderBy("created_at", "desc");
            return $query->get();
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * @return mixed
     */
    public function getFacturePaye()
    {
        try {
            $query = Facture::with($this->relations)
                ->where('status', '=', 'payée');
            return $query->get();
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * @return mixed
     */
    public function getFactureARembourse()
    {
        try {
            $query = Facture::with($this->relations)
                ->where('status', '=', 'a rembourse');
            return $query->get();
        } catch (\Exception $e) {
            throw $e;
        }
    }
}
