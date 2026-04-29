<?php

namespace Asnec\Comptabilite\App\Services\Facture;

use Asnec\Communication\App\Jobs\SendEmailJob;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureEnvoiService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureHistoriqueService;
use Asnec\Comptabilite\App\Models\Facture;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class FactureEnvoiService implements IFactureEnvoiService
{
    protected IFactureHistoriqueService $historiqueService;

    public function __construct(IFactureHistoriqueService $historiqueService)
    {
        $this->historiqueService = $historiqueService;
    }

    /**
     * Envoyer un devis au client
     */
    public function envoyerDevis(int $id, int $userId, array $options = [])
    {
        DB::beginTransaction();
        try {
            $facture = Facture::where('type', 'proforma')->findOrFail($id);

            $facture->update([
                'statut_envoie_devis' => 'envoye',
                'date_envoi_devis' => now(),
                'envoye_devis_par' => $userId,
                'updated_by' => $userId
            ]);

            // Envoyer l'email avec le PDF généré depuis le template de l'entreprise
            if (!empty($options['to'])) {
                SendEmailJob::dispatch([
                    'email'         => $options['to'],
                    'subject'       => $options['subject'] ?? ('Devis ' . ($facture->code ?? '#' . $id)),
                    'message'       => $options['body'] ?? '',
                    'facture_id'    => $facture->id,
                    'document_type' => 'devis',
                    'user_id'       => $userId,
                    'options'       => [
                        'cc'       => $options['cc'] ?? [],
                        'bcc'      => $options['bcc'] ?? [],
                        'priority' => 'high',
                    ],
                ]);
            }

            // Logger dans l'historique
            $this->historiqueService->log($id, 'devis_envoye', [
                'description' => 'Devis envoyé au client',
                'envoye_par' => $userId,
                'email' => $options['to'] ?? null
            ], $userId);

            DB::commit();
            return $facture->fresh();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Envoyer une facture au client
     */
    public function envoyerFacture(int $id, int $userId, array $options = [])
    {
        DB::beginTransaction();
        try {
            $facture = Facture::where('type', 'facture')->findOrFail($id);

            $facture->update([
                'statut_envoie_facture' => 'envoye',
                'date_envoi_facture' => now(),
                'envoye_facture_par' => $userId,
                'updated_by' => $userId
            ]);

            // TODO: Générer le PDF et envoyer par email
            // if (isset($options['email'])) {
            //     $this->sendEmail($facture, $options['email']);
            // }

            // Logger dans l'historique
            $this->historiqueService->log($id, 'facture_envoyee', [
                'description' => 'Facture envoyée au client',
                'envoye_par' => $userId,
                'email' => $options['email'] ?? null
            ], $userId);

            DB::commit();
            return $facture->fresh();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}

