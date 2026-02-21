<?php

namespace Asnec\Comptabilite\App\Services\Facture;

use Asnec\Comptabilite\App\Interfaces\Facture\IFactureEnvoiService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureHistoriqueService;
use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Communication\App\Jobs\SendEmailJob;
use Asnec\Communication\App\Models\CommunicationLog;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class FactureEnvoiService implements IFactureEnvoiService
{
    protected IFactureHistoriqueService $historiqueService;

    public function __construct(IFactureHistoriqueService $historiqueService)
    {
        $this->historiqueService = $historiqueService;
    }

    /**
     * Envoyer un devis au client par email (PDF en pièce jointe)
     */
    public function envoyerDevis(int $id, int $userId, array $options = [])
    {
        $pdfPath = null;

        DB::beginTransaction();
        try {
            // Charger le devis avec toutes ses relations pour le PDF
            $facture = Facture::where('type', 'proforma')
                ->with([
                    'tiers',
                    'lead',
                    'modeReglement',
                    'facture_prestations',
                    'facture_prestations.prestation',
                    'facture_prestations.taxes',
                    'facture_prestations.taxes.taxe',
                    'facture_prestations.taxes.enfantsTaxes',
                    'facture_prestations.taxes.enfantsTaxes.taxe',
                ])
                ->findOrFail($id);

            // Générer le PDF
            $pdf = Pdf::loadView('documents.devis', ['devis' => $facture])
                ->setPaper('a4', 'portrait');

            // Sauvegarder dans un fichier temporaire
            $fileName    = 'Devis_' . ($facture->code ?? $facture->id) . '_' . now()->format('Ymd_His') . '.pdf';
            $storagePath = 'temp/devis/' . $fileName;
            Storage::put($storagePath, $pdf->output());
            $pdfPath = Storage::path($storagePath);

            // Créer le log de communication en attente
            $log = CommunicationLog::create([
                'channel'    => 'email',
                'type'       => 'email',
                'provider'   => 'smtp',
                'recipient'  => $options['to'],
                'subject'    => $options['subject'],
                'message'    => $options['body'],
                'status'     => 'pending',
                'user_id'    => $userId,
                'created_by' => $userId,
            ]);

            // Préparer les options avec pièce jointe
            $jobOptions = [
                'attachments' => [[
                    'path' => $pdfPath,
                    'name' => $fileName,
                    'mime' => 'application/pdf',
                ]],
                'temp_files' => [$pdfPath],
            ];
            if (!empty($options['cc'])) {
                $jobOptions['cc'] = $options['cc'];
            }
            if (!empty($options['bcc'])) {
                $jobOptions['bcc'] = $options['bcc'];
            }

            // Dispatcher le job en arrière-plan
            SendEmailJob::dispatch([
                'email'   => $options['to'],
                'subject' => $options['subject'],
                'message' => $options['body'],
                'options' => $jobOptions,
                'log_id'  => $log->id,
                'user_id' => $userId,
            ]);

            // Mettre à jour le statut d'envoi
            $facture->update([
                'statut_envoie_devis' => 'envoye',
                'date_envoi_devis'    => now(),
                'envoye_devis_par'    => $userId,
                'updated_by'          => $userId,
            ]);

            // Logger dans l'historique
            $this->historiqueService->log($id, 'devis_envoye', [
                'description' => 'Devis envoyé au client par email',
                'envoye_par'  => $userId,
                'email'       => $options['to'],
            ], $userId);

            DB::commit();
            return $facture->fresh();
        } catch (\Exception $e) {
            DB::rollBack();
            if ($pdfPath && file_exists($pdfPath)) {
                @unlink($pdfPath);
            }
            throw $e;
        }
    }

    /**
     * Envoyer une facture au client par email (PDF en pièce jointe)
     */
    public function envoyerFacture(int $id, int $userId, array $options = [])
    {
        $pdfPath = null;

        DB::beginTransaction();
        try {
            // Charger la facture avec toutes ses relations pour le PDF
            $facture = Facture::where('type', 'facture')
                ->with([
                    'tiers',
                    'modeReglement',
                    'facture_prestations',
                    'facture_prestations.prestation',
                    'facture_prestations.taxes',
                    'facture_prestations.taxes.taxe',
                    'facture_prestations.taxes.enfantsTaxes',
                    'facture_prestations.taxes.enfantsTaxes.taxe',
                ])
                ->findOrFail($id);

            // Générer le PDF
            $pdf = Pdf::loadView('documents.facture', ['facture' => $facture])
                ->setPaper('a4', 'portrait');

            // Sauvegarder dans un fichier temporaire
            $fileName    = 'Facture_' . ($facture->code ?? $facture->id) . '_' . now()->format('Ymd_His') . '.pdf';
            $storagePath = 'temp/factures/' . $fileName;
            Storage::put($storagePath, $pdf->output());
            $pdfPath = Storage::path($storagePath);

            // Créer le log de communication en attente
            $log = CommunicationLog::create([
                'channel'    => 'email',
                'type'       => 'email',
                'provider'   => 'smtp',
                'recipient'  => $options['to'],
                'subject'    => $options['subject'],
                'message'    => $options['body'],
                'status'     => 'pending',
                'user_id'    => $userId,
                'created_by' => $userId,
            ]);

            // Préparer les options avec pièce jointe
            $jobOptions = [
                'attachments' => [[
                    'path' => $pdfPath,
                    'name' => $fileName,
                    'mime' => 'application/pdf',
                ]],
                'temp_files' => [$pdfPath],
            ];
            if (!empty($options['cc'])) {
                $jobOptions['cc'] = $options['cc'];
            }
            if (!empty($options['bcc'])) {
                $jobOptions['bcc'] = $options['bcc'];
            }

            // Dispatcher le job en arrière-plan
            SendEmailJob::dispatch([
                'email'   => $options['to'],
                'subject' => $options['subject'],
                'message' => $options['body'],
                'options' => $jobOptions,
                'log_id'  => $log->id,
                'user_id' => $userId,
            ]);

            // Mettre à jour le statut d'envoi
            $facture->update([
                'statut_envoie_facture' => 'envoye',
                'date_envoi_facture'    => now(),
                'envoye_facture_par'    => $userId,
                'updated_by'            => $userId,
            ]);

            // Logger dans l'historique
            $this->historiqueService->log($id, 'facture_envoyee', [
                'description' => 'Facture envoyée au client par email',
                'envoye_par'  => $userId,
                'email'       => $options['to'],
            ], $userId);

            DB::commit();
            return $facture->fresh();
        } catch (\Exception $e) {
            DB::rollBack();
            if ($pdfPath && file_exists($pdfPath)) {
                @unlink($pdfPath);
            }
            throw $e;
        }
    }
}
