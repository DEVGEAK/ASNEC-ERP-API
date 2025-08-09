<?php

namespace Asnec\Raa\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAntecedentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'antecedent.description' => ['nullable', 'string'],
            'antecedent.date_debut' => ['nullable', 'date'],
            'antecedent.date_operation' => ['nullable', 'date'],
            'antecedent.date_fin' => ['nullable', 'date'],
            'antecedent.statut' => ['nullable', Rule::in(['actif', 'resolu', 'en_cours', 'inconnu'])],
            'antecedent.severite' => ['nullable', Rule::in(['faible', 'moderee', 'severe', 'inconnue'])],
            'antecedent.rang_famille' => ['nullable', 'integer'],
            'antecedent.nombre_ligne' => ['nullable', 'integer'],
            'antecedent.type_tare' => ['nullable', Rule::in(['AS', 'SS'])],
            'antecedent.medecin_referent' => ['nullable', 'string'],
            'antecedent.contact_medecin_referent' => ['nullable', 'string'],
            'antecedent.derniere_consultation' => ['nullable', 'date'],
            'antecedent.lieu_suivi' => ['nullable', 'string'],
            'antecedent.informations_sanitaire_id' => ['nullable', 'integer', 'exists:informations_sanitaires,id'],
            'antecedent.ant_type_id' => ['nullable', 'integer', 'exists:ant_types,id'],
            'antecedent.prestation_id' => ['nullable', 'integer', 'exists:prestations,id'],
            'antecedent.nom_maladie' => ['nullable', 'string'],
            'antecedent.traitement_en_cours' => ['nullable', 'string'],
            'antecedent.date_diagnostic' => ['nullable', 'date'],
            'antecedent.reaction' => ['nullable', 'string'],
            'antecedent.date_decouverte' => ['nullable', 'date'],
            'antecedent.statut_allergie' => ['nullable', Rule::in(['confirmee', 'suspectee'])],

            // Ajout du tableau ordonnance
            'ordonnances' => ['nullable', 'array'],
            'ordonnances.*.prestation_id' => ['nullable', 'integer', 'exists:prestations,id'],
            'ordonnances.*.posologie' => ['nullable', 'string'],
            'ordonnances.*.qte' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'antecedent.required' => 'Les données de l\'antécédent sont obligatoires.',
            'antecedent.array' => 'L\'antécédent doit être un objet valide.',
            'antecedent.description.string' => 'La description doit être une chaîne de caractères.',
            'antecedent.date_debut.date' => 'La date de début doit être une date valide.',
            'antecedent.date_operation.date' => 'La date d\'opération doit être une date valide.',
            'antecedent.date_fin.date' => 'La date de fin doit être une date valide.',
            'antecedent.statut.in' => 'Le statut doit être : actif, resolu, en_cours ou inconnu.',
            'antecedent.severite.in' => 'La sévérité doit être : faible, moderee, severe ou inconnue.',
            'antecedent.rang_famille.integer' => 'Le rang familial doit être un entier.',
            'antecedent.nombre_ligne.integer' => 'Le nombre de lignes doit être un entier.',
            'antecedent.type_tare.in' => 'Le type de tare doit être : AS ou SS.',
            'antecedent.medecin_referent.string' => 'Le nom du médecin référent doit être une chaîne de caractères.',
            'antecedent.contact_medecin_referent.string' => 'Le contact du médecin référent doit être une chaîne de caractères.',
            'antecedent.derniere_consultation.date' => 'La date de la dernière consultation doit être une date valide.',
            'antecedent.lieu_suivi.string' => 'Le lieu de suivi doit être une chaîne de caractères.',
            'antecedent.informations_sanitaire_id.integer' => 'L\'ID des informations sanitaires doit être un entier.',
            'antecedent.informations_sanitaire_id.exists' => 'L\'ID des informations sanitaires spécifié n\'existe pas.',
            'antecedent.ant_type_id.integer' => 'L\'ID du type d\'antécédent doit être un entier.',
            'antecedent.ant_type_id.exists' => 'L\'ID du type d\'antécédent spécifié n\'existe pas.',
            'antecedent.prestation_id.integer' => 'L\'ID de la prestation doit être un entier.',
            'antecedent.prestation_id.exists' => 'L\'ID de la prestation spécifié n\'existe pas.',
            'antecedent.nom_maladie.string' => 'Le nom de la maladie doit être une chaîne de caractères.',
            'antecedent.traitement_en_cours.string' => 'Le traitement en cours doit être une chaîne de caractères.',
            'antecedent.date_diagnostic.date' => 'La date du diagnostic doit être une date valide.',
            'antecedent.reaction.string' => 'La réaction doit être une chaîne de caractères.',
            'antecedent.date_decouverte.date' => 'La date de découverte doit être une date valide.',
            'antecedent.statut_allergie.in' => 'Le statut d\'allergie doit être : confirmee ou suspectee.',

            // Messages pour ordonnances
            'ordonnances.array' => 'Les ordonnances doivent être un tableau.',
            'ordonnances.*.prestation_id.required' => 'L\'ID de la prestation est requis pour chaque ordonnance.',
            'ordonnances.*.prestation_id.integer' => 'L\'ID de la prestation doit être un entier.',
            'ordonnances.*.prestation_id.exists' => 'L\'ID de la prestation spécifié n\'existe pas.',
            'ordonnances.*.posologie.string' => 'La posologie doit être une chaîne de caractères.',
            'ordonnances.*.qte.required' => 'La quantité est requise pour chaque ordonnance.',
            'ordonnances.*.qte.integer' => 'La quantité doit être un entier.',
            'ordonnances.*.qte.min' => 'La quantité doit être au moins 1.',
        ];
    }
}
