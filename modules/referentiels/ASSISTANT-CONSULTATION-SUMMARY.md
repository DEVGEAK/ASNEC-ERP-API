# Résumé du CRUD AssistantConsultation

## Vue d'ensemble

Ce document résume la création complète du CRUD pour le module **AssistantConsultation** dans le module `referentiels`, en suivant la structure et les bonnes pratiques du CRUD **Department**.

## Fichiers créés

### 1. Interface
**Fichier**: `modules/referentiels/src/App/Interfaces/AssistantConsultationInterface.php`

Définit le contrat pour le service avec les méthodes:
- `getAllAssistantConsultations(int $id = null)`
- `createAssistantConsultation(array $data)`
- `updateAssistantConsultation(array $data, int $id)`
- `deleteAssistantConsultation(int $id)`
- `toggleActif(int $id)`

### 2. Service
**Fichier**: `modules/referentiels/src/App/Services/AssistantConsultationService.php`

Implémente toute la logique métier:
- Gestion complète des transactions
- Eager loading automatique de toutes les relations
- Méthodes supplémentaires:
  - `getActiveAssistantConsultations()` - Assistants actifs uniquement
  - `searchAssistantConsultations(string $search)` - Recherche

**Relations chargées automatiquement**:
- propositionHypotheses.pathologie
- propositionHypotheses.symptomes
- protocoles.sourceProtocole
- protocoles.versionProtocole
- protocoles.pathologie
- protocoles.prescriptions.prestation
- protocoles.examens.prestation
- protocoles.soins.prestation
- protocoles.medicamentsAlternatifs
- created_by
- updated_by

### 3. Contrôleur
**Fichier**: `modules/referentiels/src/App/Http/Controllers/AssistantConsultationController.php`

Méthodes API:
- `index()` - GET / - Liste tous les assistants
- `show(int $id)` - GET /{id} - Détails d'un assistant
- `store(StoreAssistantConsultationRequest)` - POST / - Créer
- `update(UpdateAssistantConsultationRequest, int $id)` - PUT /{id} - Mettre à jour
- `destroy(int $id)` - DELETE /{id} - Supprimer (soft delete)
- `toggleActif(int $id)` - POST /{id}/toggle-actif - Activer/désactiver
- `getActive()` - GET /active - Assistants actifs
- `search(Request)` - GET /search?q= - Recherche

### 4. Request Classes

**Fichier**: `modules/referentiels/src/App/Http/Request/StoreAssistantConsultationRequest.php`
- Validation complète pour la création
- Messages d'erreur en français
- Validation des relations (symptômes, médicaments, examens, soins)

**Fichier**: `modules/referentiels/src/App/Http/Request/UpdateAssistantConsultationRequest.php`
- Validation pour la mise à jour
- Règles plus souples (champs optionnels)

### 5. Modèle mis à jour
**Fichier**: `modules/referentiels/src/App/Models/AssistantConsultation.php`

**Modifications apportées**:
- Relations ajoutées:
  - `propositionHypotheses()` - HasMany (changé de HasOne)
  - `protocoles()` - HasMany (changé de HasOne)
  - `created_by()` - BelongsTo User
  - `updated_by()` - BelongsTo User

- Scopes ajoutés:
  - `actif()` - Filtre actifs
  - `inactif()` - Filtre inactifs
  - `search($search)` - Recherche

### 6. Routes
**Fichier**: `modules/referentiels/src/routes/api.php`

Routes ajoutées sous `/api/v1/referentiels/assistants-consultation`:
```php
GET    /                          - Liste tous
GET    /active                    - Liste actifs
GET    /search?q=                 - Recherche
GET    /{id}                      - Détails
POST   /                          - Créer
PUT    /{id}                      - Mettre à jour
POST   /{id}/toggle-actif         - Toggle actif/inactif
DELETE /{id}                      - Supprimer
```

### 7. Service Provider
**Fichier**: `modules/referentiels/src/ReferentielServiceProvider.php`

**Binding ajouté**:
```php
$this->app->bind(AssistantConsultationInterface::class, AssistantConsultationService::class);
```

### 8. Migration mise à jour
**Fichier**: `modules/referentiels/src/database/migrations/2025_10_05_180000_create_assistant_consultations_table.php`

**Champs ajoutés**:
- `created_by` - Foreign key vers users
- `updated_by` - Foreign key vers users

### 9. Documentation

**Fichier**: `modules/referentiels/ASSISTANT-CONSULTATION-CRUD.md`
- Documentation complète de l'API
- Exemples de payloads
- Description des enums
- Gestion des erreurs
- Guide d'utilisation

**Fichier**: `modules/referentiels/examples/AssistantConsultationExample.php`
- 11 exemples pratiques d'utilisation
- Cas d'usage courants
- Bonnes pratiques
- Gestion des erreurs

