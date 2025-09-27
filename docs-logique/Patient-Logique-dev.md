# DOCUMENTATION - LOGIQUE DE GESTION DES PATIENTS
## Système ASNEC-STOCK-API

---

## 📋 VUE D'ENSEMBLE

Le système de gestion des patients dans ASNEC-STOCK-API est basé sur une architecture modulaire avec séparation entre les **personnes** (entité générique) et les **patients** (spécialisation médicale). Cette architecture permet la réutilisation des données personnelles pour d'autres entités (employés, fournisseurs, etc.).

---

## 🗃️ ARCHITECTURE DE BASE DE DONNÉES

### 1. MIGRATIONS ET STRUCTURE DES TABLES

#### 📁 **Table `personnes`**
**Migration :** `0000_06_08_233530_create_personnes_table.php`
**Extension :** `2024_08_30_204027_add_fields_to_personnes_table.php`

```sql
CREATE TABLE personnes (
    id BIGINT UNSIGNED PRIMARY KEY,
    nom VARCHAR(255) NOT NULL,                    -- Nom de famille
    prenom VARCHAR(255) NOT NULL,                 -- Prénom(s)
    ref_systeme VARCHAR(255) UNIQUE NULLABLE,     -- Référence interne unique
    ref_pays VARCHAR(255) UNIQUE NULLABLE,        -- Référence pays (CNI, etc.)
    date_naissance DATE NULLABLE,                 -- Date de naissance
    lieu_naissance VARCHAR(255) NULLABLE,         -- Lieu de naissance
    sexe ENUM('M', 'F') NOT NULL,                 -- Sexe
    etat_civil ENUM('Célibataire', 'Concubinage', 'Marié(e)', 'Veuf(ve)') NULLABLE,
    groupe_sanguin ENUM('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-') NULLABLE,
    statut_vie ENUM('en vie', 'décédé') DEFAULT 'en vie',
    date_deces DATETIME NULLABLE,                 -- Date de décès si applicable
    nom_pere VARCHAR(255) NULLABLE,               -- Filiation paternelle
    prenom_pere VARCHAR(255) NULLABLE,
    nom_mere VARCHAR(255) NULLABLE,               -- Filiation maternelle
    prenom_mere VARCHAR(255) NULLABLE,
    type_piece_identite ENUM('CNI', 'Passeport', 'Permis de conduire', 'Autre') NULLABLE,
    numero_piece_identite VARCHAR(255) NULLABLE,  -- Numéro pièce d'identité
    image_path VARCHAR(255) NULLABLE,             -- Photo de la personne
    nationnalite VARCHAR(255) NULLABLE,           -- Nationalité
    date_delivrance_piece_identite DATE NULLABLE, -- Date délivrance pièce
    date_expiration_piece_identite DATE NULLABLE, -- Date expiration pièce
    created_by BIGINT UNSIGNED NULLABLE,          -- Utilisateur créateur
    updated_by BIGINT UNSIGNED NULLABLE,          -- Utilisateur modificateur
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    deleted_at TIMESTAMP NULLABLE,                -- Soft delete

    -- CONTRAINTES
    UNIQUE(nom, prenom, sexe, date_naissance),    -- Évite les doublons
    FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY(updated_by) REFERENCES users(id) ON DELETE SET NULL
);
```

**🔑 Contraintes importantes :**
- **Unicité composite** : `(nom, prenom, sexe, date_naissance)` pour éviter les doublons
- **Références uniques** : `ref_systeme` et `ref_pays` pour l'identification externe
- **Soft delete** activé pour l'historique

---

#### 📁 **Table `patients`**
**Migration :** `2024_00_12_124433_create_patients_table.php`

