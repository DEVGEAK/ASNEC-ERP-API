# Architecture Technique - Module RAA

## 🏗️ Vue d'ensemble de l'architecture

Le module RAA suit une architecture en couches avec une séparation claire des responsabilités, basée sur le pattern **Service Layer** de Laravel.

## 📊 Diagramme d'architecture

```mermaid
graph TB
    subgraph "Couche Présentation"
        A[Controllers]
        B[Request Classes]
        C[API Routes]
    end
    
    subgraph "Couche Métier"
        D[Services]
        E[Interfaces]
        F[Traits]
    end
    
    subgraph "Couche Données"
        G[Models]
        H[Migrations]
        I[Seeders]
    end
    
    subgraph "Services Externes"
        J[ASNEC Facade]
        K[NIP Service]
        L[Auth Service]
    end
    
    A --> D
    B --> D
    C --> A
    D --> E
    D --> G
    D --> J
    D --> K
    D --> L
    G --> H
    F --> D
```

## 🔧 Composants architecturaux

### 1. Couche Présentation

#### Controllers
- **ReceptionController** : Gestion des réceptions
- **PatientController** : Gestion des patients
- **AdmissionController** : Gestion des admissions
- **FactureController** : Gestion des factures
- **RendezVousController** : Gestion des rendez-vous

#### Request Classes
- **StoreReceptionRequest** : Validation création réception
- **UpdateReceptionRequest** : Validation modification réception
- **StorePatientRequest** : Validation création patient
- **StorePatientUrgenceRequest** : Validation patient urgent

### 2. Couche Métier

#### Services Principaux
```php
// ReceptionService
class ReceptionService implements ReceptionInterface
{
    public function createReception(array $receptionData, array $prestations, array $admissionData)
    public function updateReception(int $id, array $receptionData, array $prestations, array $admissionData)
    public function searchReceptions(array $data)
    public function archiveReception(int $receptionId, ?string $raison)
}

// PatientService
class PatientService implements PatientInterface
{
    public function createPatient(array $personneData, array $patientData, ...)
    public function createPatientUrgence(array $data)
    public function searchPatients(array $data)
    public function checkDuplicatePatient(array $criteria, ?int $currentPatientId)
}
```

#### Interfaces
- **ReceptionInterface** : Contrat pour ReceptionService
- **PatientInterface** : Contrat pour PatientService

#### Traits
- **AuthUserTrait** : Gestion de l'authentification utilisateur

### 3. Couche Données

#### Modèles Principaux
```php
// Reception
class Reception extends Model
{
    protected $guarded = [];
    
    public function patient() { return $this->belongsTo(Patient::class); }
    public function admissions() { return $this->hasMany(Admission::class); }
    public function factures() { return $this->hasMany(Facture::class); }
    public function parent() { return $this->belongsTo(Reception::class, 'parent_id'); }
    public function enfants() { return $this->hasMany(Reception::class, 'parent_id'); }
}

// Patient
class Patient extends Model
{
    public function personne() { return $this->belongsTo(Personne::class); }
    public function receptions() { return $this->hasMany(Reception::class); }
    public function type_patients() { return $this->hasMany(TypePatient::class); }
    public function assurances() { return $this->hasMany(Assurance::class); }
}
```

## 🔄 Flux de données

### 1. Création d'une réception

```mermaid
sequenceDiagram
    participant C as Controller
    participant S as Service
    participant M as Model
    participant DB as Database
    
    C->>S: createReception(data)
    S->>DB: beginTransaction()
    S->>M: new Reception()
    S->>M: setAttributes()
    S->>M: save()
    S->>M: generateTicket()
    S->>M: generateNEP()
    alt Si prestations
        S->>M: createFacture()
        S->>M: calculateMontants()
    end
    S->>M: createAdmission()
    S->>DB: commit()
    S->>C: return Reception
```

### 2. Recherche de patients

