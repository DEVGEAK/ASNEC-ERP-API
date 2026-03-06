<?php

namespace Asnec\Facturation\App\Interfaces;

use Asnec\Comptabilite\App\Interfaces\Facture\IFacturePrestationService;

interface IFacturationPrestationService extends IFacturePrestationService
{
    /**
     * Valide que toutes les prestations ont une catégorie valide avec un compte comptable (vente ou achat) valide.
     * Lance une ValidationException avec la liste des erreurs si au moins une prestation est invalide.
     *
     * @param array<int, array{prestation_id: int, ...}> $prestations Tableau d'éléments avec au moins prestation_id
     * @param string|null $tag 'client' | 'fournisseur'
     * @param string $type 'proforma' | 'facture'
     */
    public function validatePrestationsForFacture(array $prestations, ?string $tag, string $type): void;
}