```sql
CREATE TABLE patients (
    id BIGINT UNSIGNED PRIMARY KEY,
    personne_id BIGINT UNSIGNED NOT NULL,         -- Lien vers personne
    nip VARCHAR(255) NULLABLE,                    -- Numéro d'Identification Patient
    religion ENUM('Christianisme', 'Islam', 'Religions traditionnelles africaines',
                  'Hindouisme', 'Bouddhisme', 'Judaïsme', 'Athéisme', 'Autre') NULLABLE,
    niveau_etudes ENUM('Primaire', 'Secondaire', 'Universitaire', 'Néant') NULLABLE,
    adresse TEXT NULLABLE,                        -- Adresse domicile
    telephone VARCHAR(255) NULLABLE,              -- Téléphone principal
    telephone2 VARCHAR(255) NULLABLE,             -- Téléphone secondaire
    email VARCHAR(255) NULLABLE,                  -- Email
    urgence BOOLEAN DEFAULT FALSE,                -- Patient en urgence
    urgence_circonstance VARCHAR(255) NULLABLE,   -- Détails urgence
    urgence_date_arrivee DATE NULLABLE,           -- Date arrivée urgence
    profession_id BIGINT UNSIGNED NULLABLE,       -- Lien vers profession
    created_by BIGINT UNSIGNED NULLABLE,
    updated_by BIGINT UNSIGNED NULLABLE,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    deleted_at TIMESTAMP NULLABLE,

    -- CONTRAINTES
    FOREIGN KEY(personne_id) REFERENCES personnes(id) ON DELETE CASCADE,
    FOREIGN KEY(profession_id) REFERENCES professions(id) ON DELETE SET NULL
);
```

