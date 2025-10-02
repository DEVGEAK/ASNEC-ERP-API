# Module Reception et Prélèvement - Documentation

## Vue d'ensemble

Ce système permet de gérer les réceptions de laboratoire avec prescription d'examens et facturation automatique selon le type de patient.

**IMPORTANT :** Les tables restent dans le module `consultations`, mais toute la logique métier (services, contrôleurs, modèles, requests) est maintenant dans le module `laboratoires`.

## Structure des tables

### 1. Table `receptions` (modifiée)
- Ajout du champ `structure_partenaire_id` pour identifier les structures partenaires
- Champs de saisie : `patient_id`, `date_reception`, `structure_partenaire_id`
- Champs dynamiques : `nep`, `numero_ticket`, `department_id`

### 2. Table `prescription_examens` (modifiée) - Module consultations
```sql
- id
- code (unique, généré automatiquement)
- prescripteur_id (référence agents, nullable)
- prescripteur (nom du prescripteur, nullable)
- telephone_prescripteur (téléphone du prescripteur, nullable)
- consultation_id (nullable)
- reception_id (optionnel)
- date_prescription
- renseignements_cliniques (nullable)
- diagnostic_provisoire (nullable)
- traitement_en_cours (nullable)
- niveau_priorite ENUM('NORMAL', 'URGENT', 'TRES_URGENT') DEFAULT 'NORMAL'
- statut_paiement ENUM('NON_PAYE', 'PARTIEL', 'PAYE', 'GRATUIT','PREFERENCE_EXTERIEUR') DEFAULT 'NON_PAYE'
- statut ENUM('ENREGISTREE', 'VALIDEE', 'EN_ATTENTE_PRELEVEMENT', 'PRELEVEMENT_EFFECTUE', 'EN_COURS_ANALYSE', 'TERMINEE', 'ANNULEE') DEFAULT 'ENREGISTREE'
```

### 3. Table `examen_prescrits` (nouvelle) - Module consultations
```sql
- id
- prestation_id
- prescription_examen_id
- statut ENUM('DEMANDE', 'EN_ATTENTE_ANALYSE', 'ANALYSE_TERMINEE', 'VALIDE_BIOLOGISTE', 'ANNULE', 'REPORTE') DEFAULT 'DEMANDE'
```

## Architecture des modules

### Module Consultations
- **Tables uniquement** : `prescription_examens`, `examen_prescrits`
- **Migrations** : Définition de la structure des données

### Module Laboratoires
- **Services** : `ReceptionLaboService` - Logique métier complète
- **Contrôleurs** : `ReceptionLaboController` - Gestion des API
- **Modèles** : `PrescriptionExamen`, `ExamenPrescrit` - Relations Eloquent
- **Requests** : `StoreReceptionLaboRequest`, `UpdateReceptionLaboRequest` - Validation
- **Routes** : Endpoints API pour les réceptions de laboratoire

### 1. Table `receptions` (modifiée)
- Ajout du champ `structure_partenaire_id` pour identifier les structures partenaires
- Champs de saisie : `patient_id`, `date_reception`, `structure_partenaire_id`
- Champs dynamiques : `nep`, `numero_ticket`, `department_id`

### 2. Table `prescription_examens` (modifiée)
```sql
- id
- code (unique, généré automatiquement)
- prescripteur_id (référence agents, nullable)
- consultation_id (nullable)
- reception_id (optionnel)
- date_prescription
- renseignements_cliniques (nullable)
- diagnostic_provisoire (nullable)
- traitement_en_cours (nullable)
- niveau_priorite ENUM('NORMAL', 'URGENT', 'TRES_URGENT') DEFAULT 'NORMAL'
- statut_paiement ENUM('NON_PAYE', 'PARTIEL', 'PAYE', 'GRATUIT','PREFERENCE_EXTERIEUR') DEFAULT 'NON_PAYE'
- statut ENUM('ENREGISTREE', 'VALIDEE', 'EN_ATTENTE_PRELEVEMENT', 'PRELEVEMENT_EFFECTUE', 'EN_COURS_ANALYSE', 'TERMINEE', 'ANNULEE') DEFAULT 'ENREGISTREE'
```

