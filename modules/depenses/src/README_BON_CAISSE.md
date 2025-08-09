# Services Bon de Caisse

Ce document décrit l'implémentation des services pour la gestion des bons de caisse dans le module dépenses.

## Architecture

### Interface
- `BonCaisseInterface` : Définit les contrats pour les services de bon de caisse

### Service
- `BonCaisseService` : Implémente la logique métier pour la gestion des bons de caisse

### Modèle
- `BonCaisse` : Modèle Eloquent avec relations et champs fillable

### Contrôleur
- `BonCaisseController` : Gère les requêtes HTTP et les réponses JSON

### Validation
- `BonCaisseRequest` : Valide les données d'entrée pour les bons de caisse

## Fonctionnalités

### 1. Création d'un bon de caisse
- Récupère le mandat par ID
- Crée le bon de caisse avec référence unique
- Met à jour l'état de traitement du mandat à `etablissement_bon_caisse`
- Crée une entrée dans l'historique du document d'engagement

### 2. Validation d'un bon de caisse
- Vérifie que le mandat est en état `etablissement_bon_caisse`
- Met à jour l'état de traitement du mandat à `bon_caisse_valide`
- Crée une entrée dans l'historique

### 3. Rejet d'un bon de caisse
- Met à jour l'état de traitement du mandat à `bon_caisse_rejete`
- Crée une entrée dans l'historique

### 4. Traitement du bon de caisse
- Approuve ou rejette le bon de caisse
- Met à jour les états de paiement et de traitement du mandat
- Crée une entrée dans l'historique avec observations

## Routes API

### GET `/api/v1/depenses/bons-caisse`
Récupère tous les bons de caisse

### GET `/api/v1/depenses/bons-caisse/department`
Récupère les bons de caisse par département

### GET `/api/v1/depenses/bons-caisse/{id}`
Récupère un bon de caisse spécifique

### POST `/api/v1/depenses/bons-caisse`
Crée un nouveau bon de caisse

### PUT `/api/v1/depenses/bons-caisse/{id}`
Met à jour un bon de caisse

### DELETE `/api/v1/depenses/bons-caisse/{id}`
Supprime un bon de caisse

### POST `/api/v1/depenses/bons-caisse/{id}/valider`
Valide un bon de caisse

### POST `/api/v1/depenses/bons-caisse/{id}/rejeter`
Rejette un bon de caisse

### POST `/api/v1/depenses/bons-caisse/{id}/traitement`
Traite un bon de caisse (approuver/rejeter avec observations)

## États de traitement du mandat

1. `valide` : Mandat validé
2. `etablissement_bon_caisse` : En cours d'établissement du bon de caisse
3. `bon_caisse_valide` : Bon de caisse validé
4. `bon_caisse_rejete` : Bon de caisse rejeté
5. `paiement_en_cours` : Paiement en cours

## Exemple d'utilisation

### Créer un bon de caisse
```json
POST /api/v1/depenses/bons-caisse
{
    "mandat_id": 1,
    "date_emission": "2025-01-15",
    "montant": 50000.00,
    "ref": "BC-2025-001"
}
```

### Valider un bon de caisse
```json
POST /api/v1/depenses/bons-caisse/1/valider
```

### Traiter un bon de caisse
```json
POST /api/v1/depenses/bons-caisse/1/traitement
{
    "action": "approuver",
    "observations": "Bon de caisse approuvé pour paiement"
}
```

## Migration

La migration `2025_06_07_110704_create_bon_caisses_table.php` crée la table avec :
- `id` : Clé primaire
- `mandat_id` : Référence vers le mandat
- `ref` : Référence unique du bon de caisse
- `date_emission` : Date d'émission
- `montant` : Montant du bon de caisse
- `created_by` : Utilisateur créateur
- `updated_by` : Utilisateur modificateur
- `timestamps` : Dates de création et modification 