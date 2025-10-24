<?php

namespace Asnec\Crm\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Crm\App\Models\OpportuniteContact;
use Asnec\Crm\App\Models\Opportunite;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class OpportuniteContactController extends ApiResponse
{
    /**
     * Récupérer tous les contacts d'une opportunité
     */
    public function index($opportuniteId): \Illuminate\Http\JsonResponse
    {
        try {
            $contacts = OpportuniteContact::where('opportunite_id', $opportuniteId)
                                          ->orderBy('principal', 'desc')
                                          ->orderBy('created_at', 'desc')
                                          ->get();

            return $this->sendSuccessResponse("Contacts de l'opportunité", $contacts);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Récupérer un contact spécifique
     */
    public function show($opportuniteId, $contactId): \Illuminate\Http\JsonResponse
    {
        try {
            $contact = OpportuniteContact::where('opportunite_id', $opportuniteId)
                                         ->findOrFail($contactId);

            return $this->sendSuccessResponse("Contact trouvé", $contact);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Créer un nouveau contact pour une opportunité
     */
    public function store(Request $request, $opportuniteId): \Illuminate\Http\JsonResponse
    {
        try {
            // Vérifier que l'opportunité existe
            $opportunite = Opportunite::findOrFail($opportuniteId);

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
                OpportuniteContact::where('opportunite_id', $opportuniteId)
                                  ->update(['principal' => false]);
            }

            $contact = OpportuniteContact::create([
                'opportunite_id' => $opportuniteId,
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
    public function update(Request $request, $opportuniteId, $contactId): \Illuminate\Http\JsonResponse
    {
        try {
            $contact = OpportuniteContact::where('opportunite_id', $opportuniteId)->findOrFail($contactId);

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
                OpportuniteContact::where('opportunite_id', $opportuniteId)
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
    public function destroy($opportuniteId, $contactId): \Illuminate\Http\JsonResponse
    {
        try {
            $contact = OpportuniteContact::where('opportunite_id', $opportuniteId)->findOrFail($contactId);

            // Si c'est un contact principal et qu'il y a d'autres contacts
            if ($contact->principal) {
                $autresContacts = OpportuniteContact::where('opportunite_id', $opportuniteId)
                                                    ->where('id', '!=', $contactId)
                                                    ->count();

                if ($autresContacts > 0) {
                    // Promouvoir le contact le plus récent comme principal
                    $nouveauPrincipal = OpportuniteContact::where('opportunite_id', $opportuniteId)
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
    public function setPrincipal($opportuniteId, $contactId): \Illuminate\Http\JsonResponse
    {
        try {
            $contact = OpportuniteContact::where('opportunite_id', $opportuniteId)->findOrFail($contactId);

            // Désactiver tous les autres contacts principaux
            OpportuniteContact::where('opportunite_id', $opportuniteId)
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
     * Obtenir le contact principal d'une opportunité
     */
    public function getPrincipal($opportuniteId): \Illuminate\Http\JsonResponse
    {
        try {
            $contact = OpportuniteContact::where('opportunite_id', $opportuniteId)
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

