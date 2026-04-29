<?php

namespace Asnec\Comptabilite\App\Services\Vente;

use Asnec\Comptabilite\App\Interfaces\Vente\IVenteEscompteService;
use Asnec\Comptabilite\App\Models\EcritureComptable;
use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Comptabilite\App\Models\LigneEcritureComptable;
use Asnec\Comptabilite\App\Models\PlanComptableInstance;
use Asnec\Comptabilite\App\Services\Facture\FactureEcritureComptableService;
use Asnec\Settings\App\Models\Entreprise;
use Illuminate\Support\Facades\Auth;

/**
 * Service Flux 6 — Vente avec escompte accordé.
 *
 * SYSCOHADA : l'escompte de règlement accordé est enregistré au compte 673
 * (Escomptes accordés — charge financière), non en 708 ni en déduction du produit.
 *
 * Écriture générée dans le journal VE :
 *   D 4111  montant_ttc − escompte   Créance client nette
 *   D 673   montantEscompte          Escompte accordé (charge financière)
 *   C 70x   montant_ht               Produit de la vente
 *   C 4431  montant_tva              TVA collectée (calculée sur HT complet)
 *
 * La TVA est calculée sur le HT complet, non réduit par l'escompte, conformément
 * aux règles SYSCOHADA (l'escompte conditionnel ne réduit pas la base TVA).
 */
class VenteEscompteService implements IVenteEscompteService
{
    public function __construct(
        protected FactureEcritureComptableService $factureEcritureService
    ) {}

    /**
     * Génère l'écriture de facture avec escompte accordé (673) — SYSCOHADA.
     *
     * Stratégie :
     * 1. Génère l'écriture standard via FactureEcritureComptableService
     *    (D 4111 TTC / C 70x HT / C 4431 TVA).
     * 2. Réduit la ligne débit 4111 du montant de l'escompte.
     * 3. Ajoute une ligne D 673 pour l'escompte accordé.
     * 4. Re-vérifie l'équilibre (D = C toujours égal à TTC).
     *
     * @param Facture $facture Facture client validée
     * @param float $montantEscompte Montant de l'escompte accordé (HT)
     */
    public function genererEcritureFactureAvecEscompte(Facture $facture, float $montantEscompte): EcritureComptable
    {
        $facture->loadMissing('tiers');

        if (!$facture->tiers || !in_array($facture->tiers->type ?? $facture->tiers->type_tiers ?? '', ['CLIENT', 'PROSPECT'])) {
            throw new \InvalidArgumentException('La facture doit être associée à un client.');
        }

        if ($montantEscompte <= 0) {
            throw new \InvalidArgumentException('Le montant de l\'escompte doit être positif.');
        }

        if ($montantEscompte >= abs((float) $facture->montant_ttc)) {
            throw new \InvalidArgumentException('L\'escompte ne peut pas dépasser le montant TTC de la facture.');
        }

        // Résoudre l'entreprise pour scoper la recherche de compte
        $tiers = $facture->tiers;
        $entreprise = ($tiers->entreprise_id && $tiers->entreprise)
            ? $tiers->entreprise
            : (Entreprise::where('actif', true)->first() ?? Entreprise::first());

        if (!$entreprise) {
            throw new \RuntimeException('Entreprise introuvable.');
        }

        // Compte 673 — Escomptes accordés (SYSCOHADA), scopé par entreprise avec fallback global
        $compte673 = $this->rechercherCompte(['673', '6730'], $entreprise->id);

        if (!$compte673) {
            throw new \RuntimeException(
                'Compte 673 (Escomptes accordés) introuvable dans le plan comptable. ' .
                'Veuillez créer le compte 673 pour enregistrer les escomptes accordés (SYSCOHADA).'
            );
        }

        // 1. Générer l'écriture standard : D 4111 TTC / C 70x HT / C 4431 TVA
        $ecriture = $this->factureEcritureService->genererEcritureComptable($facture);

        // 2. Trouver et réduire la ligne débit 4111 (premier débit = compte client)
        $ligneClient = $ecriture->lignes()
            ->where('debit', '>', 0)
            ->orderBy('ordre')
            ->first();

        if (!$ligneClient) {
            throw new \RuntimeException('Ligne débit client introuvable dans l\'écriture générée.');
        }

        $ligneClient->update([
            'debit'   => $ligneClient->debit - $montantEscompte,
            'libelle' => $ligneClient->libelle . ' (net escompte)',
        ]);

        // 3. Ajouter la ligne D 673 — Escompte accordé
        LigneEcritureComptable::create([
            'ecriture_comptable_id' => $ecriture->id,
            'compte_id'             => $compte673->id,
            'numero_compte'         => $compte673->code ?? '673',
            'debit'                 => $montantEscompte,
            'credit'                => 0,
            'libelle'               => 'Escompte accordé - ' . $facture->numero_facture,
            'date_ecriture'         => $facture->date_facture ?? now(),
            'ordre'                 => 99,
            'created_by'            => Auth::id(),
        ]);

        // 4. Re-vérifier l'équilibre (D = TTC - escompte + escompte = TTC = C)
        $ecriture->refresh();
        $ecriture->verifierEquilibre();
        $ecriture->save();

        return $ecriture;
    }

    /**
     * Recherche un compte par codes possibles, scopé par entreprise puis fallback global.
     * Même logique que AvoirService::getCompteOrFallback().
     */
    private function rechercherCompte(array $codes, int $entrepriseId): ?PlanComptableInstance
    {
        foreach ($codes as $code) {
            $compte = PlanComptableInstance::where('code', $code)
                ->where('entreprise_id', $entrepriseId)
                ->first();
            if ($compte) {
                return $compte;
            }
        }
        // Fallback : plan comptable partagé (sans filtre entreprise)
        foreach ($codes as $code) {
            $compte = PlanComptableInstance::where('code', $code)->first();
            if ($compte) {
                return $compte;
            }
        }
        return null;
    }
}
