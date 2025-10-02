<?php

namespace Asnec\Referentiels\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class StoreExamenTexteLibreRequest extends FormRequest
{
    /**
     * Détermine si l'utilisateur est autorisé à faire cette requête.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Règles de validation pour la création d'un examen TEXTE_LIBRE.
     */
    public function rules(): array
    {
        return [
            // === DONNÉES EXAMEN ===
            'examen.code' => 'required|string|max:20|unique:examens,code',
            'examen.libelle' => 'required|string|max:200',
            'examen.description' => 'nullable|string|max:500',
            'examen.type_examen' => 'required|in:Simple,Composite,Calcule,Tableau,Graphique',
            'examen.categorie_examen_id' => 'required|integer|exists:categorie_examens,id',
            'examen.delai_rendu_heures' => 'nullable|integer|min:1|max:168',
            'examen.a_jeun_requis' => 'nullable|boolean',
            'examen.necessite_validation_biologiste' => 'nullable|boolean',
            'examen.actif' => 'nullable|boolean',
            'examen.commentaire_interne' => 'nullable|string|max:1000',

            // === DONNÉES PRESTATION ===
            'prestation.categorie_bien_service_id' => 'required|integer|exists:categories_bien_services,id',
            'prestation.type' => 'nullable|string|max:50',
            'prestation.tag' => 'nullable|string|max:100',
            'prestation.prix' => 'nullable|numeric|min:0',
            'prestation.actif' => 'nullable|boolean',

            // === PARAMÈTRES D'ANALYSE (AU MOINS 1) ===
            'parametres' => 'required|array|min:1',
            'parametres.*.parametre.code' => 'required|string|max:20',
            'parametres.*.parametre.libelle' => 'required|string|max:200',
            'parametres.*.parametre.description' => 'nullable|string|max:500',
            'parametres.*.parametre.type_resultat_id' => [
                'required',
                'integer',
                'exists:types_resultats,id',
                function ($attribute, $value, $fail) {
                    // Vérifier que le type de résultat est TEXTE_LIBRE
                    $typeResultat = \DB::table('types_resultats')->where('id', $value)->first();
                    if (!$typeResultat || strtoupper($typeResultat->libelle) !== 'TEXTE_LIBRE') {
                        $fail('Le type de résultat doit être TEXTE_LIBRE pour ce type d\'examen.');
                    }
                }
            ],
            'parametres.*.parametre.methode_analyse_id' => 'required|integer|exists:methode_analyses,id',
            'parametres.*.parametre.unite' => 'nullable|string|max:20',
            'parametres.*.parametre.actif' => 'nullable|boolean',

            // === CONFIGURATION PARAMÈTRE ===
            'parametres.*.configuration.format_saisie' => [
                'required',
                'in:textarea,input_text',
                function ($attribute, $value, $fail) {
                    // Validation spécifique pour TEXTE_LIBRE
                    if (!in_array($value, ['textarea', 'input_text'])) {
                        $fail('Le format de saisie doit être "textarea" ou "input_text" pour un examen TEXTE_LIBRE.');
                    }
                }
            ],
            'parametres.*.configuration.taille_affichage' => 'nullable|integer|min:50|max:500',
            'parametres.*.configuration.hauteur_affichage' => 'nullable|integer|min:50|max:300',
            'parametres.*.configuration.placeholder_text' => 'nullable|string|max:200',
            'parametres.*.configuration.longueur_max_caracteres' => 'nullable|integer|min:10|max:10000',
            'parametres.*.configuration.validation_pattern' => 'nullable|string|max:500',
            'parametres.*.configuration.message_aide' => 'nullable|string|max:500',
            'parametres.*.configuration.actif' => 'nullable|boolean',

            // === LIAISON EXAMEN-PARAMÈTRE ===
            'parametres.*.liaison_examen.groupe_id' => [
                'nullable',
                'integer',
                function ($attribute, $value, $fail) {
                    // Pour un examen Simple, groupe_id doit être NULL
                    $typeExamen = $this->input('examen.type_examen');
                    if ($typeExamen === 'Simple' && $value !== null) {
                        $fail('Le groupe_id doit être NULL pour un examen de type Simple.');
                    }
                }
            ],
            'parametres.*.liaison_examen.ordre_affichage' => 'nullable|integer|min:1',
            'parametres.*.liaison_examen.obligatoire' => 'nullable|boolean',
            'parametres.*.liaison_examen.afficher_dans_rapport' => 'nullable|boolean',
            'parametres.*.liaison_examen.largeur_colonne' => 'nullable|integer|min:50|max:300',

            // === MODÈLES DE COMMENTAIRES (optionnel mais recommandé) ===
            'parametres.*.modeles_commentaires' => 'nullable|array',
            'parametres.*.modeles_commentaires.*.libelle' => 'required|string|max:100',
            'parametres.*.modeles_commentaires.*.texte_modele' => 'required|string|max:2000',
            'parametres.*.modeles_commentaires.*.type_commentaire' => 'required|in:Technique,Clinique,Recommandation,Conclusion',
            'parametres.*.modeles_commentaires.*.niveau_alerte' => 'nullable|in:Normal,Attention,Alerte,Critique',
            'parametres.*.modeles_commentaires.*.conditions_affichage' => 'nullable|json',
            'parametres.*.modeles_commentaires.*.actif' => 'nullable|boolean',

            // === CONDITIONS PRÉANALYTIQUES ===
            'conditions_preanalytiques' => 'nullable|array',
            'conditions_preanalytiques.*.type_condition' => 'required|in:JEJUNE,HEURE_PRELEVEMENT,MEDICAMENT,ACTIVITE_PHYSIQUE,HYDRATATION,AUTRE',
            'conditions_preanalytiques.*.libelle' => 'required|string|max:200',
            'conditions_preanalytiques.*.description' => 'nullable|string|max:1000',
            'conditions_preanalytiques.*.valeur_attendue' => 'nullable|string|max:200',
            'conditions_preanalytiques.*.obligatoire' => 'nullable|boolean',
            'conditions_preanalytiques.*.ordre_affichage' => 'nullable|integer|min:1',

            // === PROTOCOLES D'EXAMENS (spécifique TEXTE_LIBRE) ===
            'protocoles_examens' => 'nullable|array',
            'protocoles_examens.*.type_protocole' => 'nullable|string|in:Prélèvement,Préparation,Interprétation',
            'protocoles_examens.*.titre' => 'required|string|max:200',
            'protocoles_examens.*.description' => 'required|string|max:2000',
            'protocoles_examens.*.instructions' => 'nullable|string|max:5000',
            'protocoles_examens.*.ordre' => 'nullable|integer|min:1',
            'protocoles_examens.*.etapes_protocole' => 'nullable|json',
            'protocoles_examens.*.duree_estimee_minutes' => 'nullable|integer|min:1|max:480',
            'protocoles_examens.*.niveau_complexite' => 'nullable|in:Simple,Moyen,Complexe,Expert',
            'protocoles_examens.*.materiel_requis' => 'nullable|json',
            'protocoles_examens.*.precautions_particulieres' => 'nullable|string|max:1000',
            'protocoles_examens.*.ordre_execution' => 'nullable|integer|min:1',
            'protocoles_examens.*.actif' => 'nullable|boolean',

            // === TABLEAUX D'INTERPRÉTATION ===
            'tableaux_interpretation' => 'nullable|array',
            'tableaux_interpretation.*.parametre_id' => 'nullable|integer',
            'tableaux_interpretation.*.nom_tableau' => 'required|string|max:100',
            'tableaux_interpretation.*.critere_ligne' => 'required|string|max:50',
            'tableaux_interpretation.*.critere_colonne' => 'required|string|max:50',
            'tableaux_interpretation.*.donnees' => 'nullable|json',
            'tableaux_interpretation.*.actif' => 'nullable|boolean',

            // === PROFILS GRAPHIQUES ===
            'profils_graphiques' => 'nullable|array',
            'profils_graphiques.*.examen_prescrit_id' => 'nullable|integer',
            'profils_graphiques.*.type_profil' => 'required|string|in:AA,AS,SS,AC,SC,CC,Autre',
            'profils_graphiques.*.image_path' => 'nullable|string|max:255',
            'profils_graphiques.*.donnees_courbe' => 'nullable|json',
            'profils_graphiques.*.interpretation' => 'nullable|string|max:2000',
            'profils_graphiques.*.actif' => 'nullable|boolean',
        ];
    }

