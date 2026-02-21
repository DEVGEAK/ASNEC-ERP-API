<?php

namespace Asnec\Ventes\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Communication\App\Jobs\SendEmailJob;
use Asnec\Communication\App\Models\CommunicationLog;
use Asnec\Ventes\App\Services\DevisService;
use Asnec\Raa\App\Models\Facture;
use Barryvdh\DomPDF\Facade\Pdf;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DevisController extends ApiResponse
{
    protected DevisService $devisService;

    public function __construct(DevisService $devisService)
    {
        $this->devisService = $devisService;
    }

    /**
     * Liste des devis (sans pagination)
     */
    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only([
                'status',
                'tiers_id',
                'lead_id',
                'opportunite_id',
                'mode_reglement_id',
                'date_proposition_debut',
                'date_proposition_fin',
                'search'
            ]);

            $devis = $this->devisService->filterDevis($filters);
            return $this->sendSuccessResponse("Liste des devis", $devis);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Liste des devis avec pagination
     */
    public function getDevisFiltered(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only([
                'status',
                'tiers_id',
                'lead_id',
                'opportunite_id',
                'mode_reglement_id',
                'date_proposition_debut',
                'date_proposition_fin',
                'search',
                'sort_by',
                'sort_order'
            ]);

            $perPage = $request->input('per_page', 20);
            $devis = $this->devisService->getDevisWithFilters($filters, $perPage);

            return $this->sendSuccessResponse("Liste des devis filtrés", $devis);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Afficher un devis spécifique
     */
    public function show($id): \Illuminate\Http\JsonResponse
    {
        try {
            $devis = $this->devisService->getAllDevis($id);
            return $this->sendSuccessResponse("Devis trouvé", $devis);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Créer un nouveau devis
     */
    public function store(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validated = $request->validate([
                'tiers_id' => 'nullable|exists:tiers,id',
                'lead_id' => 'nullable|exists:leads,id',
                'opportunite_id' => 'nullable|exists:opportunites,id',
                'date_proposition' => 'nullable|date',
                'duree_validite' => 'nullable|integer',
                'mode_reglement_id' => 'nullable|exists:modes_reglement,id',
                'date_expedition' => 'nullable|date',
                'date_livraison' => 'nullable|date',
                'note_public' => 'nullable|string',
                'note_privee' => 'nullable|string',
                'titre' => 'nullable|string|max:255',
                'code' => 'nullable|string|max:255|unique:factures,code',
                'montant_total' => 'nullable|numeric',
                'montant_a_payer' => 'nullable|numeric',
                'montant_reduction' => 'nullable|numeric',
                'status' => 'nullable|in:en attente,commandee,validee,payée,partielle,a rembourse',
                'taux_applicable' => 'nullable|in:taux global,taux partiel,standard',
            ]);

            $devis = $this->devisService->createDevis($validated);
            return $this->sendSuccessResponse("Devis créé avec succès", $devis);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Mettre à jour un devis
     */
    public function update(Request $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $validated = $request->validate([
                'tiers_id' => 'nullable|exists:tiers,id',
                'lead_id' => 'nullable|exists:leads,id',
                'opportunite_id' => 'nullable|exists:opportunites,id',
                'date_proposition' => 'nullable|date',
                'duree_validite' => 'nullable|integer',
                'mode_reglement_id' => 'nullable|integer',
                'date_expedition' => 'nullable|date',
                'date_livraison' => 'nullable|date',
                'note_public' => 'nullable|string',
                'note_privee' => 'nullable|string',
                'titre' => 'nullable|string|max:255',
                'code' => 'nullable|string|max:255|unique:factures,code,' . $id,
                'montant_total' => 'nullable|numeric',
                'montant_a_payer' => 'nullable|numeric',
                'montant_reduction' => 'nullable|numeric',
                'status' => 'nullable|in:en attente,commandee,validee,payée,partielle,a rembourse',
                'taux_applicable' => 'nullable|in:taux global,taux partiel,standard',
                'prestations' => 'nullable|array',
                'prestations.*.prestation_id' => 'required_with:prestations|integer|exists:prestations,id',
                'prestations.*.quantity' => 'nullable|integer|min:1',
                'prestations.*.montant_prestation' => 'nullable|numeric|min:0',
                'prestations.*.contenu' => 'nullable|string',
            ]);

            $devis = $this->devisService->updateDevis($validated, $id);
            return $this->sendSuccessResponse("Devis mis à jour avec succès", $devis);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Supprimer un devis
     */
    public function destroy($id): \Illuminate\Http\JsonResponse
    {
        try {
            $devis = Facture::where('type', 'proforma')->findOrFail($id);

            $devis->updated_by = auth()->id();
            $devis->save();
            $devis->delete();

            return $this->sendSuccessResponse("Devis supprimé avec succès", $devis);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Récupérer les devis en attente
     */
    public function getDevisEnAttente(): \Illuminate\Http\JsonResponse
    {
        try {
            $devis = $this->devisService->getDevisEnAttente();
            return $this->sendSuccessResponse("Liste des devis en attente", $devis);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Récupérer les devis validés
     */
    public function getDevisValides(): \Illuminate\Http\JsonResponse
    {
        try {
            $devis = $this->devisService->getDevisValides();
            return $this->sendSuccessResponse("Liste des devis validés", $devis);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Récupérer les devis par statut
     */
    public function getDevisByStatus($status): \Illuminate\Http\JsonResponse
    {
        try {
            $devis = $this->devisService->getDevisByStatus($status);
            return $this->sendSuccessResponse("Liste des devis avec le statut: {$status}", $devis);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Envoyer un devis par email (via job en arrière-plan) avec PDF en pièce jointe
     */
    public function envoyer(Request $request, $id): \Illuminate\Http\JsonResponse
    {
        $pdfPath = null;

        try {
            $validated = $request->validate([
                'to'      => 'required|email',
                'subject' => 'required|string|max:255',
                'body'    => 'required|string',
                'cc'      => 'nullable|array',
                'cc.*'    => 'email',
                'bcc'     => 'nullable|array',
                'bcc.*'   => 'email',
            ]);

            // Charger le devis avec toutes ses relations pour le PDF
            $devis = Facture::where('type', 'proforma')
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
            $pdf = Pdf::loadView('documents.devis', ['devis' => $devis])
                ->setPaper('a4', 'portrait');

            // Sauvegarder dans un fichier temporaire
            $fileName = 'Devis_' . ($devis->code ?? $devis->id) . '_' . now()->format('Ymd_His') . '.pdf';
            $relativePath = 'temp/devis/' . $fileName;
            Storage::put($relativePath, $pdf->output());
            $pdfPath = Storage::path($relativePath);

            // Créer le log de communication en attente
            $log = CommunicationLog::create([
                'channel'    => 'email',
                'type'       => 'email',
                'provider'   => 'smtp',
                'recipient'  => $validated['to'],
                'subject'    => $validated['subject'],
                'message'    => $validated['body'],
                'status'     => 'pending',
                'user_id'    => auth()->id(),
                'created_by' => auth()->id(),
            ]);

            // Préparer les options (cc/bcc + pièce jointe PDF)
            $options = [
                'attachments' => [
                    [
                        'path' => $pdfPath,
                        'name' => $fileName,
                        'mime' => 'application/pdf',
                    ],
                ],
                'temp_files' => [$pdfPath],
            ];
            if (!empty($validated['cc'])) {
                $options['cc'] = $validated['cc'];
            }
            if (!empty($validated['bcc'])) {
                $options['bcc'] = $validated['bcc'];
            }

            // Dispatcher le job en arrière-plan
            SendEmailJob::dispatch([
                'email'   => $validated['to'],
                'subject' => $validated['subject'],
                'message' => $validated['body'],
                'options' => $options,
                'log_id'  => $log->id,
                'user_id' => auth()->id(),
            ]);

            // Mettre à jour le statut d'envoi du devis immédiatement
            $devis->statut_envoie_devis = 'envoye';
            $devis->date_envoi_devis    = now();
            $devis->envoye_devis_par    = auth()->id();
            $devis->save();

            return $this->sendSuccessResponse(
                'Email mis en file d\'attente avec succès',
                [
                    'statut_envoie_devis' => 'envoye',
                    'date_envoi_devis'    => $devis->date_envoi_devis,
                ],
                202
            );
        } catch (Exception $e) {
            // Nettoyer le fichier temporaire en cas d'erreur
            if ($pdfPath && file_exists($pdfPath)) {
                @unlink($pdfPath);
            }
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Confirmer un devis (passer en statut "commandee" et créer une commande)
     */
    public function confirmer($id): \Illuminate\Http\JsonResponse
    {
        try {
            $devis = $this->devisService->confirmerDevis($id);
            return $this->sendSuccessResponse("Devis confirmé et commande créée avec succès", $devis);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