## Structure de données

### Relations entre tables

```
assistant_consultations
    ├── proposition_hypotheses (HasMany)
    │   ├── pathologie (BelongsTo)
    │   └── symptomes (BelongsToMany via proposition_hypothese_symptome)
    └── protocoles (HasMany)
        ├── sourceProtocole (BelongsTo)
        ├── versionProtocole (BelongsTo)
        ├── pathologie (BelongsTo)
        ├── prescriptions (HasMany -> prescriptions_protocole)
        ├── examens (HasMany -> examen_protocole)
        ├── soins (HasMany -> soin_protocole)
        └── medicamentsAlternatifs (BelongsToMany via alternatif_medicament_protocoles)
```

### Enums utilisés

**type_presomption** (PropositionHypothese):
- FAIBLE
- MOYENNE (défaut)
- FORTE
- CONFIRMEE

**voie_administration** (PrescriptionProtocole):
- ORALE (défaut)
- IV
- IM
- SC
- TOPICALE

**niveau_priorite** (ExamenProtocole, SoinProtocole):
- NORMAL (défaut)
- URGENT
- TRES_URGENT

## Fonctionnalités

### ✅ Créer un assistant complet
- Assistant de consultation de base
- Proposition d'hypothèse avec pathologie
- Symptômes avec poids et importance
- Protocole de traitement
- Prescriptions médicamenteuses
- Examens à prescrire
- Soins à effectuer
- Médicaments alternatifs

### ✅ Lire les assistants
- Liste complète avec relations
- Filtrage par statut (actif/inactif)
- Recherche par nom ou description
- Détails d'un assistant avec toutes ses relations

### ✅ Mettre à jour
- Mise à jour partielle ou complète
- Synchronisation des relations
- Gestion automatique des timestamps

### ✅ Supprimer
- Soft delete (données conservées)
- Cascade sur les relations

### ✅ Fonctionnalités supplémentaires
- Toggle actif/inactif
- Traçabilité (created_by, updated_by)
- Transactions automatiques
- Validation complète des données
- Messages d'erreur en français

## Comparaison avec Department

Le CRUD AssistantConsultation suit exactement la même structure que Department:

| Aspect | Department | AssistantConsultation |
|--------|-----------|----------------------|
| Interface | ✅ | ✅ |
| Service | ✅ | ✅ |
| Contrôleur | ✅ | ✅ |
| Request Classes | ✅ | ✅ |
| Routes organisées | ✅ | ✅ |
| Scopes | ✅ | ✅ |
| Relations | ✅ | ✅ |
| Soft Delete | ✅ | ✅ |
| Traçabilité | ✅ | ✅ |
| Validation | ✅ | ✅ |
| Documentation | ✅ | ✅ |
| Exemples | ✅ | ✅ |

## Tests recommandés

1. **Test de création**
   - Assistant simple (minimal)
   - Assistant complet (toutes les relations)
   - Validation des données invalides

2. **Test de lecture**
   - Liste complète
   - Filtrage actifs/inactifs
   - Recherche
   - Relations chargées correctement

3. **Test de mise à jour**
   - Mise à jour partielle
   - Mise à jour complète
   - Synchronisation des relations

4. **Test de suppression**
   - Soft delete
   - Restauration possible

5. **Test des relations**
   - Cascade sur suppression
   - Eager loading
   - Relations inverses

## Prochaines étapes recommandées

1. **Ajouter des seeders** pour les données de test
2. **Créer des tests unitaires** avec PHPUnit
3. **Ajouter des factories** pour la génération de données de test
4. **Documenter l'API** avec Swagger/OpenAPI
5. **Ajouter des observers** pour des actions automatiques
6. **Implémenter un système de logs** pour l'audit
7. **Ajouter des filtres avancés** (par pathologie, par statut, etc.)
8. **Créer des exports** (PDF, Excel) des assistants

## Notes importantes

- ⚠️ Les relations entre assistant et proposition/protocole sont maintenant **HasMany** au lieu de **HasOne** pour plus de flexibilité
- ⚠️ Toutes les opérations utilisent des **transactions** pour garantir l'intégrité des données
- ⚠️ Le **soft delete** permet de conserver l'historique
- ⚠️ Les champs `created_by` et `updated_by` sont remplis automatiquement
- ⚠️ La validation est faite en amont via les Request classes

## Support et questions

Pour toute question sur l'utilisation du CRUD AssistantConsultation, référez-vous à:
1. `ASSISTANT-CONSULTATION-CRUD.md` - Documentation API complète
2. `examples/AssistantConsultationExample.php` - Exemples d'utilisation
3. Code source du service et du contrôleur pour les détails d'implémentation

---

**Date de création**: 10 octobre 2025  
**Module**: referentiels  
**Version**: 1.0  
**Auteur**: ASNEC Development Team

