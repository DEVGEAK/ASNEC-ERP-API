<?php

namespace Asnec\Comptabilite\App\Services\Facture;

use Asnec\Comptabilite\App\Interfaces\Facture\IFactureEtatService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureHistoriqueService;
use Asnec\Comptabilite\App\Models\Facture;
use Illuminate\Support\Facades\DB;

class FactureEtatService implements IFactureEtatService
{
    protected IFactureHistoriqueService $historiqueService;

    public function __construct(IFactureHistoriqueService $historiqueService)
    {
        $this->historiqueService = $historiqueService;
    }

    /**
     * Valider un document par la hiérarchie (validation interne)
     */
    public function validateInterne(int $id, int $userId)
    {
        DB::beginTransaction();
        try {
            $facture = Facture::findOrFail($id);

            $updateData = [
                'etat_validation_interne' => 'valide_par_hierarchie',
                'date_validation_interne' => now(),
                'validated_by' => $userId,
                'updated_by' => $userId
            ];

            // Si c'est une facture et que date_facture n'est pas encore définie, la définir automatiquement
            if ($facture->type === 'facture' && !$facture->date_facture) {
                $updateData['date_facture'] = now()->format('Y-m-d');
            }

            $facture->update($updateData);

            // Logger dans l'historique
            $this->historiqueService->log($id, 'validation_interne', [
                'description' => 'Document validé par la hiérarchie',
                'validated_by' => $userId
            ], $userId);

            DB::commit();
            return $facture->fresh();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Valider ou refuser un devis par le client (validation externe)
     */
    public function validateExterne(int $id, string $etat, int $userId)
    {
        DB::beginTransaction();
        try {
            $facture = Facture::where('type', 'proforma')->findOrFail($id);

            if (!in_array($etat, ['valide_par_client', 'refuse'])) {
                throw new \InvalidArgumentException("État invalide pour validation externe: {$etat}");
            }

            $facture->update([
                'etat_validation_externe' => $etat,
                'date_validation_externe' => now(),
                'validation_externe_par' => $userId,
                'updated_by' => $userId
            ]);

            // Logger dans l'historique
            $description = $etat === 'valide_par_client' 
                ? 'Devis validé par le client' 
                : 'Devis refusé par le client';
            
            $this->historiqueService->log($id, 'validation_externe', [
                'description' => $description,
                'etat' => $etat,
                'validation_externe_par' => $userId
            ], $userId);

            DB::commit();
            return $facture->fresh();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Annuler un document
     */
    public function annuler(int $id, int $userId, ?string $raison = null)
    {
        DB::beginTransaction();
        try {
            $facture = Facture::findOrFail($id);

            $facture->update([
                'etat_validation_interne' => 'annule',
                'date_annulation' => now(),
                'annule_par' => $userId,
                'updated_by' => $userId
            ]);

            // Logger dans l'historique
            $this->historiqueService->log($id, 'annulation', [
                'description' => 'Document annulé' . ($raison ? " - Raison: {$raison}" : ''),
                'raison' => $raison,
                'annule_par' => $userId
            ], $userId);

            DB::commit();
            return $facture->fresh();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Archiver un document
     */
    public function archiver(int $id, int $userId)
    {
        DB::beginTransaction();
        try {
            $facture = Facture::findOrFail($id);

            $facture->update([
                'etat_validation_interne' => 'archive',
                'date_archivage' => now(),
                'archive_par' => $userId,
                'updated_by' => $userId
            ]);

            // Logger dans l'historique
            $this->historiqueService->log($id, 'archivage', [
                'description' => 'Document archivé',
                'archive_par' => $userId
            ], $userId);

            DB::commit();
            return $facture->fresh();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}

