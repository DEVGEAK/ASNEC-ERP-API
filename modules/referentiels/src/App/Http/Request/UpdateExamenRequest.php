<?php

namespace Asnec\Referentiels\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateExamenRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $examenId = $this->route('examen') ?? $this->route('id');

        return [
            // Données de l'examen principal
            'examen.code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('examens', 'code')->ignore($examenId)
            ],
            'examen.libelle' => 'required|string|min:3|max:200',
            'examen.categorie_bien_service_id' => 'required|integer|exists:categorie_bien_services,id',
            'examen.abreviation' => 'nullable|string|max:50',
            'examen.description' => 'nullable|string',
            'examen.type_examen' => 'required|in:Simple,Composite,Calcule,Tableau,Graphique',
            'examen.delai_rendu_heures' => 'nullable|integer|min:1',
            'examen.a_jeun_requis' => 'boolean',
            'examen.instructions_patient' => 'nullable|string',
            'examen.instructions_prelevement' => 'nullable|string',
            'examen.necessite_validation_biologiste' => 'boolean',
            'examen.template_rapport' => 'nullable|string|max:100',
            'examen.actif' => 'boolean',

            // Paramètres d'analyse (optionnel en update)
            'parametres' => 'nullable|array',
            'parametres.*.id' => 'nullable|integer|exists:parametres_analyse,id',
            'parametres.*.parametre.code' => 'required|string|max:20',
            'parametres.*.parametre.libelle' => 'required|string|max:100',
            'parametres.*.parametre.unite' => 'nullable|string|max:20',
            'parametres.*.parametre.type_resultat_id' => 'required|integer|exists:types_resultats,id',
            'parametres.*.parametre.decimales' => 'nullable|integer|min:0|max:4',
            'parametres.*.parametre.methode_analyse_id' => 'nullable|integer|exists:methode_analyses,id',
            'parametres.*.parametre.description' => 'nullable|string',

            // Configuration des paramètres
            'parametres.*.configuration.format_saisie' => 'required|in:input_number,input_text,select,textarea',
            'parametres.*.configuration.min_value' => 'nullable|numeric',
            'parametres.*.configuration.max_value' => 'nullable|numeric|gt:parametres.*.configuration.min_value',
            'parametres.*.configuration.masque_saisie' => 'nullable|string|max:50',
            'parametres.*.configuration.regex_validation' => 'nullable|string|max:255',
            'parametres.*.configuration.placeholder' => 'nullable|string|max:100',
            'parametres.*.configuration.aide_saisie' => 'nullable|string',
            'parametres.*.configuration.obligatoire' => 'boolean',

            // Liaison examen-paramètre
            'parametres.*.liaison_examen.ordre_affichage' => 'integer|min:1',
            'parametres.*.liaison_examen.obligatoire' => 'boolean',
            'parametres.*.liaison_examen.afficher_dans_rapport' => 'boolean',
            'parametres.*.liaison_examen.largeur_colonne' => 'integer|min:50|max:500',

            // Valeurs de référence
            'parametres.*.valeurs_reference' => 'nullable|array',
            'parametres.*.valeurs_reference.*.id' => 'nullable|integer|exists:valeurs_reference,id',
            'parametres.*.valeurs_reference.*.sexe' => 'nullable|in:M,F,Tous',
            'parametres.*.valeurs_reference.*.age_min' => 'nullable|integer|min:0',
            'parametres.*.valeurs_reference.*.age_max' => 'nullable|integer|min:0|gte:parametres.*.valeurs_reference.*.age_min',
            'parametres.*.valeurs_reference.*.condition_physiologique' => 'nullable|string|max:50',
            'parametres.*.valeurs_reference.*.semaine_grossesse' => 'nullable|integer|min:1|max:42',
            'parametres.*.valeurs_reference.*.valeur_min' => 'nullable|numeric',
            'parametres.*.valeurs_reference.*.valeur_max' => 'nullable|numeric|gt:parametres.*.valeurs_reference.*.valeur_min',
            'parametres.*.valeurs_reference.*.valeur_texte' => 'nullable|string|max:200',
            'parametres.*.valeurs_reference.*.unite' => 'required|string|max:20',
            'parametres.*.valeurs_reference.*.population' => 'nullable|string|max:50',
            'parametres.*.valeurs_reference.*.commentaire' => 'nullable|string',
            'parametres.*.valeurs_reference.*.actif' => 'boolean',

            // Valeurs critiques
            'parametres.*.valeurs_critiques' => 'nullable|array',
            'parametres.*.valeurs_critiques.*.id' => 'nullable|integer|exists:valeurs_critiques,id',
            'parametres.*.valeurs_critiques.*.valeur_critique_min' => 'nullable|numeric',
            'parametres.*.valeurs_critiques.*.valeur_critique_max' => 'nullable|numeric|gt:parametres.*.valeurs_critiques.*.valeur_critique_min',
            'parametres.*.valeurs_critiques.*.niveau_alerte' => 'required|in:Attention,Alerte,Critique',
            'parametres.*.valeurs_critiques.*.action_requise' => 'nullable|string',
            'parametres.*.valeurs_critiques.*.delai_notification_minutes' => 'nullable|integer|min:1',

            // Règles d'interprétation
            'parametres.*.regles_interpretation' => 'nullable|array',
            'parametres.*.regles_interpretation.*.id' => 'nullable|integer|exists:regles_interpretation,id',
            'parametres.*.regles_interpretation.*.nom_regle' => 'required|string|max:100',
            'parametres.*.regles_interpretation.*.condition_sql' => 'required|string',
            'parametres.*.regles_interpretation.*.interpretation' => 'required|string',
            'parametres.*.regles_interpretation.*.niveau_alerte' => 'required|in:Normal,Attention,Alerte,Critique',
            'parametres.*.regles_interpretation.*.couleur' => 'nullable|string|max:20',
            'parametres.*.regles_interpretation.*.message_technique' => 'nullable|string',
            'parametres.*.regles_interpretation.*.message_clinique' => 'nullable|string',
            'parametres.*.regles_interpretation.*.action_recommandee' => 'nullable|string',
            'parametres.*.regles_interpretation.*.ordre_priorite' => 'required|integer|min:1',
            'parametres.*.regles_interpretation.*.actif' => 'boolean',

            // Modèles de commentaires
            'parametres.*.modeles_commentaires' => 'nullable|array',
            'parametres.*.modeles_commentaires.*.id' => 'nullable|integer|exists:modeles_commentaires,id',
            'parametres.*.modeles_commentaires.*.titre' => 'nullable|string|max:100',
            'parametres.*.modeles_commentaires.*.commentaire' => 'required|string|min:10',
            'parametres.*.modeles_commentaires.*.type_commentaire' => 'required|in:Technique,Clinique,Recommandation,Conclusion',
            'parametres.*.modeles_commentaires.*.conditions_affichage' => 'nullable|json',
            'parametres.*.modeles_commentaires.*.categorie' => 'nullable|string|max:50',
            'parametres.*.modeles_commentaires.*.mots_cles' => 'nullable|string|max:255',
            'parametres.*.modeles_commentaires.*.actif' => 'boolean',

            // Conditions préanalytiques
            'conditions_preanalytiques' => 'nullable|array',
            'conditions_preanalytiques.*.id' => 'nullable|integer|exists:conditions_preanalytiques,id',
            'conditions_preanalytiques.*.type_condition' => 'required|in:JEJUNE,HEURE_PRELEVEMENT,MEDICAMENT,ACTIVITE_PHYSIQUE,HYDRATATION,AUTRE',
            'conditions_preanalytiques.*.description' => 'required|string|min:10',
            'conditions_preanalytiques.*.obligatoire' => 'boolean',
            'conditions_preanalytiques.*.message_patient' => 'nullable|string',

            // Champs pour suppression
            'parametres_to_delete' => 'nullable|array',
            'parametres_to_delete.*' => 'integer|exists:parametres_analyse,id',
            'valeurs_reference_to_delete' => 'nullable|array',
            'valeurs_reference_to_delete.*' => 'integer|exists:valeurs_reference,id',
            'valeurs_critiques_to_delete' => 'nullable|array',
            'valeurs_critiques_to_delete.*' => 'integer|exists:valeurs_critiques,id',
            'regles_interpretation_to_delete' => 'nullable|array',
            'regles_interpretation_to_delete.*' => 'integer|exists:regles_interpretation,id',
            'modeles_commentaires_to_delete' => 'nullable|array',
            'modeles_commentaires_to_delete.*' => 'integer|exists:modeles_commentaires,id',
            'conditions_preanalytiques_to_delete' => 'nullable|array',
            'conditions_preanalytiques_to_delete.*' => 'integer|exists:conditions_preanalytiques,id'
        ];
    }

    /**
     * Get custom validation messages.
     */
    public function messages(): array
    {
        return [
            'examen.code.required' => 'Le code de l\'examen est obligatoire',
            'examen.code.unique' => 'Ce code d\'examen existe déjà',
            'examen.libelle.required' => 'Le libellé de l\'examen est obligatoire',
            'examen.libelle.min' => 'Le libellé doit contenir au moins 3 caractères',
            'examen.type_examen.required' => 'Le type d\'examen est obligatoire',
            'examen.type_examen.in' => 'Le type d\'examen doit être: Simple, Composite, Calcule, Tableau ou Graphique',
            'examen.categorie_bien_service_id.required' => 'La catégorie d\'examen est obligatoire',
            'examen.categorie_bien_service_id.exists' => 'La catégorie sélectionnée n\'existe pas',

            'parametres.*.parametre.code.required' => 'Le code du paramètre est obligatoire',
            'parametres.*.parametre.libelle.required' => 'Le libellé du paramètre est obligatoire',
            'parametres.*.parametre.type_resultat_id.required' => 'Le type de résultat est obligatoire',
            'parametres.*.parametre.type_resultat_id.exists' => 'Le type de résultat sélectionné n\'existe pas',

            'parametres.*.configuration.format_saisie.required' => 'Le format de saisie est obligatoire',
            'parametres.*.configuration.format_saisie.in' => 'Format de saisie non valide',
            'parametres.*.configuration.max_value.gt' => 'La valeur maximale doit être supérieure à la valeur minimale',

            'parametres.*.valeurs_reference.*.unite.required' => 'L\'unité est obligatoire pour les valeurs de référence',

            'conditions_preanalytiques.*.type_condition.required' => 'Le type de condition est obligatoire',
            'conditions_preanalytiques.*.description.required' => 'La description de la condition est obligatoire',
            'conditions_preanalytiques.*.description.min' => 'La description doit contenir au moins 10 caractères'
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Nettoyer les données avant validation
        if ($this->has('examen.code')) {
            $this->merge([
                'examen' => array_merge($this->input('examen'), [
                    'code' => strtoupper(trim($this->input('examen.code')))
                ])
            ]);
        }
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            // Validation spécifique pour les examens de type Simple
            if ($this->input('examen.type_examen') === 'Simple') {
                // Pour un examen Simple, un seul paramètre est autorisé
                if (isset($this->input('parametres')) && count($this->input('parametres', [])) > 1) {
                    $validator->errors()->add('parametres', 'Un examen de type Simple ne peut avoir qu\'un seul paramètre');
                }

                // Le groupe_id doit être NULL pour les examens Simple
                foreach ($this->input('parametres', []) as $index => $parametre) {
                    if (isset($parametre['liaison_examen']['groupe_id']) && $parametre['liaison_examen']['groupe_id'] !== null) {
                        $validator->errors()->add("parametres.{$index}.liaison_examen.groupe_id", 'Le groupe doit être NULL pour un examen Simple');
                    }
                }
            }

            // Validation du format_saisie pour type numérique
            foreach ($this->input('parametres', []) as $index => $parametre) {
                if (isset($parametre['parametre']['type_resultat_id']) && $parametre['parametre']['type_resultat_id'] == 1) { // NUMERIQUE
                    if ($parametre['configuration']['format_saisie'] !== 'input_number') {
                        $validator->errors()->add("parametres.{$index}.configuration.format_saisie", 'Le format de saisie doit être "input_number" pour un type de résultat numérique');
                    }
                }
            }

            // Validation de l'unicité des codes de paramètres (excluant les existants)
            $codes = collect($this->input('parametres', []))->pluck('parametre.code')->filter();
            if ($codes->count() !== $codes->unique()->count()) {
                $validator->errors()->add('parametres', 'Les codes des paramètres doivent être uniques');
            }

            // Validation de l'unicité des ordres de priorité dans les règles d'interprétation
            foreach ($this->input('parametres', []) as $index => $parametre) {
                if (isset($parametre['regles_interpretation'])) {
                    $ordres = collect($parametre['regles_interpretation'])->pluck('ordre_priorite');
                    if ($ordres->count() !== $ordres->unique()->count()) {
                        $validator->errors()->add("parametres.{$index}.regles_interpretation", 'Les ordres de priorité doivent être uniques');
                    }
                }
            }
        });
    }
}