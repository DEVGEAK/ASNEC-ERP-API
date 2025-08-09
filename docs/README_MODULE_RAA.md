# Module RAA (Réception, Accueil, Admission)

## 📋 Table des matières

1. [Vue d'ensemble](#vue-densemble)
2. [Architecture du module](#architecture-du-module)
3. [Fonctionnalités principales](#fonctionnalités-principales)
4. [Modèles de données](#modèles-de-données)
5. [Services et logique métier](#services-et-logique-métier)
6. [API et contrôleurs](#api-et-contrôleurs)
7. [Gestion des types de patients](#gestion-des-types-de-patients)
8. [Système de facturation](#système-de-facturation)
9. [Gestion des urgences](#gestion-des-urgences)
10. [Évolutions futures](#évolutions-futures)
11. [Guide d'utilisation](#guide-dutilisation)

---

## 🎯 Vue d'ensemble

Le module **RAA** (Réception, Accueil, Admission) est le cœur du système de gestion hospitalière ASNEC Health. Il gère l'ensemble du processus d'accueil des patients, depuis leur arrivée jusqu'à leur admission dans un service.

### Objectifs du module

- **Réception** : Enregistrer l'arrivée des patients avec génération automatique de tickets
- **Accueil** : Gérer les informations de contact et les références
- **Admission** : Orienter les patients vers les services appropriés
- **Gestion des types de patients** : Standard, Assuré, Abonné
- **Facturation automatique** : Génération de factures selon le type de patient
- **Gestion des urgences** : Traitement prioritaire des cas urgents

---

## 🏗️ Architecture du module

### Structure des dossiers

```
modules/raa/
├── src/
│   ├── App/
│   │   ├── Controllers/          # Contrôleurs API
│   │   ├── Http/
│   │   │   ├── Controllers/      # Contrôleurs HTTP
│   │   │   └── Request/          # Classes de validation
│   │   ├── Interfaces/           # Interfaces des services
│   │   ├── Models/               # Modèles Eloquent
│   │   │   └── InfosSanitairePatient/
│   │   └── Services/             # Logique métier
│   ├── Nip/                      # Service de génération NIP
│   ├── database/
│   │   └── migrations/           # Migrations de base de données
│   └── routes/
│       └── api.php               # Routes API
├── vendor/                        # Dépendances
├── composer.json                  # Configuration du module
└── README_ReceptionService.md    # Documentation technique
```

### Pattern architectural

Le module suit le pattern **Service Layer** avec une séparation claire des responsabilités :

- **Controllers** : Gestion des requêtes HTTP et réponses API
- **Services** : Logique métier complexe
- **Interfaces** : Contrats pour les services
- **Models** : Accès aux données et relations Eloquent
- **Requests** : Validation des données d'entrée

---

## ⚙️ Fonctionnalités principales

### 1. Gestion des réceptions

#### Création d'une réception
- Génération automatique du numéro de ticket
- Génération du NEP (Numéro d'Enregistrement Patient) si nécessaire
- Gestion des relations parent/enfant pour les réceptions liées
- Support des urgences avec informations spécifiques

#### Types de réception
- **Ordinaire** : Réception standard avec génération de NEP
- **Urgence** : Réception prioritaire avec informations d'urgence
- **Référence** : Patient orienté par une autre structure
- **Auto-référence** : Patient se présentant spontanément

### 2. Gestion des patients

#### Types de patients
- **Standard** : Patient sans assurance
- **Assuré** : Patient avec assurance (taux global ou par prestation)
- **Abonné** : Patient avec abonnement
- **Indigène** : Patient bénéficiant de conditions spéciales

#### Informations sanitaires
- Antécédents médicaux
- Habitudes de vie
- Problèmes sensoriels et de mobilité
- Vaccinations

### 3. Système de facturation

#### Calcul automatique selon le type de patient
- **Standard** : Montant complet à payer
- **Assuré (taux global)** : Application d'un taux uniforme
- **Assuré (taux partiel)** : Taux spécifiques par prestation
- **Abonné** : Tarification spéciale

#### Gestion des réductions
- Réductions par prestation
- Approbation/rejet des réductions
- Historique des modifications

### 4. Gestion des admissions

#### Processus d'admission
- Association patient/service
- Gestion des dates d'entrée/sortie
- Suivi du statut d'admission

---

## 📊 Modèles de données

### Entités principales

#### 1. Reception
```php
// Champs principaux
- id, patient_id, parent_id, agent_id
- date_reception, numero_ticket, nep
- status (AC/NC), type_arrive, type_reception
- urgence, urgence_motif, urgence_provenance, urgence_etat_patient
- is_archived, traite, archived_by, date_archivage
```

#### 2. Patient
```php
// Champs principaux
- id, personne_id, nip
- telephone, email, adresse
- urgence, urgence_circonstance, urgence_date_arrivee
- religion, niveau_etudes, profession_id
```

#### 3. Admission
```php
// Champs principaux
- id, reception_id, patient_id, department_id
- type_admission, date_entree, date_sortie
- created_by, updated_by
```

#### 4. Facture
```php
// Champs principaux
- id, patient_id, reception_id
- montant_total, part_assureur, part_client, montant_a_payer
- status, taux_assurance, taux_applicable
```

### Relations entre entités

```mermaid
graph TD
    A[Reception] --> B[Patient]
    A --> C[Admission]
    A --> D[Facture]
    B --> E[Personne]
    B --> F[TypePatient]
    F --> G[Assurance]
    G --> H[AssurancePrestation]
    D --> I[FacturePrestation]
    C --> J[Department]
```

---

## 🔧 Services et logique métier

### ReceptionService

Service principal gérant toute la logique des réceptions :

#### Méthodes principales
- `createReception()` : Création complète d'une réception
- `updateReception()` : Mise à jour d'une réception
- `searchReceptions()` : Recherche multi-critères
- `showToDaysReceptions()` : Réceptions du jour
- `getAllReceptionsServices()` : Réceptions par service
- `archiveReception()` : Archivage d'une réception

#### Logique de création
```php
// Processus de création
1. Validation des données
2. Création de la réception
3. Génération du ticket/NEP
4. Gestion des urgences
5. Création de l'admission
6. Création de la facture (si prestations)
7. Calcul des montants selon le type de patient
```

### PatientService

Service de gestion des patients :

#### Méthodes principales
- `createPatient()` : Création d'un patient standard
- `createPatientUrgence()` : Création d'un patient urgent
- `updatePatient()` : Mise à jour des informations
- `searchPatients()` : Recherche de patients
- `checkDuplicatePatient()` : Vérification des doublons

#### Gestion des types de patients
```php
// Logique de création selon le type
if ($isAssure) {
    // Créer TypePatient + Assurance + AssurancePrestation
} else {
    // Créer TypePatient standard
}
```

---

## 🌐 API et contrôleurs

### Routes principales

#### Réceptions
```php
GET    /api/v1/raa/receptions/           # Liste des réceptions
GET    /api/v1/raa/receptions/services   # Réceptions du service
GET    /api/v1/raa/receptions/to-days    # Réceptions du jour
POST   /api/v1/raa/receptions/create     # Créer une réception
PUT    /api/v1/raa/receptions/update/{id} # Modifier une réception
POST   /api/v1/raa/receptions/archive/{id} # Archiver une réception
POST   /api/v1/raa/receptions/search     # Rechercher des réceptions
```

#### Patients
```php
GET    /api/v1/raa/patients/             # Liste des patients
POST   /api/v1/raa/patients/create       # Créer un patient
POST   /api/v1/raa/patients/create-urgence # Créer patient urgent
PUT    /api/v1/raa/patients/update/{id}  # Modifier un patient
POST   /api/v1/raa/patients/search       # Rechercher des patients
```

#### Factures
```php
GET    /api/v1/raa/factures/en-attente   # Factures en attente
GET    /api/v1/raa/factures/paye         # Factures payées
GET    /api/v1/raa/factures/partiellement-paye # Factures partiellement payées
```

### Exemples d'utilisation

#### Création d'une réception
```json
POST /api/v1/raa/receptions/create
{
  "reception": {
    "date_reception": "2024-06-10 09:00:00",
    "patient_id": 1,
    "numero_personne_contact": "0123456789",
    "nom_personne_contact": "Jean Dupont",
    "relation": "Conjoint(e)",
    "type_arrive": "Auto-référe"
  },
  "prestations": [
    {"id": 1, "quantity": 2},
    {"id": 3, "quantity": 1}
  ],
  "admission": {
    "department_id": 5
  }
}
```

#### Recherche de patients
```json
POST /api/v1/raa/patients/search
{
  "nom": "DUPONT",
  "prenom": "Jean",
  "telephone": "0123456789",
  "date_debut": "2024-01-01",
  "date_fin": "2024-12-31"
}
```

---

## 💳 Gestion des types de patients

### Types disponibles

#### 1. Standard
- **Caractéristiques** : Patient sans assurance
- **Facturation** : Montant complet à payer
- **Traitement** : Pas de calcul d'assurance

#### 2. Assuré (taux global)
- **Caractéristiques** : Patient avec assurance à taux uniforme
- **Facturation** : Application du taux global sur toutes les prestations
- **Calcul** : `part_assureur = montant_total * taux / 100`

#### 3. Assuré (taux partiel)
- **Caractéristiques** : Patient avec taux spécifiques par prestation
- **Facturation** : Calcul individuel par prestation
- **Calcul** : `part_assureur_prestation = montant_prestation * taux_prestation / 100`

#### 4. Abonné
- **Caractéristiques** : Patient avec abonnement
- **Facturation** : Tarification spéciale selon l'abonnement
- **Traitement** : Logique spécifique selon le type d'abonnement

### Logique de calcul des factures

```php
// Exemple pour un patient assuré avec taux global
$montantTotal = 1000;
$tauxAssurance = 80; // 80%

$partAssureur = $montantTotal * $tauxAssurance / 100; // 800
$partClient = $montantTotal - $partAssureur; // 200
$montantAPayer = $partClient; // 200
```

---

## 🏥 Système de facturation

### Processus de facturation

#### 1. Déclenchement
- Création d'une réception avec prestations
- Vérification du type de patient
- Application de la logique correspondante

#### 2. Calcul selon le type

**Patient Standard :**
```php
$facture->montant_total = $montantTotal;
$facture->montant_a_payer = $montantTotal;
$facture->part_client = $montantTotal;
```

**Patient Assuré (taux global) :**
```php
$facture->montant_total = $montantTotal;
$facture->part_assureur = round($montantTotal * $assurance->taux / 100, 2);
$facture->part_client = round($montantTotal - $facture->part_assureur, 2);
$facture->montant_a_payer = $facture->part_client;
```

**Patient Assuré (taux partiel) :**
```php
// Calcul par prestation
foreach ($prestations as $prestation) {
    $taux = $assurancePrestation->taux;
    $partAssureurPrestation = $montantPrestation * $taux / 100;
    $partAssureurTotal += $partAssureurPrestation;
}
```

### Gestion des réductions

#### Types de réductions
- **Réduction par prestation** : Application sur des prestations spécifiques
- **Réduction globale** : Application sur l'ensemble de la facture
- **Réduction conditionnelle** : Selon des critères spécifiques

#### Processus d'approbation
```php
// Workflow d'approbation
1. Demande de réduction
2. Validation par un responsable
3. Application de la réduction
4. Mise à jour de la facture
```

---

## 🚨 Gestion des urgences

### Caractéristiques des urgences

#### Informations d'urgence
- **Date d'arrivée** : Moment de l'arrivée en urgence
- **Circonstance** : Description de l'urgence
- **Provenance** : Domicile, Hôpital, Accident de la route, Autre
- **État du patient** : Conscient, Inconscient, Agité, Mort

#### Création de patient urgent
```php
// Génération automatique du nom
$nom = 'PATIENT URGENT ' . $nextNumber;
$prenom = 'PRENOM URGENT ' . $nextNumber;

// Champs obligatoires
$patientData = [
    'urgence' => true,
    'urgence_date_arrivee' => $data['urgence_date_arrivee'],
    'urgence_circonstance' => $data['urgence_circonstance']
];
```

### Traitement prioritaire
- Génération automatique du NIP
- Création immédiate du type patient standard
- Traitement prioritaire dans les listes
- Informations sanitaires de base

---

## 🔮 Évolutions futures

### Améliorations prévues

#### 1. Fonctionnalités avancées
- **Gestion des rendez-vous** : Intégration complète avec le système de RDV
- **Notifications** : SMS/Email automatiques aux patients
- **Tableau de bord** : Statistiques en temps réel
- **Rapports** : Génération de rapports détaillés

#### 2. Optimisations techniques
- **Performance** : Indexation des requêtes fréquentes
- **Cache** : Mise en cache des données statiques
- **API GraphQL** : Alternative à l'API REST
- **Webhooks** : Notifications en temps réel

#### 3. Intégrations
- **Système de paiement** : Intégration avec des gateways de paiement
- **Laboratoire** : Interface avec les systèmes de laboratoire
- **Imagerie** : Gestion des examens d'imagerie
- **Pharmacie** : Interface avec le système de pharmacie

#### 4. Améliorations UX
- **Interface mobile** : Application mobile dédiée
- **Notifications push** : Alertes en temps réel
- **Chatbot** : Assistant virtuel pour les patients
- **Interface vocale** : Commandes vocales pour le personnel

### Roadmap technique

#### Phase 1 (Court terme)
- [ ] Tests unitaires complets
- [ ] Documentation API Swagger
- [ ] Optimisation des requêtes
- [ ] Gestion des erreurs améliorée

#### Phase 2 (Moyen terme)
- [ ] Système de notifications
- [ ] Tableau de bord analytique
- [ ] Intégration paiement
- [ ] API GraphQL

#### Phase 3 (Long terme)
- [ ] Application mobile
- [ ] IA pour l'aide au diagnostic
- [ ] Intégration IoT
- [ ] Système de télémédecine

---

## 📖 Guide d'utilisation

### Pour les développeurs

#### Installation du module
```bash
# Dans le projet principal
composer require asnec/raa

# Publier les migrations
php artisan vendor:publish --tag=raa-migrations

# Exécuter les migrations
php artisan migrate
```

#### Configuration
```php
// Dans config/app.php
'providers' => [
    Asnec\Raa\ReceptionAcceuilAdmissionServiceProvider::class,
];
```

#### Utilisation des services
```php
// Injection de dépendance
public function __construct(ReceptionService $receptionService)
{
    $this->receptionService = $receptionService;
}

// Utilisation
$reception = $this->receptionService->createReception(
    $receptionData,
    $prestations,
    $admissionData
);
```

### Pour les utilisateurs finaux

#### Création d'une réception
1. Accéder à l'interface de réception
2. Remplir les informations du patient
3. Sélectionner les prestations
4. Choisir le service d'admission
5. Valider la création

#### Recherche de patients
1. Utiliser les critères de recherche
2. Filtrer par date, nom, NIP, etc.
3. Consulter les résultats
4. Accéder aux détails du patient

#### Gestion des factures
1. Consulter les factures en attente
2. Appliquer les réductions si nécessaire
3. Enregistrer les paiements
4. Suivre l'historique des paiements

---

## 📝 Notes importantes

### Bonnes pratiques
- Toujours utiliser les transactions pour les opérations critiques
- Valider les données avant traitement
- Logger les erreurs pour le debugging
- Respecter les contraintes de sécurité

### Sécurité
- Authentification obligatoire pour toutes les routes
- Validation stricte des données d'entrée
- Gestion des permissions par rôle
- Audit des actions sensibles

### Performance
- Utiliser les relations Eloquent avec précaution
- Indexer les colonnes fréquemment recherchées
- Paginer les résultats volumineux
- Mettre en cache les données statiques

---

## 🤝 Contribution

Pour contribuer au développement du module RAA :

1. **Fork** le projet
2. **Créer** une branche pour votre fonctionnalité
3. **Développer** avec les standards du projet
4. **Tester** vos modifications
5. **Documenter** les nouvelles fonctionnalités
6. **Soumettre** une pull request

### Standards de code
- PSR-12 pour le style de code
- PHPDoc pour la documentation
- Tests unitaires obligatoires
- Validation des données d'entrée

---

*Documentation générée le : 2024-12-19*
*Version du module : 1.0.0*
*Maintenu par : Équipe ASNEC Health* 