    /**
     * Messages d'erreur personnalisés.
     */
    public function messages(): array
    {
        return [
            // Messages pour l'examen
            'examen.code.required' => 'Le code de l\'examen est obligatoire.',
            'examen.code.unique' => 'Ce code d\'examen existe déjà.',
            'examen.libelle.required' => 'Le libellé de l\'examen est obligatoire.',
            'examen.type_examen.required' => 'Le type d\'examen est obligatoire.',
            'examen.type_examen.in' => 'Le type d\'examen doit être : Simple, Composite, Calcule, Tableau ou Graphique.',
            'examen.categorie_examen_id.required' => 'La catégorie d\'examen est obligatoire.',
            'examen.categorie_examen_id.exists' => 'La catégorie d\'examen sélectionnée n\'existe pas.',

            // Messages pour la prestation
            'prestation.categorie_bien_service_id.required' => 'La catégorie de bien et service est obligatoire.',
            'prestation.categorie_bien_service_id.exists' => 'La catégorie de bien et service sélectionnée n\'existe pas.',

            // Messages pour les paramètres
            'parametres.required' => 'Au moins un paramètre d\'analyse est obligatoire.',
            'parametres.min' => 'Au moins un paramètre d\'analyse est obligatoire.',
            'parametres.*.parametre.code.required' => 'Le code du paramètre est obligatoire.',
            'parametres.*.parametre.libelle.required' => 'Le libellé du paramètre est obligatoire.',
            'parametres.*.parametre.type_resultat_id.required' => 'Le type de résultat est obligatoire.',
            'parametres.*.parametre.type_resultat_id.exists' => 'Le type de résultat sélectionné n\'existe pas.',
            'parametres.*.parametre.methode_analyse_id.required' => 'La méthode d\'analyse est obligatoire.',
            'parametres.*.parametre.methode_analyse_id.exists' => 'La méthode d\'analyse sélectionnée n\'existe pas.',

            // Messages pour la configuration
            'parametres.*.configuration.format_saisie.required' => 'Le format de saisie est obligatoire.',
            'parametres.*.configuration.format_saisie.in' => 'Le format de saisie doit être "textarea" ou "input_text" pour un examen TEXTE_LIBRE.',
            'parametres.*.configuration.taille_affichage.min' => 'La taille d\'affichage doit être au minimum de 50.',
            'parametres.*.configuration.taille_affichage.max' => 'La taille d\'affichage doit être au maximum de 500.',
            'parametres.*.configuration.hauteur_affichage.min' => 'La hauteur d\'affichage doit être au minimum de 50.',
            'parametres.*.configuration.hauteur_affichage.max' => 'La hauteur d\'affichage doit être au maximum de 300.',
            'parametres.*.configuration.longueur_max_caracteres.min' => 'La longueur maximale doit être au minimum de 10 caractères.',
            'parametres.*.configuration.longueur_max_caracteres.max' => 'La longueur maximale doit être au maximum de 10000 caractères.',

            // Messages pour les modèles de commentaires
            'parametres.*.modeles_commentaires.*.libelle.required' => 'Le libellé du modèle de commentaire est obligatoire.',
            'parametres.*.modeles_commentaires.*.texte_modele.required' => 'Le texte du modèle est obligatoire.',
            'parametres.*.modeles_commentaires.*.type_commentaire.required' => 'Le type de commentaire est obligatoire.',
            'parametres.*.modeles_commentaires.*.type_commentaire.in' => 'Le type de commentaire doit être : Technique, Clinique, Recommandation ou Conclusion.',
            'parametres.*.modeles_commentaires.*.niveau_alerte.in' => 'Le niveau d\'alerte doit être : Normal, Attention, Alerte ou Critique.',
            'parametres.*.modeles_commentaires.*.conditions_affichage.json' => 'Les conditions d\'affichage doivent être au format JSON valide.',

            // Messages pour les conditions préanalytiques
            'conditions_preanalytiques.*.type_condition.required' => 'Le type de condition est obligatoire.',
            'conditions_preanalytiques.*.type_condition.in' => 'Le type de condition doit être : JEJUNE, HEURE_PRELEVEMENT, MEDICAMENT, ACTIVITE_PHYSIQUE, HYDRATATION ou AUTRE.',
            'conditions_preanalytiques.*.libelle.required' => 'Le libellé de la condition est obligatoire.',

            // Messages pour les protocoles d'examens
            'protocoles_examens.*.type_protocole.in' => 'Le type de protocole doit être : Prélèvement, Préparation ou Interprétation.',
            'protocoles_examens.*.titre.required' => 'Le titre du protocole est obligatoire.',
            'protocoles_examens.*.description.required' => 'La description du protocole est obligatoire.',
            'protocoles_examens.*.instructions.max' => 'Les instructions ne peuvent pas dépasser 5000 caractères.',
            'protocoles_examens.*.ordre.min' => 'L\'ordre doit être au minimum de 1.',
            'protocoles_examens.*.etapes_protocole.required' => 'Les étapes du protocole sont obligatoires.',
            'protocoles_examens.*.etapes_protocole.json' => 'Les étapes du protocole doivent être au format JSON valide.',
            'protocoles_examens.*.duree_estimee_minutes.min' => 'La durée estimée doit être au minimum de 1 minute.',
            'protocoles_examens.*.duree_estimee_minutes.max' => 'La durée estimée doit être au maximum de 480 minutes (8 heures).',
            'protocoles_examens.*.niveau_complexite.in' => 'Le niveau de complexité doit être : Simple, Moyen, Complexe ou Expert.',
            'protocoles_examens.*.materiel_requis.json' => 'Le matériel requis doit être au format JSON valide.',
            'protocoles_examens.*.ordre_execution.min' => 'L\'ordre d\'exécution doit être au minimum de 1.',

            // Messages pour les tableaux d'interprétation
            'tableaux_interpretation.*.parametre_id.required' => 'L\'ID du paramètre est obligatoire.',
            'tableaux_interpretation.*.parametre_id.exists' => 'Le paramètre sélectionné n\'existe pas.',
            'tableaux_interpretation.*.nom_tableau.required' => 'Le nom du tableau est obligatoire.',
            'tableaux_interpretation.*.critere_ligne.required' => 'Le critère de ligne est obligatoire.',
            'tableaux_interpretation.*.critere_colonne.required' => 'Le critère de colonne est obligatoire.',
            'tableaux_interpretation.*.donnees.required' => 'Les données du tableau sont obligatoires.',
            'tableaux_interpretation.*.donnees.json' => 'Les données doivent être au format JSON valide.',

            // Messages pour les profils graphiques
            'profils_graphiques.*.examen_prescrit_id.required' => 'L\'ID de l\'examen prescrit est obligatoire.',
            'profils_graphiques.*.type_profil.required' => 'Le type de profil est obligatoire.',
            'profils_graphiques.*.type_profil.in' => 'Le type de profil doit être : AA, AS, SS, AC, SC, CC ou Autre.',
            'profils_graphiques.*.donnees_courbe.json' => 'Les données de courbe doivent être au format JSON valide.',
            'profils_graphiques.*.interpretation.max' => 'L\'interprétation ne peut pas dépasser 2000 caractères.',
        ];
    }