```mermaid
sequenceDiagram
    participant C as Controller
    participant S as Service
    participant M as Model
    participant DB as Database
    
    C->>S: searchPatients(criteria)
    S->>M: Patient::with('personne')
    loop Pour chaque critère
        S->>M: whereHas('personne', callback)
    end
    S->>M: get()
    S->>C: return Collection
```

## 🗄️ Structure de la base de données

### Tables principales

#### 1. receptions
```sql
CREATE TABLE receptions (
    id BIGINT PRIMARY KEY,
    patient_id BIGINT NULL,
    parent_id BIGINT NULL,
    agent_id BIGINT NULL,
    date_reception DATETIME NULL,
    numero_ticket VARCHAR(255) UNIQUE NULL,
    nep VARCHAR(255) UNIQUE NULL,
    status ENUM('AC', 'NC') DEFAULT 'AC',
    type_arrive ENUM('Référence', 'Auto-référe', 'Contre référés') NULL,
    urgence BOOLEAN DEFAULT FALSE,
    urgence_motif VARCHAR(255) NULL,
    urgence_provenance ENUM('Domicile', 'Hôpital', 'Autre', 'Accident de la route') NULL,
    urgence_etat_patient ENUM('Conscient', 'Inconscient', 'Agité', 'Mort') NULL,
    is_archived BOOLEAN DEFAULT FALSE,
    traite BOOLEAN DEFAULT FALSE,
    archived_by BIGINT NULL,
    date_archivage TIMESTAMP NULL,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    deleted_at TIMESTAMP NULL
);
```

#### 2. patients
```sql
CREATE TABLE patients (
    id BIGINT PRIMARY KEY,
    personne_id BIGINT NOT NULL,
    nip VARCHAR(255) NULL,
    telephone VARCHAR(20) NULL,
    email VARCHAR(255) NULL,
    adresse TEXT NULL,
    religion ENUM('Christianisme', 'Islam', 'Religions traditionnelles africaines', 'Hindouisme', 'Bouddhisme', 'Judaïsme', 'Athéisme', 'Autre') NULL,
    niveau_etudes ENUM('Primaire', 'Secondaire', 'Universitaire', 'Néant') NULL,
    urgence BOOLEAN DEFAULT FALSE,
    urgence_circonstance VARCHAR(255) NULL,
    urgence_date_arrivee DATE NULL,
    profession_id BIGINT NULL,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    deleted_at TIMESTAMP NULL
);
```

#### 3. admissions
```sql
CREATE TABLE admissions (
    id BIGINT PRIMARY KEY,
    type_admission ENUM('Ordinaire', 'Hospitalisation') DEFAULT 'Ordinaire',
    reception_id BIGINT NULL,
    patient_id BIGINT NULL,
    department_id BIGINT NULL,
    date_entree DATETIME NULL,
    date_sortie DATETIME NULL,
    created_by BIGINT NULL,
    updated_by BIGINT NULL,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    deleted_at TIMESTAMP NULL
);
```

#### 4. factures
```sql
CREATE TABLE factures (
    id BIGINT PRIMARY KEY,
    patient_id BIGINT NULL,
    reception_id BIGINT NULL,
    montant_total DECIMAL(10,2) NULL,
    part_assureur DECIMAL(10,2) NULL,
    part_client DECIMAL(10,2) NULL,
    montant_a_payer DECIMAL(10,2) NULL,
    status VARCHAR(50) NULL,
    taux_assurance DECIMAL(5,2) NULL,
    taux_applicable VARCHAR(50) NULL,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    deleted_at TIMESTAMP NULL
);
```

### Relations entre tables

```mermaid
erDiagram
    RECEPTIONS ||--o{ ADMISSIONS : "has"
    RECEPTIONS ||--o{ FACTURES : "has"
    RECEPTIONS }o--|| PATIENTS : "belongs to"
    RECEPTIONS }o--|| RECEPTIONS : "parent/child"
    PATIENTS ||--o{ RECEPTIONS : "has"
    PATIENTS }o--|| PERSONNES : "belongs to"
    PATIENTS ||--o{ TYPE_PATIENTS : "has"
    TYPE_PATIENTS ||--o{ ASSURANCES : "has"
    ASSURANCES ||--o{ ASSURANCE_PRESTATIONS : "has"
    FACTURES ||--o{ FACTURE_PRESTATIONS : "has"
    ADMISSIONS }o--|| DEPARTMENTS : "belongs to"
```

