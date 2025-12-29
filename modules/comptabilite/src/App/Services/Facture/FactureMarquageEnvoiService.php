<?php

namespace Asnec\Comptabilite\App\Services\Facture;

use Asnec\Comptabilite\App\Interfaces\Facture\IFactureMarquageEnvoiService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureHistoriqueService;
use Asnec\Comptabilite\App\Models\Facture;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FactureMarquageEnvoiService implements IFactureMarquageEnvoiService
{
    protected IFactureHistoriqueService $historiqueService;

    public function __construct(IFactureHistoriqueService $historiqueService)
    {
        $this->historiqueService = $historiqueService;
    }

    /**
     * Marquer un devis comme envoyé
     * 
     * Met à jour le statut d'envoi du devis à "envoye" sans envoyer réellement par email.
     * 
     * @param int $id ID du devis (facture de type proforma)
     * @param int $userId ID de l'utilisateur qui marque l'envoi
     * @return Facture
     * @throws \Exception Si le devis n'existe pas ou n'est pas de type proforma
     */
    public function marquerEnvoieDevis(int $id, int $userId): Facture
    {
        DB::beginTransaction();
        try {
            $facture = Facture::findOrFail($id);

            // Vérifier que c'est bien un devis (proforma)
            if ($facture->type !== 'proforma') {
                throw new \Exception('Cette fonction ne peut être utilisée que pour les devis (proforma). La facture est de type : ' . $facture->type);
            }

            // Pour les devis (proforma), pas besoin de validation par la hiérarchie
            // On peut marquer un devis comme envoyé même s'il n'est pas encore validé

            // Mettre à jour le statut d'envoi
            $facture->update([
                'statut_envoie_devis' => 'envoye',
                'date_envoi_devis' => now(),
                'envoye_devis_par' => $userId,
                'updated_by' => $userId
            ]);

            // Logger dans l'historique
            $this->historiqueService->log($id, 'devis_marque_envoye', [
                'description' => 'Devis marqué comme envoyé',
                'marque_par' => $userId,
                'date_envoi' => now()->toDateTimeString()
            ], $userId);

            Log::info('Devis marqué comme envoyé', [
                'facture_id' => $id,
                'user_id' => $userId,
                'statut_envoie_devis' => 'envoye'
            ]);

            DB::commit();
            return $facture->fresh();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors du marquage d\'envoi du devis', [
                'facture_id' => $id,
                'user_id' => $userId,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Marquer une facture comme envoyée
     * 
     * Met à jour le statut d'envoi de la facture à "envoye" sans envoyer réellement par email.
     * 
     * @param int $id ID de la facture (facture de type facture)
     * @param int $userId ID de l'utilisateur qui marque l'envoi
     * @return Facture
     * @throws \Exception Si la facture n'existe pas ou n'est pas de type facture
     */
    public function marquerEnvoieFacture(int $id, int $userId): Facture
    {
        DB::beginTransaction();
        try {
            $facture = Facture::findOrFail($id);

            // Vérifier que c'est bien une facture
            if ($facture->type !== 'facture') {
                throw new \Exception('Cette fonction ne peut être utilisée que pour les factures. Le document est de type : ' . $facture->type);
            }

            // Vérifier que la facture est validée par la hiérarchie
            if ($facture->etat_validation_interne !== 'valide_par_hierarchie') {
                throw new \Exception('La facture doit être validée par la hiérarchie avant de pouvoir être marquée comme envoyée.');
            }

            // Mettre à jour le statut d'envoi
            $facture->update([
                'statut_envoie_facture' => 'envoye',
                'date_envoi_facture' => now(),
                'envoye_facture_par' => $userId,
                'updated_by' => $userId
            ]);

            // Logger dans l'historique
            $this->historiqueService->log($id, 'facture_marquee_envoyee', [
                'description' => 'Facture marquée comme envoyée',
                'marque_par' => $userId,
                'date_envoi' => now()->toDateTimeString()
            ], $userId);

            Log::info('Facture marquée comme envoyée', [
                'facture_id' => $id,
                'user_id' => $userId,
                'statut_envoie_facture' => 'envoye'
            ]);

            DB::commit();
            return $facture->fresh();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors du marquage d\'envoi de la facture', [
                'facture_id' => $id,
                'user_id' => $userId,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
}

