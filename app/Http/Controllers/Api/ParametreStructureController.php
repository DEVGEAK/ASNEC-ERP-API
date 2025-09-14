<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ParametreStructure;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ParametreStructureController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = ParametreStructure::query();

            // Filtres
            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('nom_structure', 'LIKE', "%{$search}%")
                      ->orWhere('sigle', 'LIKE', "%{$search}%")
                      ->orWhere('ville', 'LIKE', "%{$search}%");
                });
            }

            if ($request->filled('type_structure')) {
                $query->where('type_structure', $request->type_structure);
            }

            if ($request->filled('ville')) {
                $query->where('ville', 'LIKE', "%{$request->ville}%");
            }

            if ($request->filled('is_active')) {
                $query->where('is_active', $request->boolean('is_active'));
            }

            if ($request->filled('is_principale')) {
                $query->where('is_principale', $request->boolean('is_principale'));
            }

            $structures = $query->orderBy('nom_structure', 'asc')->get();

            return response()->json([
                'success' => true,
                'message' => 'Liste des paramètres de structure',
                'data' => $structures
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des paramètres de structure',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                // INFORMATIONS GÉNÉRALES
                'nom_structure' => 'required|string|max:255',
                'sigle' => 'nullable|string|max:50',
                'type_structure' => ['required', Rule::in(['entreprise', 'hopital', 'laboratoire', 'clinique', 'pharmacie', 'autre'])],
                'statut_juridique' => ['nullable', Rule::in(['SARL', 'SA', 'ETS', 'SARLU', 'autre'])],
                'description' => 'nullable|string',
                'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
                'slogan' => 'nullable|string|max:255',

                // IDENTIFIANTS OFFICIELS
                'rccm' => 'nullable|string|max:255|unique:parametre_structure,rccm',
                'scient' => 'nullable|string|max:255',
                'siet' => 'nullable|string|max:255',
                'niu' => 'nullable|string|max:255|unique:parametre_structure,niu',
                'numero_contribuable' => 'nullable|string|max:255',
                'numero_autorisation' => 'nullable|string|max:255',
                'date_creation' => 'nullable|date',
                'date_autorisation' => 'nullable|date',

                // ADRESSE ET LOCALISATION
                'adresse_complete' => 'nullable|string',
                'ville' => 'required|string|max:255',
                'region' => 'nullable|string|max:255',
                'pays' => 'nullable|string|max:255',
                'code_postal' => 'nullable|string|max:20',
                'boite_postale' => 'nullable|string|max:255',
                'latitude' => 'nullable|numeric|between:-90,90',
                'longitude' => 'nullable|numeric|between:-180,180',

                // CONTACTS
                'telephone_principal' => 'nullable|string|max:20',
                'telephone_secondaire' => 'nullable|string|max:20',
                'whatsapp' => 'nullable|string|max:20',
                'fax' => 'nullable|string|max:20',
                'email_principal' => 'nullable|email|max:255',
                'email_secondaire' => 'nullable|email|max:255',
                'site_web' => 'nullable|url|max:255',
                'facebook' => 'nullable|string|max:255',
                'linkedin' => 'nullable|string|max:255',
                'twitter' => 'nullable|string|max:255',

                // INFORMATIONS BANCAIRES
                'nom_banque_principale' => 'nullable|string|max:255',
                'rib_principal' => 'nullable|string|max:255',
                'iban_principal' => 'nullable|string|max:255',
                'swift_principal' => 'nullable|string|max:255',
                'nom_banque_secondaire' => 'nullable|string|max:255',
                'rib_secondaire' => 'nullable|string|max:255',
                'iban_secondaire' => 'nullable|string|max:255',
                'swift_secondaire' => 'nullable|string|max:255',
                'mobile_money' => 'nullable|string|max:20',
                'mobile_money2' => 'nullable|string|max:255',

                // RESPONSABLES
                'nom_responsable' => 'nullable|string|max:255',
                'fonction_responsable' => 'nullable|string|max:255',

                // PARAMÈTRES SYSTÈME
                'devise_principale' => 'nullable|string|max:10',
                'langue_principale' => 'nullable|string|max:10',
                'fuseau_horaire' => 'nullable|string|max:255',
                'format_date' => 'nullable|string|max:20',
                'format_heure' => 'nullable|string|max:20',

                // PARAMÈTRES MÉTIER
                'heure_ouverture' => 'nullable|date_format:H:i',
                'heure_fermeture' => 'nullable|date_format:H:i',

                // MÉTA-DONNÉES (status_system exclu)
                'is_active' => 'nullable|in:0,1,true,false,"0","1","true","false"',
                'is_principale' => 'nullable|in:0,1,true,false,"0","1","true","false"',
            ]);

            // Convertir les booléens
            $validated['is_active'] = $request->boolean('is_active', true);
            $validated['is_principale'] = $request->boolean('is_principale', false);

            // Gestion de l'upload du logo
            if ($request->hasFile('logo')) {
                $logoPath = $request->file('logo')->store('logos', 'public');
                $validated['logo'] = $logoPath;
            }

            $structure = ParametreStructure::create($validated);

            return response()->json([
                'success' => true,
                'message' => 'Paramètre de structure créé avec succès',
                'data' => $structure
            ], 201);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la création du paramètre de structure',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(ParametreStructure $parametreStructure): JsonResponse
    {
        try {
            return response()->json([
                'success' => true,
                'message' => 'Détails du paramètre de structure',
                'data' => $parametreStructure
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération du paramètre de structure',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, ParametreStructure $parametreStructure): JsonResponse
    {
        try {
            $validated = $request->validate([
                // INFORMATIONS GÉNÉRALES
                'nom_structure' => 'required|string|max:255',
                'sigle' => 'nullable|string|max:50',
                'type_structure' => ['required', Rule::in(['entreprise', 'hopital', 'laboratoire', 'clinique', 'pharmacie', 'autre'])],
                'statut_juridique' => ['nullable', Rule::in(['SARL', 'SA', 'ETS', 'SARLU', 'autre'])],
                'description' => 'nullable|string',
                'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
                'slogan' => 'nullable|string|max:255',

                // IDENTIFIANTS OFFICIELS
                'rccm' => 'nullable|string|max:255|unique:parametre_structure,rccm,' . $parametreStructure->id,
                'scient' => 'nullable|string|max:255',
                'siet' => 'nullable|string|max:255',
                'niu' => 'nullable|string|max:255|unique:parametre_structure,niu,' . $parametreStructure->id,
                'numero_contribuable' => 'nullable|string|max:255',
                'numero_autorisation' => 'nullable|string|max:255',
                'date_creation' => 'nullable|date',
                'date_autorisation' => 'nullable|date',

                // ADRESSE ET LOCALISATION
                'adresse_complete' => 'nullable|string',
                'ville' => 'required|string|max:255',
                'region' => 'nullable|string|max:255',
                'pays' => 'nullable|string|max:255',
                'code_postal' => 'nullable|string|max:20',
                'boite_postale' => 'nullable|string|max:255',
                'latitude' => 'nullable|numeric|between:-90,90',
                'longitude' => 'nullable|numeric|between:-180,180',

                // CONTACTS
                'telephone_principal' => 'nullable|string|max:20',
                'telephone_secondaire' => 'nullable|string|max:20',
                'whatsapp' => 'nullable|string|max:20',
                'fax' => 'nullable|string|max:20',
                'email_principal' => 'nullable|email|max:255',
                'email_secondaire' => 'nullable|email|max:255',
                'site_web' => 'nullable|url|max:255',
                'facebook' => 'nullable|string|max:255',
                'linkedin' => 'nullable|string|max:255',
                'twitter' => 'nullable|string|max:255',

                // INFORMATIONS BANCAIRES
                'nom_banque_principale' => 'nullable|string|max:255',
                'rib_principal' => 'nullable|string|max:255',
                'iban_principal' => 'nullable|string|max:255',
                'swift_principal' => 'nullable|string|max:255',
                'nom_banque_secondaire' => 'nullable|string|max:255',
                'rib_secondaire' => 'nullable|string|max:255',
                'iban_secondaire' => 'nullable|string|max:255',
                'swift_secondaire' => 'nullable|string|max:255',
                'mobile_money' => 'nullable|string|max:20',
                'mobile_money2' => 'nullable|string|max:255',

                // RESPONSABLES
                'nom_responsable' => 'nullable|string|max:255',
                'fonction_responsable' => 'nullable|string|max:255',

                // PARAMÈTRES SYSTÈME
                'devise_principale' => 'nullable|string|max:10',
                'langue_principale' => 'nullable|string|max:10',
                'fuseau_horaire' => 'nullable|string|max:255',
                'format_date' => 'nullable|string|max:20',
                'format_heure' => 'nullable|string|max:20',

                // PARAMÈTRES MÉTIER
                'heure_ouverture' => 'nullable|date_format:H:i',
                'heure_fermeture' => 'nullable|date_format:H:i',

                // MÉTA-DONNÉES (status_system exclu)
                'is_active' => 'nullable|in:0,1,true,false,"0","1","true","false"',
                'is_principale' => 'nullable|in:0,1,true,false,"0","1","true","false"',
            ]);

            // Convertir les booléens
            $validated['is_active'] = $request->boolean('is_active', $parametreStructure->is_active ?? true);
            $validated['is_principale'] = $request->boolean('is_principale', $parametreStructure->is_principale ?? false);

            // Gestion de l'upload du logo
            if ($request->hasFile('logo')) {
                // Supprimer l'ancien logo s'il existe
                if ($parametreStructure->logo && Storage::disk('public')->exists($parametreStructure->logo)) {
                    Storage::disk('public')->delete($parametreStructure->logo);
                }

                $logoPath = $request->file('logo')->store('logos', 'public');
                $validated['logo'] = $logoPath;
            }

            $parametreStructure->update($validated);

            return response()->json([
                'success' => true,
                'message' => 'Paramètre de structure mis à jour avec succès',
                'data' => $parametreStructure->fresh()
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la mise à jour du paramètre de structure',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(ParametreStructure $parametreStructure): JsonResponse
    {
        try {
            // Supprimer le logo s'il existe
            if ($parametreStructure->logo && Storage::disk('public')->exists($parametreStructure->logo)) {
                Storage::disk('public')->delete($parametreStructure->logo);
            }

            $parametreStructure->delete();

            return response()->json([
                'success' => true,
                'message' => 'Paramètre de structure supprimé avec succès'
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la suppression du paramètre de structure',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get options for dropdowns
     */
    public function getOptions(): JsonResponse
    {
        try {
            return response()->json([
                'success' => true,
                'message' => 'Options pour les formulaires',
                'data' => [
                    'types_structure' => ParametreStructure::getTypesStructure(),
                    'statuts_juridiques' => ParametreStructure::getStatutsJuridiques(),
                    'devises' => ParametreStructure::getDevises(),
                    'langues' => ParametreStructure::getLangues(),
                    'fuseaux_horaires' => ParametreStructure::getFuseauxHoraires(),
                ]
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des options',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}