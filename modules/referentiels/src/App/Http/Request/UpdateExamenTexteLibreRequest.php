<?php

namespace Asnec\Referentiels\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class UpdateExamenTexteLibreRequest extends FormRequest
{
    /**
     * Détermine si l'utilisateur est autorisé à faire cette requête.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Règles de validation pour la mise à jour d'un examen TEXTE_LIBRE.
     */
    public function rules(): array
    {
        $examenId = $this->route('id');

        return [
            // === DONNÉES EXAMEN ===
            'examen.code' => "nullable|string|max:20|unique:examens,code,{$examenId}",
            'examen.libelle' => 'nullable|string|max:200',
            'examen.description' => 'nullable|string|max:500',
            'examen.type_examen' => 'nullable|in:Simple,Composite,Calcule,Tableau,Graphique',
            'examen.categorie_examen_id' => 'nullable|integer|exists:categorie_examens,id',
            'examen.delai_rendu_heures' => 'nullable|integer|min:1|max:168',
            'examen.a_jeun_requis' => 'nullable|boolean',
            'examen.necessite_validation_biologiste' => 'nullable|boolean',
            'examen.actif' => 'nullable|boolean',
            'examen.commentaire_interne' => 'nullable|string|max:1000',

            // === DONNÉES PRESTATION ===
            'prestation.categorie_bien_service_id' => 'nullable|integer|exists:categories_bien_services,id',
            'prestation.type' => 'nullable|string|max:50',
            'prestation.tag' => 'nullable|string|max:100',
            'prestation.prix' => 'nullable|numeric|min:0',
            'prestation.actif' => 'nullable|boolean',

            // === PARAMÈTRES D'ANALYSE ===
            'parametres' => 'nullable|array',
            'parametres.*.id' => 'nullable|integer|exists:parametres_analyse,id',
            'parametres.*.parametre.code' => 'nullable|string|max:20',
            'parametres.*.parametre.libelle' => 'nullable|string|max:200',
            'parametres.*.parametre.description' => 'nullable|string|max:500',
            'parametres.*.parametre.type_resultat_id' => [
                'nullable',
                'integer',
                'exists:types_resultats,id',
                function ($attribute, $value, $fail) {
                    if ($value) {
                        // Vérifier que le type de résultat est TEXTE_LIBRE
                        $typeResultat = \DB::table('types_resultats')->where('id', $value)->first();
                        if (!$typeResultat || strtoupper($typeResultat->libelle) !== 'TEXTE_LIBRE') {
                            $fail('Le type de résultat doit être TEXTE_LIBRE pour ce type d\'examen.');
                        }
                    }
                }
            ],
            'parametres.*.parametre.methode_analyse_id' => 'nullable|integer|exists:methode_analyses,id',
            'parametres.*.parametre.unite' => 'nullable|string|max:20',
            'parametres.*.parametre.actif' => 'nullable|boolean',

            // === CONFIGURATION PARAMÈTRE ===
            'parametres.*.configuration.format_saisie' => [
                'nullable',
                'in:textarea,input_text',
                function ($attribute, $value, $fail) {
                    if ($value && !in_array($value, ['textarea', 'input_text'])) {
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

            // === MODÈLES DE COMMENTAIRES ===
            'parametres.*.modeles_commentaires' => 'nullable|array',
            'parametres.*.modeles_commentaires.*.id' => 'nullable|integer|exists:modeles_commentaires,id',
            'parametres.*.modeles_commentaires.*.libelle' => 'nullable|string|max:100',
            'parametres.*.modeles_commentaires.*.texte_modele' => 'nullable|string|max:2000',
            'parametres.*.modeles_commentaires.*.type_commentaire' => 'nullable|in:Technique,Clinique,Recommandation,Conclusion',
            'parametres.*.modeles_commentaires.*.niveau_alerte' => 'nullable|in:Normal,Attention,Alerte,Critique',
            'parametres.*.modeles_commentaires.*.conditions_affichage' => 'nullable|json',
            'parametres.*.modeles_commentaires.*.actif' => 'nullable|boolean',

            // === CONDITIONS PRÉANALYTIQUES ===
            'conditions_preanalytiques' => 'nullable|array',
            'conditions_preanalytiques.*.id' => 'nullable|integer|exists:conditions_preanalytiques,id',
            'conditions_preanalytiques.*.type_condition' => 'nullable|in:JEJUNE,HEURE_PRELEVEMENT,MEDICAMENT,ACTIVITE_PHYSIQUE,HYDRATATION,AUTRE',
            'conditions_preanalytiques.*.libelle' => 'nullable|string|max:200',
            'conditions_preanalytiques.*.description' => 'nullable|string|max:1000',
            'conditions_preanalytiques.*.valeur_attendue' => 'nullable|string|max:200',
            'conditions_preanalytiques.*.obligatoire' => 'nullable|boolean',
            'conditions_preanalytiques.*.ordre_affichage' => 'nullable|integer|min:1',

            // === PROTOCOLES D'EXAMENS ===
            'protocoles_examens' => 'nullable|array',
            'protocoles_examens.*.id' => 'nullable|integer|exists:protocoles_examens,id',
            'protocoles_examens.*.titre' => 'nullable|string|max:200',
            'protocoles_examens.*.description' => 'nullable|string|max:2000',
            'protocoles_examens.*.etapes_protocole' => 'nullable|json',
            'protocoles_examens.*.duree_estimee_minutes' => 'nullable|integer|min:1|max:480',
            'protocoles_examens.*.niveau_complexite' => 'nullable|in:Simple,Moyen,Complexe,Expert',
            'protocoles_examens.*.materiel_requis' => 'nullable|json',
            'protocoles_examens.*.precautions_particulieres' => 'nullable|string|max:1000',
            'protocoles_examens.*.ordre_execution' => 'nullable|integer|min:1',
            'protocoles_examens.*.actif' => 'nullable|boolean',

            // === SUPPRESSIONS ===
            'parametres_to_delete' => 'nullable|array',
            'parametres_to_delete.*' => 'integer|exists:parametres_analyse,id',
            'modeles_commentaires_to_delete' => 'nullable|array',
            'modeles_commentaires_to_delete.*' => 'integer|exists:modeles_commentaires,id',
            'conditions_preanalytiques_to_delete' => 'nullable|array',
            'conditions_preanalytiques_to_delete.*' => 'integer|exists:conditions_preanalytiques,id',
            'protocoles_examens_to_delete' => 'nullable|array',
            'protocoles_examens_to_delete.*' => 'integer|exists:protocoles_examens,id',
        ];
    }

    /**
     * Messages d'erreur personnalisés.
     */
    public function messages(): array
    {
        return [
            // Messages pour l'examen
            'examen.code.unique' => 'Ce code d\'examen existe déjà.',
            'examen.libelle.max' => 'Le libellé de l\'examen ne peut pas dépasser 200 caractères.',
            'examen.type_examen.in' => 'Le type d\'examen doit être : Simple, Composite, Calcule, Tableau ou Graphique.',
            'examen.categorie_examen_id.exists' => 'La catégorie d\'examen sélectionnée n\'existe pas.',
            'examen.delai_rendu_heures.min' => 'Le délai de rendu doit être au minimum de 1 heure.',
            'examen.delai_rendu_heures.max' => 'Le délai de rendu ne peut pas dépasser 168 heures (7 jours).',

            // Messages pour la prestation
            'prestation.categorie_bien_service_id.exists' => 'La catégorie de bien et service sélectionnée n\'existe pas.',
            'prestation.prix.min' => 'Le prix ne peut pas être négatif.',

            // Messages pour les paramètres
            'parametres.*.id.exists' => 'Le paramètre sélectionné n\'existe pas.',
            'parametres.*.parametre.code.max' => 'Le code du paramètre ne peut pas dépasser 20 caractères.',
            'parametres.*.parametre.libelle.max' => 'Le libellé du paramètre ne peut pas dépasser 200 caractères.',
            'parametres.*.parametre.type_resultat_id.exists' => 'Le type de résultat sélectionné n\'existe pas.',
            'parametres.*.parametre.methode_analyse_id.exists' => 'La méthode d\'analyse sélectionnée n\'existe pas.',

            // Messages pour la configuration
            'parametres.*.configuration.format_saisie.in' => 'Le format de saisie doit être "textarea" ou "input_text" pour un examen TEXTE_LIBRE.',
            'parametres.*.configuration.taille_affichage.min' => 'La taille d\'affichage doit être au minimum de 50.',
            'parametres.*.configuration.taille_affichage.max' => 'La taille d\'affichage doit être au maximum de 500.',
            'parametres.*.configuration.hauteur_affichage.min' => 'La hauteur d\'affichage doit être au minimum de 50.',
            'parametres.*.configuration.hauteur_affichage.max' => 'La hauteur d\'affichage doit être au maximum de 300.',
            'parametres.*.configuration.longueur_max_caracteres.min' => 'La longueur maximale doit être au minimum de 10 caractères.',
            'parametres.*.configuration.longueur_max_caracteres.max' => 'La longueur maximale doit être au maximum de 10000 caractères.',

            // Messages pour les modèles de commentaires
            'parametres.*.modeles_commentaires.*.id.exists' => 'Le modèle de commentaire sélectionné n\'existe pas.',
            'parametres.*.modeles_commentaires.*.libelle.max' => 'Le libellé du modèle de commentaire ne peut pas dépasser 100 caractères.',
            'parametres.*.modeles_commentaires.*.texte_modele.max' => 'Le texte du modèle ne peut pas dépasser 2000 caractères.',
            'parametres.*.modeles_commentaires.*.type_commentaire.in' => 'Le type de commentaire doit être : Technique, Clinique, Recommandation ou Conclusion.',
            'parametres.*.modeles_commentaires.*.niveau_alerte.in' => 'Le niveau d\'alerte doit être : Normal, Attention, Alerte ou Critique.',
            'parametres.*.modeles_commentaires.*.conditions_affichage.json' => 'Les conditions d\'affichage doivent être au format JSON valide.',

            // Messages pour les conditions préanalytiques
            'conditions_preanalytiques.*.id.exists' => 'La condition préanalytique sélectionnée n\'existe pas.',
            'conditions_preanalytiques.*.type_condition.in' => 'Le type de condition doit être : JEJUNE, HEURE_PRELEVEMENT, MEDICAMENT, ACTIVITE_PHYSIQUE, HYDRATATION ou AUTRE.',
            'conditions_preanalytiques.*.libelle.max' => 'Le libellé de la condition ne peut pas dépasser 200 caractères.',
            'conditions_preanalytiques.*.description.max' => 'La description de la condition ne peut pas dépasser 1000 caractères.',

            // Messages pour les protocoles d'examens
            'protocoles_examens.*.id.exists' => 'Le protocole d\'examen sélectionné n\'existe pas.',
            'protocoles_examens.*.titre.max' => 'Le titre du protocole ne peut pas dépasser 200 caractères.',
            'protocoles_examens.*.description.max' => 'La description du protocole ne peut pas dépasser 2000 caractères.',
            'protocoles_examens.*.etapes_protocole.json' => 'Les étapes du protocole doivent être au format JSON valide.',
            'protocoles_examens.*.duree_estimee_minutes.min' => 'La durée estimée doit être au minimum de 1 minute.',
            'protocoles_examens.*.duree_estimee_minutes.max' => 'La durée estimée doit être au maximum de 480 minutes (8 heures).',
            'protocoles_examens.*.niveau_complexite.in' => 'Le niveau de complexité doit être : Simple, Moyen, Complexe ou Expert.',
            'protocoles_examens.*.materiel_requis.json' => 'Le matériel requis doit être au format JSON valide.',

            // Messages pour les suppressions
            'parametres_to_delete.*.exists' => 'Un des paramètres à supprimer n\'existe pas.',
            'modeles_commentaires_to_delete.*.exists' => 'Un des modèles de commentaires à supprimer n\'existe pas.',
            'conditions_preanalytiques_to_delete.*.exists' => 'Une des conditions préanalytiques à supprimer n\'existe pas.',
            'protocoles_examens_to_delete.*.exists' => 'Un des protocoles d\'examens à supprimer n\'existe pas.',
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

            // Validation des suppressions : vérifier que les éléments à supprimer appartiennent bien à cet examen
            $examenId = $this->route('id');

            if ($examenId) {
                // Vérifier les conditions préanalytiques à supprimer
                $conditionsToDelete = $this->input('conditions_preanalytiques_to_delete', []);
                if (!empty($conditionsToDelete)) {
                    $invalidConditions = \DB::table('conditions_preanalytiques')
                        ->whereIn('id', $conditionsToDelete)
                        ->where('examen_id', '!=', $examenId)
                        ->pluck('id')
                        ->toArray();

                    if (!empty($invalidConditions)) {
                        $validator->errors()->add(
                            'conditions_preanalytiques_to_delete',
                            'Certaines conditions préanalytiques à supprimer n\'appartiennent pas à cet examen.'
                        );
                    }
                }

                // Vérifier les protocoles d'examens à supprimer
                $protocolesToDelete = $this->input('protocoles_examens_to_delete', []);
                if (!empty($protocolesToDelete)) {
                    $invalidProtocoles = \DB::table('protocoles_examens')
                        ->whereIn('id', $protocolesToDelete)
                        ->where('examen_id', '!=', $examenId)
                        ->pluck('id')
                        ->toArray();

                    if (!empty($invalidProtocoles)) {
                        $validator->errors()->add(
                            'protocoles_examens_to_delete',
                            'Certains protocoles d\'examens à supprimer n\'appartiennent pas à cet examen.'
                        );
                    }
                }
            }
        });
    }
}