### 3. Table `examen_prescrits` (nouvelle)
```sql
- id
- prestation_id
- prescription_examen_id
- statut ENUM('DEMANDE', 'EN_ATTENTE_ANALYSE', 'ANALYSE_TERMINEE', 'VALIDE_BIOLOGISTE', 'ANNULE', 'REPORTE') DEFAULT 'DEMANDE'
```

## Workflow

### 1. Création de réception
```php
$receptionData = [
    'patient_id' => 1,
    'date_reception' => now(),
    'structure_partenaire_id' => null
];
```

### 2. Création de prescription
```php
$prescriptionData = [
    'prescripteur_id' => 1, // ID de l'agent prescripteur (optionnel)
    'prescripteur' => 'Dr. Martin', // Nom du prescripteur (optionnel)
    'telephone_prescripteur' => '+237 123 456 789', // Téléphone du prescripteur (optionnel)
    'consultation_id' => null,
    'date_prescription' => now(),
    'renseignements_cliniques' => 'Symptômes...',
    'diagnostic_provisoire' => 'Suspicion...',
    'niveau_priorite' => 'NORMAL',
    'statut_paiement' => 'NON_PAYE',
    'statut' => 'ENREGISTREE'
];
```

### 3. Création des examens prescrits
```php
$examensPrescrits = [
    [
        'prestation_id' => 1,
        'quantity' => 1,
        'statut' => 'DEMANDE'
    ]
];
```

### 4. Facturation automatique

Le système crée automatiquement les factures selon le type de patient :

#### Patient assuré avec taux global
- Application du taux global d'assurance
- Calcul automatique des parts assureur/client

#### Patient assuré avec taux partiel
- Application des taux spécifiques par prestation
- Calcul du taux moyen des prestations

#### Patient abonné
- Application des taux par prestation
- Même logique que le taux partiel

#### Patient standard
- Facturation complète au patient
- Aucune prise en charge d'assurance

## Services

### ReceptionLaboService (Module Laboratoires)

#### Méthodes principales :
- `createReceptionWithPrescription()` : Création complète du workflow
- `updatePrescriptionStatus()` : Mise à jour du statut de prescription
- `updateExamenPrescritStatus()` : Mise à jour du statut d'examen

#### Méthodes privées :
- `createFacturesForPatient()` : Logique de création des factures
- `createFactureTauxGlobal()` : Facture avec taux global
- `createFactureTauxPartiel()` : Facture avec taux partiel
- `createFactureStandard()` : Facture standard

## API Endpoints

### GET `/api/v1/laboratoires/receptions-labo/`
Récupérer toutes les réceptions avec leurs prescriptions

**Paramètres de requête (optionnels) :**
- `per_page` : Nombre d'éléments par page (défaut: 15)
- `search` : Recherche dans numéro ticket, NEP, nom patient, prescripteur
- `statut` : Filtre par statut de prescription
- `date_from` : Date de début (format: YYYY-MM-DD)
- `date_to` : Date de fin (format: YYYY-MM-DD)

**Exemple :**
```
GET /api/v1/laboratoires/receptions-labo/?search=Dr%20Martin&statut=ENREGISTREE&per_page=20
```

### GET `/api/v1/laboratoires/receptions-labo/search`
Rechercher des réceptions avec critères avancés

**Paramètres de requête (optionnels) :**
- `nom` : Nom du patient
- `prenom` : Prénom du patient
- `nip` : NIP du patient
- `nep` : NEP de la réception
- `numero_ticket` : Numéro de ticket
- `telephone` : Téléphone du patient
- `prescripteur` : Nom du prescripteur
- `telephone_prescripteur` : Téléphone du prescripteur
- `code_prescription` : Code de prescription
- `statut_prescription` : Statut de prescription
- `numero_piece_identite` : Numéro de pièce d'identité
- `date_naissance` : Date de naissance (YYYY-MM-DD)
- `sexe` : Sexe du patient
- `date_debut` : Date de début de création
- `date_fin` : Date de fin de création
- `date_reception_debut` : Date de début de réception
- `date_reception_fin` : Date de fin de réception

