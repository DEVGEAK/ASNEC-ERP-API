<?php

namespace Asnec\Facturation\App\Services;

use Asnec\Communication\App\Jobs\SendEmailJob;
use Asnec\Communication\App\Models\CommunicationLog;
use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Facturation\App\Interfaces\IFacturationEnvoiService;
use Asnec\Facturation\App\Interfaces\IFacturationHistoriqueService;
use Illuminate\Support\Facades\DB;

class FacturationEnvoiService implements IFacturationEnvoiService
{
    public function __construct(
        protected IFacturationHistoriqueService $historiqueService
    ) {
    }

    public function envoyerDevis(int $id, int $userId, array $options = [])
    {
        DB::beginTransaction();

        try {
            $facture = Facture::where('type', 'proforma')->findOrFail($id);

            $log = CommunicationLog::create([
                'channel' => 'email',
                'type' => 'email',
                'provider' => 'smtp',
                'recipient' => $options['to'],
                'subject' => $options['subject'],
                'message' => $options['body'],
                'status' => 'pending',
                'user_id' => $userId,
                'created_by' => $userId,
            ]);

            $jobOptions = [];

            if (!empty($options['cc'])) {
                $jobOptions['cc'] = $options['cc'];
            }

            if (!empty($options['bcc'])) {
                $jobOptions['bcc'] = $options['bcc'];
            }

            SendEmailJob::dispatch([
                'email'         => $options['to'],
                'subject'       => $options['subject'],
                'message'       => $options['body'],
                'options'       => $jobOptions,
                'log_id'        => $log->id,
                'user_id'       => $userId,
                'facture_id'    => $id,
                'document_type' => 'devis',
            ]);

            $facture->update([
                'statut_envoie_devis' => 'envoye',
                'date_envoi_devis' => now(),
                'envoye_devis_par' => $userId,
                'updated_by' => $userId,
            ]);

            $this->historiqueService->log($id, 'devis_envoye', [
                'description' => 'Devis envoye au client par email',
                'envoye_par' => $userId,
                'email' => $options['to'],
            ], $userId);

            DB::commit();

            return $facture->fresh();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function envoyerFacture(int $id, int $userId, array $options = [])
    {
        DB::beginTransaction();

        try {
            $facture = Facture::where('type', 'facture')->findOrFail($id);

            $log = CommunicationLog::create([
                'channel' => 'email',
                'type' => 'email',
                'provider' => 'smtp',
                'recipient' => $options['to'],
                'subject' => $options['subject'],
                'message' => $options['body'],
                'status' => 'pending',
                'user_id' => $userId,
                'created_by' => $userId,
            ]);

            $jobOptions = [];

            if (!empty($options['cc'])) {
                $jobOptions['cc'] = $options['cc'];
            }

            if (!empty($options['bcc'])) {
                $jobOptions['bcc'] = $options['bcc'];
            }

            SendEmailJob::dispatch([
                'email'         => $options['to'],
                'subject'       => $options['subject'],
                'message'       => $options['body'],
                'options'       => $jobOptions,
                'log_id'        => $log->id,
                'user_id'       => $userId,
                'facture_id'    => $id,
                'document_type' => 'facture',
            ]);

            $facture->update([
                'statut_envoie_facture' => 'envoye',
                'date_envoi_facture' => now(),
                'envoye_facture_par' => $userId,
                'updated_by' => $userId,
            ]);

            $this->historiqueService->log($id, 'facture_envoyee', [
                'description' => 'Facture envoyee au client par email',
                'envoye_par' => $userId,
                'email' => $options['to'],
            ], $userId);

            DB::commit();

            return $facture->fresh();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