## 🔐 Sécurité et authentification

### Middleware utilisé
```php
Route::middleware([
    "auth:api",           // Authentification API
    "check.token.expiration"  // Vérification expiration token
])->group(function() {
    // Routes protégées
});
```

### Gestion des permissions
- **AuthUserTrait** : Récupération de l'utilisateur authentifié
- **Department-based access** : Accès filtré par département
- **Role-based permissions** : Permissions selon le rôle utilisateur

## 🚀 Performance et optimisation

### Stratégies d'optimisation

#### 1. Eager Loading
```php
private array $relations = [
    "patient.personne",
    "factures" => [
        "reductions.reduction_prestations.prestation",
        "prestations.tarifications"
    ],
    "structure_reference",
    "archived_by",
    "admissions.department.category",
    "created_by",
    "updated_by",
    "parent",
    "enfants"
];
```

#### 2. Transactions
```php
DB::beginTransaction();
try {
    // Opérations critiques
    DB::commit();
} catch (Exception $e) {
    DB::rollBack();
    throw $e;
}
```

#### 3. Indexation
```sql
-- Index sur les colonnes fréquemment recherchées
CREATE INDEX idx_receptions_date_reception ON receptions(date_reception);
CREATE INDEX idx_receptions_patient_id ON receptions(patient_id);
CREATE INDEX idx_receptions_status ON receptions(status);
CREATE INDEX idx_patients_nip ON patients(nip);
CREATE INDEX idx_patients_telephone ON patients(telephone);
```

## 🔄 Patterns de conception

### 1. Service Layer Pattern
```php
// Interface définissant le contrat
interface ReceptionInterface
{
    public function createReception(array $receptionData, array $prestations, array $admissionData);
    public function updateReception(int $id, array $receptionData, array $prestations, array $admissionData);
    // ...
}

// Implémentation du service
class ReceptionService implements ReceptionInterface
{
    // Logique métier
}
```

### 2. Repository Pattern (partiel)
```php
// Utilisation des modèles Eloquent comme repositories
class Reception extends Model
{
    // Relations et méthodes de requête
}
```

### 3. Factory Pattern
```php
// Génération automatique des numéros
class ASNEC
{
    public static function generateTicketNumber()
    public static function generateNEP()
}
```

## 🧪 Tests et qualité

### Structure des tests
```
tests/
├── Unit/
│   ├── ReceptionServiceTest.php
│   ├── PatientServiceTest.php
│   └── FactureServiceTest.php
├── Feature/
│   ├── ReceptionControllerTest.php
│   ├── PatientControllerTest.php
│   └── ApiTest.php
└── Integration/
    └── WorkflowTest.php
```

### Couverture de tests
- **Unit tests** : Services et logique métier
- **Feature tests** : Controllers et API
- **Integration tests** : Workflows complets

## 📊 Monitoring et logging

### Logs configurés
```php
Log::channel('asnec-health')->info('Patient créé avec succès', [
    'patient_id' => $patient->id
]);

Log::channel('asnec-health')->error('Erreur lors de la création', [
    'message' => $e->getMessage(),
    'trace' => $e->getTraceAsString()
]);
```

### Métriques à surveiller
- Temps de réponse des API
- Taux d'erreur
- Utilisation de la base de données
- Performance des requêtes

## 🔧 Configuration et déploiement

### Variables d'environnement
```env
# Configuration du module RAA
RAA_ENABLED=true
RAA_DEBUG=false
RAA_LOG_CHANNEL=asnec-health
```

### Dépendances
```json
{
    "require": {
        "laravel/framework": "^10.0",
        "simple-software-io/simple-qrcode": "^4.0"
    }
}
```

---

*Documentation d'architecture générée le : 2024-12-19*
*Version : 1.0.0* 