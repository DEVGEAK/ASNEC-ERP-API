<?php

namespace Asnec\Crm\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Crm\App\Models\LeadContact;
use Asnec\Crm\App\Models\Lead;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class LeadContactController extends ApiResponse
{
    /**
     * Récupérer tous les contacts d'un lead
     */
    public function index($leadId): \Illuminate\Http\JsonResponse
    {
        try {
            $contacts = LeadContact::where('lead_id', $leadId)
                                  ->orderBy('principal', 'desc')
                                  ->orderBy('created_at', 'desc')
                                  ->get();

            return $this->sendSuccessResponse("Contacts du lead", $contacts);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Récupérer un contact spécifique
     */
    public function show($leadId, $contactId): \Illuminate\Http\JsonResponse
    {
        try {
            $contact = LeadContact::where('lead_id', $leadId)
                                 ->findOrFail($contactId);

            return $this->sendSuccessResponse("Contact trouvé", $contact);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Créer un nouveau contact pour un lead
     */
    public function store(Request $request, $leadId): \Illuminate\Http\JsonResponse
    {
        try {
            // Vérifier que le lead existe
            $lead = Lead::findOrFail($leadId);

            // Validation
            $validatedData = $request->validate([
                'nom' => 'required|string|max:100',
                'prenom' => 'required|string|max:100',
                'email' => 'required|email',
                'telephone' => 'nullable|string|max:20',
                'fonction' => 'nullable|string|max:100',
                'principal' => 'nullable|boolean'
            ]);

            // Si c'est un contact principal, désactiver les autres
            if (isset($validatedData['principal']) && $validatedData['principal']) {
                LeadContact::where('lead_id', $leadId)
                          ->update(['principal' => false]);
            }

            $contact = LeadContact::create([
                'lead_id' => $leadId,
                'nom' => $validatedData['nom'],
                'prenom' => $validatedData['prenom'],
                'email' => $validatedData['email'],
                'telephone' => $validatedData['telephone'] ?? null,
                'fonction' => $validatedData['fonction'] ?? null,
                'principal' => $validatedData['principal'] ?? false,
                'created_by' => auth()->id(),
            ]);

            return $this->sendSuccessResponse("Contact créé avec succès", $contact, 201);
        } catch (ValidationException $e) {
            return $this->sendErrorResponse("Erreur de validation", $e->errors(), 422);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Mettre à jour un contact
     */
    public function update(Request $request, $leadId, $contactId): \Illuminate\Http\JsonResponse
    {
        try {
            $contact = LeadContact::where('lead_id', $leadId)->findOrFail($contactId);

            // Validation
            $validatedData = $request->validate([
                'nom' => 'required|string|max:100',
                'prenom' => 'required|string|max:100',
                'email' => 'required|email',
                'telephone' => 'nullable|string|max:20',
                'fonction' => 'nullable|string|max:100',
                'principal' => 'nullable|boolean'
            ]);

            // Si c'est un contact principal, désactiver les autres
            if (isset($validatedData['principal']) && $validatedData['principal'] && !$contact->principal) {
                LeadContact::where('lead_id', $leadId)
                          ->where('id', '!=', $contactId)
                          ->update(['principal' => false]);
            }

            $contact->update([
                'nom' => $validatedData['nom'],
                'prenom' => $validatedData['prenom'],
                'email' => $validatedData['email'],
                'telephone' => $validatedData['telephone'] ?? null,
                'fonction' => $validatedData['fonction'] ?? null,
                'principal' => $validatedData['principal'] ?? false,
                'updated_by' => auth()->id(),
            ]);

            return $this->sendSuccessResponse("Contact mis à jour", $contact);
        } catch (ValidationException $e) {
            return $this->sendErrorResponse("Erreur de validation", $e->errors(), 422);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Supprimer un contact
     */
    public function destroy($leadId, $contactId): \Illuminate\Http\JsonResponse
    {
        try {
            $contact = LeadContact::where('lead_id', $leadId)->findOrFail($contactId);

            // Si c'est un contact principal et qu'il y a d'autres contacts
            if ($contact->principal) {
                $autresContacts = LeadContact::where('lead_id', $leadId)
                                            ->where('id', '!=', $contactId)
                                            ->count();

                if ($autresContacts > 0) {
                    // Promouvoir le contact le plus récent comme principal
                    $nouveauPrincipal = LeadContact::where('lead_id', $leadId)
                                                  ->where('id', '!=', $contactId)
                                                  ->orderBy('created_at', 'desc')
                                                  ->first();

                    if ($nouveauPrincipal) {
                        $nouveauPrincipal->update(['principal' => true]);
                    }
                }
            }

            $contact->delete();

            return $this->sendSuccessResponse("Contact supprimé", null);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Définir un contact comme principal
     */
    public function setPrincipal($leadId, $contactId): \Illuminate\Http\JsonResponse
    {
        try {
            $contact = LeadContact::where('lead_id', $leadId)->findOrFail($contactId);

            // Désactiver tous les autres contacts principaux
            LeadContact::where('lead_id', $leadId)
                       ->where('id', '!=', $contactId)
                       ->update(['principal' => false]);

            // Activer ce contact comme principal
            $contact->update([
                'principal' => true,
                'updated_by' => auth()->id()
            ]);

            return $this->sendSuccessResponse("Contact défini comme principal", $contact);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Obtenir le contact principal d'un lead
     */
    public function getPrincipal($leadId): \Illuminate\Http\JsonResponse
    {
        try {
            $contact = LeadContact::where('lead_id', $leadId)
                                 ->where('principal', true)
                                 ->first();

            if (!$contact) {
                return $this->sendSuccessResponse("Aucun contact principal", null);
            }

            return $this->sendSuccessResponse("Contact principal", $contact);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }
}