**Exemple :**
```
GET /api/v1/laboratoires/receptions-labo/search?nom=Martin&statut_prescription=ENREGISTREE
```

### GET `/api/v1/laboratoires/receptions-labo/recent`
Récupérer les réceptions des 30 derniers jours

**Exemple :**
```
GET /api/v1/laboratoires/receptions-labo/recent
```

### GET `/api/v1/laboratoires/receptions-labo/{id}`
Récupérer une réception spécifique avec ses prescriptions

**Exemple :**
```
GET /api/v1/laboratoires/receptions-labo/123
```

### POST `/api/v1/laboratoires/receptions-labo/`
Créer une réception avec prescription d'examens

**Body :**
```json
{
    "reception": {
        "patient_id": 1,
        "date_reception": "2024-01-01 10:00:00",
        "structure_partenaire_id": null
    },
    "prescription": {
        "prescripteur_id": 1,
        "prescripteur": "Dr. Martin",
        "telephone_prescripteur": "+237 123 456 789",
        "date_prescription": "2024-01-01 10:00:00",
        "renseignements_cliniques": "Symptômes...",
        "diagnostic_provisoire": "Suspicion...",
        "niveau_priorite": "NORMAL",
        "statut_paiement": "NON_PAYE",
        "statut": "ENREGISTREE"
    },
    "examens_prescrits": [
        {
            "prestation_id": 1,
            "quantity": 1,
            "statut": "DEMANDE"
        }
    ]
}
```

### PUT `/api/v1/laboratoires/receptions-labo/prescription/{prescriptionId}/status`
Mettre à jour le statut d'une prescription

**Body :**
```json
{
    "statut": "VALIDEE"
}
```

### PUT `/api/v1/laboratoires/receptions-labo/examen-prescrit/{examenPrescritId}/status`
Mettre à jour le statut d'un examen prescrit

**Body :**
```json
{
    "statut": "ANALYSE_TERMINEE"
}
```

## Codes générés automatiquement

### NEP (Numéro d'Entrée Patient)
Format : `HGL-YYYY-MM-DD-XXXX`
- HGL : Préfixe fixe
- YYYY-MM-DD : Date de création
- XXXX : Numéro séquentiel sur 4 chiffres (réinitialisé chaque jour)

### Numéro de ticket
Format : `RCP-AAAAMMJJ-XXXXX`
- RCP : Réception
- AAAAMMJJ : Date
- XXXXX : Numéro séquentiel sur 5 chiffres

### Code de prescription
Format : `PRS-AAAAMMJJ-XXXXX`
- PRS : Prescription
- AAAAMMJJ : Date
- XXXXX : Numéro séquentiel sur 5 chiffres

## Relations Eloquent

### Reception
- `prescriptions_examens()` : HasMany vers PrescriptionExamen
- `structure_partenaire()` : BelongsTo vers Department

### PrescriptionExamen (Module Laboratoires)
- `reception()` : BelongsTo vers Reception
- `prescripteur()` : BelongsTo vers Agent
- `consultation()` : BelongsTo vers Consultation (Module Consultations)
- `examens_prescrits()` : HasMany vers ExamenPrescrit

### ExamenPrescrit (Module Laboratoires)
- `prescription_examen()` : BelongsTo vers PrescriptionExamen
- `prestation()` : BelongsTo vers Prestation

## Gestion des erreurs

Le système utilise des transactions de base de données pour assurer la cohérence des données. En cas d'erreur, toutes les opérations sont annulées (rollback).

## Sécurité

- Validation des données d'entrée avec des classes Request dédiées
- Vérification de l'existence des relations (patients, prestations, etc.)
- Gestion des permissions via middleware d'authentification