    /**
     * Validation personnalisée après la validation des règles de base.
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            // Validation globale : vérifier qu'il n'y a pas de données interdites pour TEXTE_LIBRE
            $parametres = $this->input('parametres', []);

            foreach ($parametres as $index => $parametreData) {
                // Vérifier qu'il n'y a pas de valeurs_reference
                if (isset($parametreData['valeurs_reference'])) {
                    $validator->errors()->add(
                        "parametres.{$index}.valeurs_reference",
                        'Les valeurs de référence ne sont pas autorisées pour un examen TEXTE_LIBRE.'
                    );
                }

                // Vérifier qu'il n'y a pas de valeurs_critiques
                if (isset($parametreData['valeurs_critiques'])) {
                    $validator->errors()->add(
                        "parametres.{$index}.valeurs_critiques",
                        'Les valeurs critiques ne sont pas autorisées pour un examen TEXTE_LIBRE.'
                    );
                }

                // Vérifier qu'il n'y a pas de regles_interpretation
                if (isset($parametreData['regles_interpretation'])) {
                    $validator->errors()->add(
                        "parametres.{$index}.regles_interpretation",
                        'Les règles d\'interprétation ne sont pas autorisées pour un examen TEXTE_LIBRE.'
                    );
                }
            }

            // Validation de cohérence : si a_jeun_requis = true, il devrait y avoir au moins une condition JEJUNE
            $aJeunRequis = $this->input('examen.a_jeun_requis');
            $conditions = $this->input('conditions_preanalytiques', []);

            if ($aJeunRequis) {
                $hasJejuneCondition = collect($conditions)->contains('type_condition', 'JEJUNE');
                if (!$hasJejuneCondition) {
                    $validator->errors()->add(
                        'conditions_preanalytiques',
                        'Au moins une condition de type JEJUNE est recommandée lorsque l\'examen requiert le jeûne.'
                    );
                }
            }
        });
    }
}