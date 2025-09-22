<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Referentiels\App\Models\ContactTiers;
use Asnec\Referentiels\App\Models\Tiers;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ContactTiersController extends ApiResponse
{
    /**
     * Charger les relations de manière sécurisée
     */
    private function loadContactRelations(ContactTiers $contact): void
    {
        $contact->load(['tiers']);

        /*if (!is_null($contact->getAttribute('created_by'))) {
            $contact->load(['created_by']);
        }

        if (!is_null($contact->getAttribute('updated_by'))) {
            $contact->load(['updated_by']);
        }*/
    }
    /**
     * Récupérer tous les contacts d'un tiers
     */
    public function index($tiersId): \Illuminate\Http\JsonResponse
    {
        try {
            $contacts = ContactTiers::with(['created_by', 'updated_by'])
                                  ->where('tiers_id', $tiersId)
                                  ->orderBy('contact_principal', 'desc')
                                  ->orderBy('created_at', 'desc')
                                  ->get();

            return $this->sendSuccessResponse("Contacts du tiers", $contacts);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Récupérer un contact spécifique
     */
    public function show($tiersId, $contactId): \Illuminate\Http\JsonResponse
    {
        try {
            $contact = ContactTiers::with(['created_by', 'updated_by', 'tiers'])
                                 ->where('tiers_id', $tiersId)
                                 ->findOrFail($contactId);

            return $this->sendSuccessResponse("Contact trouvé", $contact);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Créer un nouveau contact pour un tiers
     */
    public function store(Request $request, $tiersId): \Illuminate\Http\JsonResponse
    {
        try {
            // Log des données reçues pour debug
            \Log::info('ContactTiers::store - Données reçues', [
                'tiersId' => $tiersId,
                'data' => $request->all()
            ]);

            // Vérifier que le tiers existe
            $tiers = Tiers::findOrFail($tiersId);

            // Validation
            $validatedData = $request->validate([
                'nom' => 'required|string|max:100',
                'telephone' => 'nullable|string|max:20',
                'adresse' => 'nullable|string',
                'fonction' => 'nullable|string|max:100',
                'note' => 'nullable|string',
                'contact_principal' => 'nullable|boolean'
            ]);

            \Log::info('ContactTiers::store - Données validées', $validatedData);

            $contact = ContactTiers::create([
                'tiers_id' => $tiersId,
                'nom' => $validatedData['nom'],
                'telephone' => $validatedData['telephone'] ?? null,
                'adresse' => $validatedData['adresse'] ?? null,
                'fonction' => $validatedData['fonction'] ?? null,
                'note' => $validatedData['note'] ?? null,
                'contact_principal' => $validatedData['contact_principal'] ?? false,
                'created_by' => auth()->id(),
            ]);

            $this->loadContactRelations($contact);

            \Log::info('ContactTiers::store - Contact créé avec succès', ['contact_id' => $contact->id]);

            return $this->sendSuccessResponse("Contact créé avec succès", $contact);
        } catch (ValidationException $e) {
            \Log::error('ContactTiers::store - Erreur de validation', ['errors' => $e->errors()]);
            return $this->sendErrorResponse("Erreur de validation", $e->errors(), 422);
        } catch (Exception $e) {
            \Log::error('ContactTiers::store - Exception', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Mettre à jour un contact
     */
    public function update(Request $request, $tiersId, $contactId): \Illuminate\Http\JsonResponse
    {
        try {
            $contact = ContactTiers::where('tiers_id', $tiersId)->findOrFail($contactId);

            // Validation
            $validatedData = $request->validate([
                'nom' => 'required|string|max:100',
                'telephone' => 'nullable|string|max:20',
                'adresse' => 'nullable|string',
                'fonction' => 'nullable|string|max:100',
                'note' => 'nullable|string',
                'contact_principal' => 'nullable|boolean'
            ]);

            $contact->update([
                'nom' => $validatedData['nom'],
                'telephone' => $validatedData['telephone'] ?? null,
                'adresse' => $validatedData['adresse'] ?? null,
                'fonction' => $validatedData['fonction'] ?? null,
                'note' => $validatedData['note'] ?? null,
                'contact_principal' => $validatedData['contact_principal'] ?? false,
                'updated_by' => auth()->id(),
            ]);

            $this->loadContactRelations($contact);

            return $this->sendSuccessResponse("Contact mis à jour", $contact);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Supprimer un contact
     */
    public function destroy($tiersId, $contactId): \Illuminate\Http\JsonResponse
    {
        try {
            $contact = ContactTiers::where('tiers_id', $tiersId)->findOrFail($contactId);

            // Vérifier qu'on ne supprime pas le dernier contact principal si il y a d'autres contacts
            if ($contact->contact_principal) {
                $autresContacts = ContactTiers::where('tiers_id', $tiersId)
                                            ->where('id', '!=', $contactId)
                                            ->count();

                if ($autresContacts > 0) {
                    // Promouvoir automatiquement le contact le plus récent comme principal
                    $nouveauPrincipal = ContactTiers::where('tiers_id', $tiersId)
                                                  ->where('id', '!=', $contactId)
                                                  ->orderBy('created_at', 'desc')
                                                  ->first();

                    if ($nouveauPrincipal) {
                        $nouveauPrincipal->update(['contact_principal' => true]);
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
    public function setPrincipal($tiersId, $contactId): \Illuminate\Http\JsonResponse
    {
        try {
            $contact = ContactTiers::where('tiers_id', $tiersId)->findOrFail($contactId);

            // Désactiver tous les autres contacts principaux pour ce tiers
            ContactTiers::where('tiers_id', $tiersId)
                       ->where('id', '!=', $contactId)
                       ->update(['contact_principal' => false]);

            // Activer ce contact comme principal
            $contact->update([
                'contact_principal' => true,
                'updated_by' => auth()->id()
            ]);

            $this->loadContactRelations($contact);

            return $this->sendSuccessResponse("Contact défini comme principal", $contact);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Rechercher des contacts par nom ou fonction
     */
    public function search(Request $request, $tiersId): \Illuminate\Http\JsonResponse
    {
        try {
            $search = $request->get('q', '');

            $contacts = ContactTiers::where('tiers_id', $tiersId)
                                  ->where(function($query) use ($search) {
                                      $query->where('nom', 'LIKE', "%{$search}%")
                                            ->orWhere('fonction', 'LIKE', "%{$search}%")
                                            ->orWhere('telephone', 'LIKE', "%{$search}%");
                                  })
                                  ->orderBy('contact_principal', 'desc')
                                  ->orderBy('created_at', 'desc')
                                  ->get();

            return $this->sendSuccessResponse("Résultats de recherche", $contacts);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Obtenir le contact principal d'un tiers
     */
    public function getPrincipal($tiersId): \Illuminate\Http\JsonResponse
    {
        try {
            $contact = ContactTiers::where('tiers_id', $tiersId)
                                 ->where('contact_principal', true)
                                 ->first();

            if (!$contact) {
                return $this->sendSuccessResponse("Aucun contact principal", null);
            }

            $this->loadContactRelations($contact);

            return $this->sendSuccessResponse("Contact principal", $contact);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Obtenir les statistiques des contacts d'un tiers
     */
    public function getStatistics($tiersId): \Illuminate\Http\JsonResponse
    {
        try {
            $stats = [
                'total_contacts' => ContactTiers::where('tiers_id', $tiersId)->count(),
                'avec_telephone' => ContactTiers::where('tiers_id', $tiersId)
                                                ->whereNotNull('telephone')
                                                ->where('telephone', '!=', '')
                                                ->count(),
                'avec_fonction' => ContactTiers::where('tiers_id', $tiersId)
                                              ->whereNotNull('fonction')
                                              ->where('fonction', '!=', '')
                                              ->count(),
                'contact_principal' => ContactTiers::where('tiers_id', $tiersId)
                                                 ->where('contact_principal', true)
                                                 ->exists()
            ];

            return $this->sendSuccessResponse("Statistiques des contacts", $stats);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }
}