**🔑 Logique NIP (Numéro d'Identification Patient) :**
- Généré automatiquement par le système
- Unique pour chaque patient
- Utilisé pour l'identification rapide

---

#### 📁 **Table `type_patients`**
**Migration :** `2024_05_11_101250_create_type_patients_table.php`

```sql
CREATE TABLE type_patients (
    id BIGINT UNSIGNED PRIMARY KEY,
    type ENUM('standard', 'abonné', 'assuré', 'indigene') DEFAULT 'standard',
    date_debut DATETIME NULLABLE,                 -- Début validité type
    date_fin DATETIME NULLABLE,                   -- Fin validité type
    patient_id BIGINT UNSIGNED NULLABLE,          -- Lien vers patient
    created_by BIGINT UNSIGNED NULLABLE,
    updated_by BIGINT UNSIGNED NULLABLE,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    deleted_at TIMESTAMP NULLABLE,

    FOREIGN KEY(patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY(updated_by) REFERENCES users(id) ON DELETE CASCADE
);
```

**🔑 Types de patients :**
- **standard** : Patient payant normal
- **abonné** : Patient avec abonnement/forfait
- **assuré** : Patient avec assurance médicale
- **indigene** : Patient bénéficiant d'aide sociale

---

#### 📁 **Table `assurances`**
**Migration :** `2024_11_17_131812_create_assurances_table.php`

```sql
CREATE TABLE assurances (
    id BIGINT UNSIGNED PRIMARY KEY,
    name VARCHAR(255) NOT NULL,                   -- Nom assurance
    numero_assurance VARCHAR(255) UNIQUE NULLABLE, -- Numéro police
    assureur_id BIGINT UNSIGNED NULLABLE,         -- Lien vers compagnie (department)
    patient_id BIGINT UNSIGNED NULLABLE,          -- Patient assuré
    taux DOUBLE NULLABLE,                         -- Taux remboursement global
    is_active BOOLEAN DEFAULT TRUE,               -- Assurance active
    taux_globale BOOLEAN DEFAULT FALSE,           -- Taux appliqué globalement
    type_patient_id BIGINT UNSIGNED NULLABLE,     -- Lien vers type patient
    created_by BIGINT UNSIGNED NULLABLE,
    updated_by BIGINT UNSIGNED NULLABLE,
    deleted_by BIGINT UNSIGNED NULLABLE,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    deleted_at TIMESTAMP NULLABLE,

    FOREIGN KEY(patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY(type_patient_id) REFERENCES type_patients(id) ON DELETE CASCADE,
    FOREIGN KEY(assureur_id) REFERENCES departments(id) ON DELETE CASCADE
);
```

---

#### 📁 **Table `patient_assurances`** (Relation Many-to-Many)
**Migration :** `2024_11_27_151435_create_patient_assurances_table.php`

```sql
CREATE TABLE patient_assurances (
    id BIGINT UNSIGNED PRIMARY KEY,
    patient_id BIGINT UNSIGNED NULLABLE,
    assurance_id BIGINT UNSIGNED NULLABLE,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    deleted_at TIMESTAMP NULLABLE,

    FOREIGN KEY(patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY(assurance_id) REFERENCES assurances(id) ON DELETE CASCADE
);
```

---

#### 📁 **Table `assurance_prestations`** (Tarification par prestation)
**Migration :** `2024_11_27_152448_create_assurance_prestations_table.php`

```sql
CREATE TABLE assurance_prestations (
    id BIGINT UNSIGNED PRIMARY KEY,
    assurance_id BIGINT UNSIGNED NULLABLE,        -- Lien vers assurance
    prestation_id BIGINT UNSIGNED NULLABLE,       -- Lien vers prestation
    taux DOUBLE NULLABLE,                         -- Taux spécifique prestation
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    deleted_at TIMESTAMP NULLABLE
);
```

---

## 🏗️ ARCHITECTURE LOGICIELLE

### 📂 **Contrôleurs (Controllers)**

#### `PatientController.php`
```php
class PatientController extends ApiResponse
{
    // Méthodes principales
    public function getAllPatients()              // Liste tous les patients
    public function showToDaysPatients()          // Patients enrôlés du jour
    public function searchPatients(Request $request) // Recherche avancée
    public function getPatientById($id)           // Détails patient
    public function createPatient(...)            // Création patient
    public function createPatientUrgence(...)     // Création urgence
    public function updatePatient(...)            // Mise à jour
    public function destroy($id)                  // Suppression
}
```

#### `AssurancePatientController.php`
```php
class AssurancePatientController
{
    // Gestion des assurances patient
    public function index()                       // Liste assurances
    public function store()                       // Créer assurance
    public function update()                      // Modifier assurance
    public function destroy()                     // Supprimer assurance
}
```

### 📂 **Services**

#### `PatientService.php`
```php
class PatientService implements PatientInterface
{
    // Relations chargées automatiquement
    public $relations = [
        "personne", "department", "profession",
        "type_patients", "patient_assurances.assurance",
        "receptions", "current_type"
    ];

    // Méthodes principales
    public function getAllPatients($id = null)
    public function showToDaysPatients()
    public function searchPatients($critere)
    public function createPatient(...)
    public function updatePatient(...)
}
```

### 📂 **Modèles (Models)**

#### `Patient.php`
```php
class Patient extends Model
{
    // Relations principales
    public function personne()                    // Relation vers Personne
    public function type_patients()               // Types assignés
    public function current_type()                // Type actuel
    public function patient_assurances()          // Assurances liées
    public function rendez_vous()                 // RDV médicaux
    public function receptions()                  // Admissions
    public function factures()                    // Facturation

    // Accesseurs
    public function getFullNameAttribute()        // Nom complet
}
```

---

## 🔍 SYSTÈME D'IDENTIFICATION ET RECHERCHE

### **Critères de recherche avancée**
```php
$critere = [
    'nom',                    // Nom de famille
    'prenom',                 // Prénom
    'nip',                    // Numéro identification patient
    'telephone',              // Numéro téléphone
    'numero_piece_identite',  // Numéro CNI/Passeport
    'date_naissance',         // Date naissance
    'sexe',                   // Sexe (M/F)
    'date_debut',             // Période début
    'date_fin'                // Période fin
];
```

### **Logique d'identification unique**
1. **NIP (Numéro d'Identification Patient)** - Identifiant principal
2. **Contrainte unique composite** sur `(nom, prenom, sexe, date_naissance)`
3. **Références système** : `ref_systeme` et `ref_pays`
4. **Numéro pièce d'identité** : CNI, Passeport, etc.

---

## 💳 SYSTÈME D'ASSURANCE

### **Logique de fonctionnement**

1. **Patient → Type** : Un patient peut avoir plusieurs types dans le temps
2. **Type → Assurance** : Chaque type peut être lié à une assurance
3. **Assurance → Prestations** : Taux spécifiques par prestation
4. **Taux global vs spécifique** :
   - Si `taux_globale = true` → Taux unique pour toutes prestations
   - Sinon → Taux spécifiques dans `assurance_prestations`

### **Types de couverture**
- **Assurance standard** : Remboursement partiel
- **Assurance complète** : Prise en charge totale
- **Indigence** : Gratuité des soins
- **Abonnement** : Forfait annuel/mensuel

---

## 🔒 CONTRAINTES ET RÈGLES MÉTIER

### **Contraintes d'intégrité**
1. **Unicité personne** : Empêche les doublons
2. **NIP unique** : Chaque patient a un identifiant unique
3. **Cascade DELETE** : Suppression patient → suppression données liées
4. **Soft Delete** : Conservation historique

### **Règles de validation**
1. **Personne obligatoire** : Tout patient doit avoir une personne
2. **Type actuel** : Un patient doit toujours avoir un type actif
3. **Assurance active** : Une seule assurance active par patient
4. **Dates cohérentes** : `date_debut` < `date_fin` pour les types

### **Contraintes de sécurité**
1. **Authentification** : Toutes les opérations tracées (`created_by`, `updated_by`)
2. **Autorisation** : Contrôle d'accès par rôle utilisateur
3. **Audit trail** : Historique complet des modifications

---

## 🚀 FLUX DE CRÉATION D'UN PATIENT

### **Étapes de création standard**
```php
1. Validation des données personne
2. Création/Recherche personne existante
3. Création patient avec NIP auto-généré
4. Attribution type patient initial
5. Configuration assurance (si applicable)
6. Création relations assurance-prestations
7. Notification/Confirmation
```

### **Création patient urgence**
```php
1. Données minimales personne (nom, prénom, sexe)
2. Création patient avec flag urgence=true
3. Enregistrement circonstances urgence
4. Attribution type "standard" temporaire
5. Complétion données ultérieurement
```

---

## 📊 REQUÊTES COURANTES

### **Patients du jour**
```sql
SELECT * FROM patients
WHERE DATE(created_at) = CURDATE()
```

### **Patients assurés actifs**
```sql
SELECT p.*, a.name as assurance_name, a.taux
FROM patients p
JOIN patient_assurances pa ON p.id = pa.patient_id
JOIN assurances a ON pa.assurance_id = a.id
WHERE a.is_active = 1
```

### **Recherche multicritères**
```sql
SELECT p.*, pe.nom, pe.prenom
FROM patients p
JOIN personnes pe ON p.personne_id = pe.id
WHERE pe.nom LIKE '%critere%'
  OR pe.prenom LIKE '%critere%'
  OR p.nip LIKE '%critere%'
  OR p.telephone LIKE '%critere%'
```

---

## 🛠️ MAINTENANCE ET ÉVOLUTIONS

### **Points d'amélioration identifiés**
1. **Indexation** : Ajouter index sur champs recherche fréquente
2. **Cache** : Mise en cache des types patients actuels
3. **Validation** : Renforcer validation format téléphone/email
4. **API** : Pagination pour grandes listes patients

### **Évolutions prévues**
1. **Biométrie** : Intégration empreintes digitales
2. **QR Code** : Génération QR codes patients
3. **Synchronisation** : Sync avec systèmes externes
4. **Analytics** : Tableaux de bord statistiques

---

## 📚 RÉFÉRENCES TECHNIQUES

**Modules impliqués :**
- `modules/raa/` - Gestion patients
- `modules/referentiels/` - Données référence
- `modules/consultations/` - Données médicales

**Dépendances externes :**
- Système NIP (génération automatique)
- Système utilisateurs (authentification)
- Départements (assureurs)

**Technologies utilisées :**
- Laravel Eloquent ORM
- Soft Deletes
- Foreign Key Constraints
- Enum Data Types

---

*Documentation générée le : 2025-01-27*
*Version système : ASNEC-STOCK-API v1.0*
*Modules analysés : RAA, Référentiels, Consultations*