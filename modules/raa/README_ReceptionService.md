# ReceptionService – Documentation Fonctionnelle & Technique

## Présentation
`ReceptionService` gère toute la logique métier liée aux réceptions de patients dans le module RAA (Réception, Admission, Archivage, Facturation, Recherche, etc.). Il centralise la création, la recherche, l'archivage et la récupération des réceptions, en intégrant la gestion des admissions et des factures selon le type de patient.

---

## Scénarios Fonctionnels

### 1. Création d'une Réception
- **Objectif** : Enregistrer l'arrivée d'un patient, générer un ticket, créer une admission et éventuellement une facture selon le type de patient (assuré, abonné, standard).
- **Entrées** :
  - Données de réception (date, patient, contact, type, etc.)
  - Liste des prestations
  - Données d'admission (service/département)
- **Sorties** :
  - Objet Réception enrichi (patient, factures, admissions)

### 2. Recherche de Réceptions
- **Objectif** : Permettre la recherche multi-critères (nom, prénom, NIP, NEP, ticket, téléphone, pièce d'identité, date de naissance, sexe, période, etc.).
- **Entrées** :
  - Critères de recherche sous forme de tableau associatif
- **Sorties** :
  - Liste de réceptions correspondantes

### 3. Récupération des Réceptions du Jour
- **Objectif** : Lister toutes les réceptions créées aujourd'hui.
- **Entrées** : Aucune
- **Sorties** : Liste de réceptions du jour

### 4. Récupération des Réceptions d'un Service
- **Objectif** : Lister les réceptions associées au service de l'agent connecté.
- **Entrées** : Aucune (utilise l'agent authentifié)
- **Sorties** : Liste de réceptions du service

### 5. Archivage d'une Réception
- **Objectif** : Archiver une réception (marquer comme archivée, renseigner la raison, l'auteur et la date).
- **Entrées** :
  - ID de la réception
  - Raison de l'archivage (optionnelle)
- **Sorties** :
  - Objet Réception archivé
- **Règle** : Impossible d'archiver une réception déjà archivée (erreur explicite)

---

## Méthodes Principales

### `createReception(array $receptionData, array $prestations, array $admissionData): mixed`
- Crée une réception, une admission, et une facture si besoin.
- Retourne la réception enrichie.

### `searchReceptions(array $data): mixed`
- Recherche multi-critères sur les réceptions.
- Retourne une collection de réceptions.

### `showToDaysReceptions(): mixed`
- Retourne les réceptions du jour.

### `getAllReceptionsServices(): mixed`
- Retourne les réceptions du service de l'agent connecté.

### `getAllReceptions(int $id = null): mixed`
- Retourne toutes les réceptions ou une réception par ID.

### `archiveReception(int $receptionId, ?string $raison = null): Reception`
- Archive une réception (remplit les champs d'archivage).
- Lève une exception si déjà archivée.

---

## Exemples d'Utilisation Technique

### 1. Création via API
```http
POST /api/v1/raa/receptions/create
Content-Type: application/json
Authorization: Bearer <token>

{
  "reception": {
    "date_reception": "2024-06-10 09:00:00",
    "patient_id": 1,
    ...
  },
  "prestations": [
    {"id": 2, "quantity": 1}
  ],
  "admission": {
    "department_id": 3
  }
}
```

### 2. Recherche via API
```http
POST /api/v1/raa/receptions/search
Content-Type: application/json
Authorization: Bearer <token>

{
  "nom": "DUPONT",
  "date_debut": "2024-06-01",
  "date_fin": "2024-06-10"
}
```

### 3. Archivage via API
```http
POST /api/v1/raa/receptions/archive/5
Content-Type: application/json
Authorization: Bearer <token>

{
  "raison_archivage": "Doublon ou erreur d'enregistrement"
}
```
- **Réponse** :
  - Succès : réception archivée (avec les champs d'archivage renseignés)
  - Erreur : message explicite si déjà archivée

---

## Notes Techniques
- Toutes les méthodes critiques sont transactionnelles (rollback en cas d'erreur).
- Les relations Eloquent sont utilisées pour charger les dépendances (patient, admissions, factures, etc.).
- L'archivage ne supprime pas la réception, il la marque comme archivée (soft delete possible en plus).
- L'identifiant de l'agent archivant est automatiquement renseigné.

---

## Pour aller plus loin
- Voir le contrôleur `ReceptionController` pour l'exposition API.
- Voir les règles de validation dans `StoreReceptionRequest`.
- Voir le modèle `Reception` pour la structure complète.

---

## Points d'amélioration technique

1. **Validation renforcée** : Ajouter des tests unitaires et d'intégration pour garantir la cohérence entre réception, admission et patient (ex : empêcher la création d'une admission sans patient valide, vérifier la cohérence des statuts et des relations parent/enfant).
2. **Transactions et logs** : S'assurer que toutes les opérations critiques (création de réception, admission, facture) sont transactionnelles et bien loguées en cas d'échec pour faciliter le debug.
3. **Optimisation des requêtes** : Utiliser le lazy loading ou le chunking pour les recherches volumineuses, et ajouter des index sur les colonnes fréquemment recherchées (date_reception, patient_id, status, etc.).
4. **Sécurité** : Renforcer la gestion des droits d'accès sur les actions sensibles (création, archivage, accès aux admissions d'un service) et documenter les policies ou middleware utilisés.
5. **Gestion des erreurs** : Uniformiser les messages d'erreur retournés par l'API (format, structure, codes HTTP) et ajouter des cas de test pour les erreurs courantes (ex : tentative d'archivage déjà archivé, patient inexistant, etc.).
6. **Documentation** : Ajouter un schéma des relations entre les modèles (Reception, Admission, Patient, Facture) et documenter les hooks Eloquent éventuels (events, observers).
7. **Performance** : Prévoir la pagination sur les endpoints de recherche et de listing, et ajouter des tests de charge sur la création et la recherche de réceptions/admissions.
8. **Audit** : Ajouter un historique des modifications (qui a modifié quoi et quand) sur les entités critiques, et envisager l'utilisation d'un package d'audit (ex : spatie/laravel-activitylog).
9. **Tests automatisés** : Mettre en place des tests automatisés couvrant tous les scénarios métier (création, recherche, archivage, admission) et les cas limites.
10. **Refactoring** : Factoriser le code répétitif (ex : création de facture selon le type de patient) et commenter la logique métier complexe pour améliorer la lisibilité et la maintenabilité. 