# Documentation - Gestion des Acomptes et Avances

## 📋 Vue d'Ensemble

Le système de gestion des acomptes et avances permet d'enregistrer des paiements anticipés liés à des factures. Ces paiements peuvent ensuite être imputés sur des factures pour régulariser la comptabilité.

---

## 🎯 Concepts Métier

### **Distinction ACOMPTE vs AVANCE**

| Critère | ACOMPTE | AVANCE |
|---------|---------|--------|
| **Base** | Facture **PROFORMA** | Facture **VALIDÉE** |
| **Origine** | Commande validée → Proforma générée | Facture définitive émise |
| **Type facture** | `factures.type = 'proforma'` | `factures.type = 'facture'` |
| **Lien facture** | `facture_id` obligatoire | `facture_id` obligatoire |
| **Exemple** | Client commande 10M → Proforma → Verse 30% | Facture 10M émise → Client verse 5M avant livraison |

**⚠️ IMPORTANT :**
- Les deux utilisent les mêmes comptes (419 clients / 409 fournisseurs)
- Les deux nécessitent TOUJOURS un `facture_id`
- La différence est le **type de facture** (proforma vs validée)

### **Acompte vs Avance**

#### **Acompte**
- **Définition** : Paiement partiel effectué sur une facture proforma (type `proforma`)
- **Lien** : Doit être lié à une facture de type `proforma` (facture proforma)
- **Usage** : Paiement anticipé sur une facture proforma générée depuis une commande validée
- **Exemple** : Client commande 10M → Proforma générée → Client verse 30% d'acompte

#### **Avance**
- **Définition** : Paiement anticipé effectué sur une facture validée (type `facture`)
- **Lien** : Doit être lié à une facture de type `facture` (facture validée)
- **Usage** : Paiement anticipé sur une facture définitive déjà émise
- **Exemple** : Facture 10M émise → Client verse 5M d'avance avant la livraison

### **Workflow ACOMPTE**
```
1. Commande validée (CMD-001)
       ↓
2. Système génère Facture PROFORMA (PRO-001)
       ↓
3. Client verse 30% → Acompte enregistré
   Écriture : D 521 Banque / C 419 Clients créditeurs
       ↓
4. Livraison effectuée
       ↓
5. Proforma → Facture définitive (FAC-001)
   Écriture : D 411 Clients / C 701 Ventes / C 443 TVA
       ↓
6. Imputation acompte
   Écriture : D 419 Clients créditeurs / C 411 Clients
       ↓
7. Client paie solde
   Écriture : D 521 Banque / C 411 Clients
```

### **Workflow AVANCE**
```
1. Facture VALIDÉE émise (FAC-002)
   Écriture : D 411 Clients / C 701 Ventes / C 443 TVA
       ↓
2. Client verse avance avant livraison
   Écriture : D 521 Banque / C 419 Clients créditeurs
       ↓
3. Imputation avance
   Écriture : D 419 Clients créditeurs / C 411 Clients
       ↓
4. Livraison effectuée
       ↓
5. Client paie solde (si nécessaire)
   Écriture : D 521 Banque / C 411 Clients
```

### **Cycle de Vie d'un Acompte/Avance**

```
1. CRÉATION
   └─> Acompte/Avance créé depuis une facture
   └─> Écriture comptable générée automatiquement
   └─> Statut : Disponible (montant_restant = montant)

2. IMPUTATION
   └─> Acompte imputé sur une facture
   └─> Écriture comptable d'imputation créée
   └─> Statut : Imputé partiellement ou totalement

3. LETTRAGE (optionnel)
   └─> Acompte et facture peuvent être lettrés ensemble
```

---

## 🔧 Architecture Technique

### **Service Principal**

**Classe:** `Asnec\Comptabilite\App\Services\AcompteService`

**Fichier:** `modules/comptabilite/src/App/Services/AcompteService.php`

**Interface:** `Asnec\Comptabilite\App\Interfaces\IAcompteService`

### **Méthodes du Service**

| Méthode | Visibilité | Description | Utilisée pour |
|---------|------------|-------------|---------------|
| `enregistrerAcompteClient()` | `public` | Enregistre un acompte/avance client | Création acompte client |
| `enregistrerAcompteFournisseur()` | `public` | Enregistre un acompte/avance fournisseur | Création acompte fournisseur |
| `imputerAcompte()` | `public` | Impute un acompte sur une facture | Imputation acompte |
| `annulerImputation()` | `public` | Annule une imputation | Annulation imputation |
| `getAcomptesDisponibles()` | `public` | Liste les acomptes disponibles pour un tiers | Consultation |
| `getHistoriqueImputations()` | `public` | Historique des imputations d'un acompte | Consultation |
| `validerDonneesAcompte()` | `private` | Valide les données d'un acompte | Validation |
| `calculerMontantAcompte()` | `private` | Calcule le montant (fixe ou pourcentage) | Calcul montant |
| `creerEcritureAcompteClient()` | `private` | Crée l'écriture comptable client | Écriture comptable |
| `creerEcritureAcompteFournisseur()` | `private` | Crée l'écriture comptable fournisseur | Écriture comptable |
| `creerEcritureImputation()` | `private` | Crée l'écriture comptable d'imputation | Écriture imputation |
| `genererReference()` | `private` | Génère une référence unique | Génération référence |
| `getCompteParCode()` | `private` | Récupère un compte par son code | Résolution compte |
| `getCompteTresorerie()` | `private` | Récupère le compte trésorerie du journal | Résolution compte |
| `getNumeroCompte()` | `private` | Récupère le numéro d'un compte | Formatage |

### **Modèles Utilisés**

| Modèle | Namespace | Description | Utilisé pour |
|--------|-----------|-------------|--------------|
| `Paiement` | `Asnec\Comptabilite\App\Models\Paiement` | Modèle de paiement (acompte/avance) | Stockage acompte |
| `Facture` | `Asnec\Comptabilite\App\Models\Facture` | Modèle de facture | Lien facture |
| `EcritureComptable` | `Asnec\Comptabilite\App\Models\EcritureComptable` | Modèle d'écriture comptable | Écritures générées |
| `LigneEcritureComptable` | `Asnec\Comptabilite\App\Models\LigneEcritureComptable` | Modèle de ligne d'écriture | Lignes écritures |
| `AcompteImputation` | `Asnec\Comptabilite\App\Models\AcompteImputation` | Modèle d'imputation | Imputations |
| `Tiers` | `Asnec\Crm\App\Models\Tiers` | Modèle de tiers | Client/Fournisseur |
| `MoyenPaiement` | `Asnec\Comptabilite\App\Models\MoyenPaiement` | Modèle de moyen de paiement | Journal comptable |
| `JournalComptable` | `Asnec\Comptabilite\App\Models\JournalComptable` | Modèle de journal comptable | Journal |
| `PlanComptableInstance` | `Asnec\Comptabilite\App\Models\PlanComptableInstance` | Modèle de compte comptable | Comptes utilisés |

---

## 📊 Structure des Données

### **Table `paiements` (Acomptes/Avances)**

Les acomptes et avances sont stockés dans la table `paiements` avec les champs spécifiques suivants :

| Champ | Type | Description | Contraintes |
|-------|------|-------------|-------------|
| `id` | `bigint` | Identifiant unique | Primary Key |
| `ref` | `string` | Référence unique (ex: ACC-CLI-2025-0001) | Unique |
| `type` | `enum` | Type : `entrant` (client) ou `sortant` (fournisseur) | Requis |
| `type_paiement` | `enum` | Type : `acompte`, `avance`, `paiement_facture` | Requis |
| `tiers_id` | `bigint` | ID du tiers (client ou fournisseur) | Foreign Key |
| `facture_id` | `bigint` | ID de la facture liée (OBLIGATOIRE - proforma ou validée) | Foreign Key, NOT NULL |
| `montant` | `decimal(20,2)` | Montant total de l'acompte | Requis |
| `montant_impute` | `decimal(20,2)` | Montant déjà imputé | Défaut: 0.00 |
| `montant_restant` | `decimal(20,2)` | Montant restant disponible | Défaut: 0.00 |
| `date_paiement` | `date` | Date du paiement | Requis |
| `moyen_paiement_id` | `bigint` | ID du moyen de paiement | Foreign Key |
| `journal_id` | `bigint` | ID du journal comptable | Foreign Key |
| `entreprise_id` | `bigint` | ID de l'entreprise | Foreign Key |
| `etat` | `enum` | État : `brouillon`, `valide`, `reconcilie`, `envoye` | Défaut: `valide` |
| `note` | `text` | Notes optionnelles | Nullable |
| `created_by` | `bigint` | ID utilisateur créateur | Foreign Key |

**Relations :**
- `paiements.tiers_id` → `tiers.id`
- `paiements.facture_id` → `factures.id` (ON DELETE RESTRICT - Empêche suppression facture si acompte existe)
- `paiements.moyen_paiement_id` → `moyen_paiement.id`
- `paiements.journal_id` → `journaux_comptables.id`

### **Table `acompte_imputations`**

Table de liaison entre acomptes et factures lors de l'imputation :

| Champ | Type | Description | Contraintes |
|-------|------|-------------|-------------|
| `id` | `bigint` | Identifiant unique | Primary Key |
| `paiement_id` | `bigint` | ID de l'acompte | Foreign Key |
| `facture_id` | `bigint` | ID de la facture | Foreign Key |
| `montant_impute` | `decimal(20,2)` | Montant imputé | Requis |
| `date_imputation` | `date` | Date d'imputation | Requis |
| `ecriture_comptable_id` | `bigint` | ID de l'écriture comptable | Foreign Key, Nullable |
| `impute_par` | `bigint` | ID utilisateur ayant imputé | Foreign Key, Nullable |
| `notes` | `text` | Notes optionnelles | Nullable |

**Contraintes :**
- Unique : `(paiement_id, facture_id)` - Un acompte ne peut être imputé qu'une fois sur une facture
- Foreign Keys avec `onDelete('cascade')` pour paiement et facture

---

## 🔄 Flux de Création d'un Acompte/Avance

### **1. Création depuis une Facture**

**Point d'entrée :** Page `show` d'une facture (client ou fournisseur)

**Boutons affichés :**
- Si `facture.type === 'proforma'` → Bouton "Créer une avance"
- Si `facture.type === 'facture'` → Bouton "Créer un acompte"

**Processus :**

```
1. Utilisateur clique sur "Créer un acompte/avance"
   └─> Modal s'ouvre avec facture pré-remplie

2. Utilisateur saisit :
   - Type de montant (fixe ou pourcentage)
   - Montant (si fixe) OU Pourcentage + Montant de référence (si pourcentage)
   - Date de paiement
   - Moyen de paiement
   - Notes (optionnel)

3. Validation frontend :
   - Pourcentage ≤ 100%
   - Montant fixe ≤ montant de la facture
   - Moyen de paiement sélectionné

4. Envoi au backend :
   POST /api/v1/comptabilite/acomptes/client
   OU
   POST /api/v1/comptabilite/acomptes/fournisseur

5. Backend :
   a. Validation des données
   b. Calcul du montant (fixe ou pourcentage)
   c. Récupération du journal_id depuis le moyen de paiement
   d. Validation de la facture (type, tiers)
   e. Création du paiement (acompte/avance)
   f. Génération de l'écriture comptable
   g. **Mise à jour de la facture** :
      - `montant_paye` += montant de l'acompte
      - `montant_restant` = montant_ttc - montant_paye
      - `etat_paiement` = 'paye' si montant_restant ≤ 0.01, sinon 'partiel' si montant_paye > 0
   h. Retour du résultat
```

### **2. Calcul du Montant**

#### **Type Fixe**
```php
montant = data['montant']
```

#### **Type Pourcentage**
```php
montant = (montant_reference * pourcentage) / 100
```

**Note :** Le `montant_reference` est automatiquement le montant TTC de la facture liée.

### **3. Génération de la Référence**

**Format :**
- Client : `ACC-CLI-{année}-{numéro}` (ex: `ACC-CLI-2025-0001`)
- Fournisseur : `ACC-FOUR-{année}-{numéro}` (ex: `ACC-FOUR-2025-0001`)

**Logique :**
```php
$dernier = Paiement::where('ref', 'LIKE', "{$prefixe}-{$annee}-%")
    ->orderBy('id', 'desc')
    ->first();

$numero = $dernier ? (extract_numero($dernier->ref) + 1) : 1;

$ref = sprintf('%s-%s-%04d', $prefixe, $annee, $numero);
```

---

## 📝 Écritures Comptables Générées

### **1. Écriture de Création d'Acompte/Avance**

#### **Acompte Client (Entrant)**

**Journal :** Journal du moyen de paiement (ex: BQ, CA)

**Écriture :**
```
DÉBIT  : 512xxx (Banque) ou 531xxx (Caisse)  → Montant
CRÉDIT : 419xxx (Clients créditeurs)         → Montant
```

**Libellé :** "Acompte reçu - Client {nom_tiers}"

**Champs principaux :**
- `identifiant` : `EC-ACC-CLI-{uniqid}`
- `numero` : `ACC-CLI-{id}`
- `numero_piece` : `{ref_acompte}`
- `type_ecriture` : `paiement`
- `paiement_id` : ID de l'acompte
- `montant_non_lettre` : Montant de l'acompte
- `statut_lettrage` : `non_lettre`

#### **Acompte Fournisseur (Sortant)**

**Journal :** Journal du moyen de paiement (ex: BQ, CA)

**Écriture :**
```
DÉBIT  : 409xxx (Fournisseurs débiteurs)    → Montant
CRÉDIT : 512xxx (Banque) ou 531xxx (Caisse) → Montant
```

**Libellé :** "Acompte versé - Fournisseur {nom_tiers}"

**Champs principaux :**
- `identifiant` : `EC-ACC-FOUR-{uniqid}`
- `numero` : `ACC-FOUR-{id}`
- `numero_piece` : `{ref_acompte}`
- `type_ecriture` : `paiement`
- `paiement_id` : ID de l'acompte
- `montant_non_lettre` : Montant de l'acompte
- `statut_lettrage` : `non_lettre`

### **2. Écriture d'Imputation**

Lorsqu'un acompte est imputé sur une facture, une écriture comptable est générée dans le journal OD (Opérations Diverses).

#### **Imputation Acompte Client**

**Journal :** OD (Opérations Diverses)

**Écriture :**
```
DÉBIT  : 419xxx (Clients créditeurs) → Montant imputé
CRÉDIT : 411xxx (Clients)             → Montant imputé
```

**Libellé :** "Imputation acompte {ref_acompte} sur facture {numero_facture}"

#### **Imputation Acompte Fournisseur**

**Journal :** OD (Opérations Diverses)

**Écriture :**
```
DÉBIT  : 401xxx (Fournisseurs)        → Montant imputé
CRÉDIT : 409xxx (Fournisseurs débiteurs) → Montant imputé
```

**Libellé :** "Imputation acompte {ref_acompte} sur facture {numero_facture}"

---

## 🔄 Flux d'Imputation

### **Processus d'Imputation**

**Note importante :** 
- Lors de la **création** d'un acompte/avance, la facture liée est **automatiquement mise à jour** (montant_paye, montant_restant, etat_paiement).
- L'**imputation** permet d'utiliser un acompte créé sur une facture A pour payer une facture B (même tiers). 
- L'imputation transfère le montant de l'acompte vers la facture B et met à jour les deux factures (A et B) ainsi que l'acompte.

```
1. UTILISATEUR INITIE L'IMPUTATION
   └─> Depuis la page facture OU page acomptes
   └─> Sélectionne un acompte disponible
   └─> Sélectionne une facture (si pas pré-sélectionnée)
   └─> Saisit le montant à imputer (ou utilise le maximum)

2. VALIDATION BACKEND
   └─> Vérifie que l'acompte existe et est disponible
   └─> Vérifie que la facture existe
   └─> Vérifie que le tiers correspond (acompte.tiers_id = facture.tiers_id)
   └─> Vérifie que le type correspond (client/fournisseur)
   └─> Vérifie qu'il n'existe pas déjà une imputation identique
   └─> Vérifie les montants (montant_impute ≤ montant_restant_acompte)
   └─> Vérifie les montants (montant_impute ≤ montant_restant_facture)

3. CALCUL DU MONTANT À IMPUTER
   └─> Si montant non fourni : min(montant_restant_acompte, montant_restant_facture)
   └─> Sinon : montant fourni (avec validations)

4. CRÉATION DE L'IMPUTATION
   └─> Création de l'écriture comptable d'imputation
   └─> Création de l'enregistrement acompte_imputations
   └─> Mise à jour de l'acompte :
       • montant_impute += montant_impute
       • montant_restant = montant - montant_impute
       • etat = 'impute' si montant_restant ≤ 0.01
       • etat = 'partiel' si montant_impute > 0 et montant_restant > 0.01
   └─> Mise à jour de la facture cible :
       • montant_paye += montant_impute
       • montant_restant = montant_ttc - montant_paye
       • etat_paiement = 'paye' si montant_restant ≤ 0.01
       • etat_paiement = 'partiel' si montant_paye > 0

5. RETOUR
   └─> Retourne le résultat avec les données mises à jour
```

### **Règles de Validation**

1. **Même Tiers** : L'acompte et la facture doivent concerner le même tiers
2. **Même Type** : 
   - Acompte client (`entrant`) → Facture client
   - Acompte fournisseur (`sortant`) → Facture fournisseur
3. **Montants** :
   - `montant_impute ≤ montant_restant_acompte`
   - `montant_impute ≤ montant_restant_facture`
4. **Unicité** : Un acompte ne peut être imputé qu'une seule fois sur une facture (contrainte unique)

---

## 🌐 API Endpoints

### **Base URL**
```
/api/v1/comptabilite/acomptes
```

### **Endpoints Disponibles**

#### **1. Liste des Acomptes**
```
GET /api/v1/comptabilite/acomptes
```

**Query Parameters :**
- `type` : `client` | `fournisseur` | `all` (défaut: `all`)
- `origine` : `facture` | `autonome` | `all` (défaut: `all`)
- `statut` : `disponible` | `impute_totalement` | `impute_partiellement` | `all` (défaut: `all`)
- `tiers_id` : ID du tiers (optionnel)
- `search` : Recherche par référence ou nom de tiers (optionnel)
- `page` : Numéro de page (défaut: 1)
- `per_page` : Nombre d'éléments par page (défaut: 50)

**Réponse :**
```json
{
  "status": true,
  "msg": "Acomptes récupérés",
  "data": {
    "current_page": 1,
    "data": [
      {
        "id": 1,
        "ref": "ACC-CLI-2025-0001",
        "type": "entrant",
        "type_paiement": "acompte",
        "tiers_id": 3,
        "facture_id": 15,
        "montant": 50000.00,
        "montant_impute": 20000.00,
        "montant_restant": 30000.00,
        "date_paiement": "2025-12-22",
        "tiers": { ... },
        "facture": { ... },
        "acompteImputations": [ ... ]
      }
    ],
    "total": 10,
    "per_page": 50
  }
}
```

#### **2. Détails d'un Acompte**
```
GET /api/v1/comptabilite/acomptes/{id}
```

**Réponse :**
```json
{
  "status": true,
  "msg": "Acompte récupéré",
  "data": {
    "id": 1,
    "ref": "ACC-CLI-2025-0001",
    "type": "entrant",
    "type_paiement": "acompte",
    "tiers_id": 3,
    "facture_id": 15,
    "montant": 50000.00,
    "montant_impute": 20000.00,
    "montant_restant": 30000.00,
    "date_paiement": "2025-12-22",
    "tiers": { ... },
    "facture": { ... },
    "acompteImputations": [
      {
        "id": 1,
        "facture_id": 20,
        "montant_impute": 20000.00,
        "date_imputation": "2025-12-23",
        "facture": { ... }
      }
    ]
  }
}
```

#### **3. Créer un Acompte Client**
```
POST /api/v1/comptabilite/acomptes/client
```

**Body :**
```json
{
  "entreprise_id": 1,
  "tiers_id": 3,
  "facture_id": 15,
  "type_paiement": "acompte",
  "type_montant": "fixe",
  "montant": 50000.00,
  "date_paiement": "2025-12-22",
  "moyen_paiement_id": 2,
  "notes": "Acompte sur facture FAC-2025-001"
}
```

**OU pour pourcentage :**
```json
{
  "entreprise_id": 1,
  "tiers_id": 3,
  "facture_id": 15,
  "type_paiement": "acompte",
  "type_montant": "pourcentage",
  "pourcentage": 30.00,
  "montant_reference": 100000.00,
  "date_paiement": "2025-12-22",
  "moyen_paiement_id": 2,
  "notes": "30% de la facture"
}
```

**Réponse :**
```json
{
  "status": true,
  "msg": "Acompte client enregistré avec succès",
  "data": {
    "success": true,
    "acompte_id": 19,
    "reference": "ACC-CLI-2025-0001",
    "ecriture_id": 45,
    "message": "Acompte client enregistré avec succès"
  }
}
```

#### **4. Créer un Acompte Fournisseur**
```
POST /api/v1/comptabilite/acomptes/fournisseur
```

**Body :** Identique à l'acompte client

**Réponse :** Identique à l'acompte client

#### **5. Imputer un Acompte**
```
POST /api/v1/comptabilite/acomptes/imputer
```

**Body :**
```json
{
  "acompte_id": 19,
  "facture_id": 20,
  "montant_a_imputer": 30000.00
}
```

**Note :** Si `montant_a_imputer` n'est pas fourni, le système impute automatiquement le minimum entre le solde de l'acompte et le solde de la facture.

**Réponse :**
```json
{
  "status": true,
  "msg": "Acompte imputé avec succès",
  "data": {
    "success": true,
    "imputation_id": 5,
    "ecriture_id": 46,
    "message": "Acompte imputé avec succès"
  }
}
```

#### **6. Acomptes Disponibles pour un Tiers**
```
GET /api/v1/comptabilite/acomptes/disponibles/{tiersId}?type=client|fournisseur
```

**Query Parameters :**
- `type` : `client` | `fournisseur` (défaut: `client`)

**Réponse :**
```json
{
  "status": true,
  "msg": "Acomptes disponibles",
  "data": [
    {
      "id": 19,
      "reference": "ACC-CLI-2025-0001",
      "date_paiement": "2025-12-22",
      "montant_initial": 50000.00,
      "montant_impute": 20000.00,
      "montant_disponible": 30000.00,
      "type": "acompte"
    }
  ]
}
```

#### **7. Historique des Imputations**
```
GET /api/v1/comptabilite/acomptes/{id}/historique
```

**Réponse :**
```json
{
  "status": true,
  "msg": "Historique des imputations",
  "data": [
    {
      "id": 5,
      "montant_impute": 30000.00,
      "date_imputation": "2025-12-23",
      "facture_numero": "FAC-2025-0020",
      "facture_date": "2025-12-20",
      "facture_montant": 100000.00
    }
  ]
}
```

#### **8. Annuler une Imputation**
```
POST /api/v1/comptabilite/acomptes/imputations/{id}/annuler
```

**Réponse :**
```json
{
  "status": true,
  "msg": "Imputation annulée avec succès",
  "data": {
    "success": true,
    "message": "Imputation annulée avec succès"
  }
}
```

---

## 📐 Schémas Comptables

### **Schéma 1 : Création Acompte Client**

```
┌─────────────────────────────────────────────────────────────┐
│         ÉCRITURE COMPTABLE - ACOMPTE CLIENT                │
├─────────────────────────────────────────────────────────────┤
│                                                             │
│  Journal : BQ (Banque) ou CA (Caisse)                      │
│  Date    : Date de paiement                                │
│  Libellé : "Acompte reçu - Client {nom}"                  │
│                                                             │
│  ┌──────────────────────┐    ┌──────────────────────┐    │
│  │      DÉBIT           │    │      CRÉDIT          │    │
│  │  (Actif augmente)    │    │  (Passif augmente)   │    │
│  └──────────────────────┘    └──────────────────────┘    │
│           │                          │                     │
│           ├─> 512xxx (Banque)       ├─> 419xxx           │
│           │   ou 531xxx (Caisse)    │   (Clients         │
│           │                         │    créditeurs)    │
│           │                         │                     │
│           └─> Montant               └─> Montant          │
│                                                             │
└─────────────────────────────────────────────────────────────┘
```

### **Schéma 2 : Création Acompte Fournisseur**

```
┌─────────────────────────────────────────────────────────────┐
│      ÉCRITURE COMPTABLE - ACOMPTE FOURNISSEUR               │
├─────────────────────────────────────────────────────────────┤
│                                                             │
│  Journal : BQ (Banque) ou CA (Caisse)                      │
│  Date    : Date de paiement                                │
│  Libellé : "Acompte versé - Fournisseur {nom}"            │
│                                                             │
│  ┌──────────────────────┐    ┌──────────────────────┐    │
│  │      DÉBIT           │    │      CRÉDIT          │    │
│  │  (Actif diminue)     │    │  (Actif diminue)      │    │
│  └──────────────────────┘    └──────────────────────┘    │
│           │                          │                     │
│           ├─> 409xxx                ├─> 512xxx           │
│           │   (Fournisseurs          │   (Banque)         │
│           │    débiteurs)            │   ou 531xxx        │
│           │                          │   (Caisse)         │
│           │                         │                     │
│           └─> Montant               └─> Montant          │
│                                                             │
└─────────────────────────────────────────────────────────────┘
```

### **Schéma 3 : Imputation Acompte Client**

```
┌─────────────────────────────────────────────────────────────┐
│      ÉCRITURE COMPTABLE - IMPUTATION ACOMPTE CLIENT         │
├─────────────────────────────────────────────────────────────┤
│                                                             │
│  Journal : OD (Opérations Diverses)                        │
│  Date    : Date d'imputation                               │
│  Libellé : "Imputation acompte {ref} sur facture {num}"   │
│                                                             │
│  ┌──────────────────────┐    ┌──────────────────────┐    │
│  │      DÉBIT           │    │      CRÉDIT          │    │
│  └──────────────────────┘    └──────────────────────┘    │
│           │                          │                     │
│           ├─> 419xxx                ├─> 411xxx           │
│           │   (Clients               │   (Clients)        │
│           │    créditeurs)           │                     │
│           │                          │                     │
│           │   Diminue le passif      │   Augmente la      │
│           │   (acompte utilisé)      │   créance client   │
│           │                          │                     │
│           └─> Montant imputé        └─> Montant imputé  │
│                                                             │
└─────────────────────────────────────────────────────────────┘
```

### **Schéma 4 : Imputation Acompte Fournisseur**

```
┌─────────────────────────────────────────────────────────────┐
│    ÉCRITURE COMPTABLE - IMPUTATION ACOMPTE FOURNISSEUR     │
├─────────────────────────────────────────────────────────────┤
│                                                             │
│  Journal : OD (Opérations Diverses)                        │
│  Date    : Date d'imputation                               │
│  Libellé : "Imputation acompte {ref} sur facture {num}"   │
│                                                             │
│  ┌──────────────────────┐    ┌──────────────────────┐    │
│  │      DÉBIT           │    │      CRÉDIT          │    │
│  └──────────────────────┘    └──────────────────────┘    │
│           │                          │                     │
│           ├─> 401xxx                ├─> 409xxx           │
│           │   (Fournisseurs)         │   (Fournisseurs    │
│           │                          │    débiteurs)      │
│           │                          │                     │
│           │   Augmente la dette      │   Diminue l'actif  │
│           │   fournisseur             │   (acompte utilisé)│
│           │                          │                     │
│           └─> Montant imputé        └─> Montant imputé  │
│                                                             │
└─────────────────────────────────────────────────────────────┘
```

---

## 🔍 Logique de Détermination de l'Origine

### **Origine d'un Acompte**

Un acompte est **TOUJOURS** lié à une facture :

1. **Facture** : Acompte lié à une facture (`facture_id` est obligatoire)
   - Soit facture proforma (type `proforma`) → Acompte
   - Soit facture validée (type `facture`) → Avance

**Note :** L'origine "commande" n'est plus utilisée. Tous les acomptes et avances sont maintenant obligatoirement liés aux factures. Le champ `facture_id` est NOT NULL.

### **Détermination de l'Origine (Frontend)**

```typescript
function getAcompteOrigine(acompte: any): 'facture' {
  // facture_id est toujours présent (NOT NULL)
  return 'facture'
}
```

### **Label d'Origine**

```typescript
function getOrigineLabel(acompte: any): string {
  if (acompte.facture_id) {
    return acompte.facture?.numero_facture || 
           acompte.facture?.code || 
           `Facture #${acompte.facture_id}`
  }
  return 'Autonome'
}
```

---

## 🎨 Interface Utilisateur

### **Pages Frontend**

#### **1. Page Liste des Acomptes**
**Route :** `/comptabilite/acomptes`

**Filtres disponibles :**
- Type : Client / Fournisseur / Tous
- Origine : Sur facture / Autonome / Toutes
- Statut : Disponible / Imputé partiellement / Imputé totalement / Tous
- Recherche : Par référence ou nom de tiers

**Actions :**
- Créer un nouvel acompte
- Imputer un acompte sur une facture
- Voir les détails d'un acompte

#### **2. Page Show Facture**
**Routes :**
- `/comptabilite/clients/factures/[id]/show`
- `/comptabilite/fournisseurs/factures/[id]/show`

**Boutons conditionnels :**
- Si `facture.type === 'proforma'` → Bouton "Créer une avance" (orange)
- Si `facture.type === 'facture'` → Bouton "Créer un acompte" (indigo)

**Modal de création :**
- Facture pré-remplie (non modifiable)
- Type de montant (fixe/pourcentage)
- Calcul automatique du montant
- Validation en temps réel

### **Composants Vue**

#### **1. AcompteCreateFromFactureModal**
**Fichier :** `app/comptabilite/components/AcompteCreateFromFactureModal.vue`

**Props :**
- `modelValue` : boolean (ouverture/fermeture)
- `facture` : Facture | null

**Événements :**
- `@update:modelValue` : Mise à jour de l'état d'ouverture
- `@created` : Émis après création réussie

**Fonctionnalités :**
- Affichage des informations de la facture (numéro, type, tiers, montant)
- Sélection type de montant (fixe/pourcentage)
- Calcul automatique du montant pour pourcentage
- Affichage du montant restant après acompte
- Validation des montants (max facture, max 100% pour pourcentage)

#### **2. AcompteImputationModal**
**Fichier :** `app/comptabilite/components/AcompteImputationModal.vue`

**Props :**
- `modelValue` : boolean
- `acompte` : Acompte | null
- `facture` : Facture | null (optionnel, peut être sélectionnée dans le modal)

**Événements :**
- `@update:modelValue`
- `@imputed` : Émis après imputation réussie

---

## 🔐 Validations et Règles Métier

### **Validation Création Acompte**

1. **Tiers requis** : `tiers_id` doit exister et correspondre au type (client/fournisseur)
2. **Facture (OBLIGATOIRE)** :
   - La facture doit exister (`facture_id` est NOT NULL)
   - Le `tiers_id` de la facture doit correspondre au `tiers_id` de l'acompte
   - Le type de facture doit correspondre au `type_paiement` :
     - `acompte` → `facture.type === 'proforma'`
     - `avance` → `facture.type === 'facture'`
   - Le tiers de la facture doit correspondre au type d'acompte (client/fournisseur)
3. **Montant** :
   - Si type fixe : `montant > 0` et `montant ≤ montant_facture` (si facture liée)
   - Si type pourcentage : `0 < pourcentage ≤ 100` et `montant_reference > 0`
4. **Moyen de paiement** :
   - Doit exister
   - Doit avoir un `journal_id` configuré (ou `journal_id` fourni explicitement)
5. **Date de paiement** : Doit être une date valide

### **Validation Imputation**

1. **Acompte** :
   - Doit exister
   - Doit être de type `acompte` ou `avance`
   - Doit avoir un `montant_restant > 0`
2. **Facture** :
   - Doit exister
   - Doit avoir un `montant_restant > 0`
3. **Correspondance** :
   - `acompte.tiers_id === facture.tiers_id`
   - Type correspondant (client/fournisseur)
4. **Unicité** : Pas d'imputation existante pour ce couple (acompte, facture)
5. **Montant** :
   - `montant_impute > 0`
   - `montant_impute ≤ montant_restant_acompte`
   - `montant_impute ≤ montant_restant_facture`

---

## 📈 Exemples d'Utilisation

### **Exemple 1 : Création d'un Acompte Client (Montant Fixe)**

**Contexte :** Facture client proforma de 100 000 FCFA, client paie 30 000 FCFA d'acompte

**Note :** Lors de la création de l'acompte, la facture est automatiquement mise à jour pour refléter le paiement reçu.

**Requête :**
```http
POST /api/v1/comptabilite/acomptes/client
Content-Type: application/json

{
  "entreprise_id": 1,
  "tiers_id": 5,
  "facture_id": 25,
  "type_paiement": "acompte",
  "type_montant": "fixe",
  "montant": 30000.00,
  "date_paiement": "2025-12-22",
  "moyen_paiement_id": 2,
  "notes": "Acompte 30% sur proforma PRO-2025-0025"
}
```

**Écriture Comptable Générée :**
```
Journal : BQ (Banque)
Date    : 2025-12-22
Libellé : "Acompte reçu - Client ASNEC-IT"

DÉBIT  512xxx (Banque)          30 000 FCFA
CRÉDIT 419xxx (Clients créditeurs) 30 000 FCFA
```

**Résultat :**
- Acompte créé avec `ref = "ACC-CLI-2025-0001"`
- `montant = 30 000`
- `montant_impute = 0`
- `montant_restant = 30 000`
- `etat = 'actif'` (acompte disponible)
- **Facture mise à jour automatiquement** :
  - `montant_paye = 30 000` (augmenté de 30 000)
  - `montant_restant = 70 000` (100 000 - 30 000)
  - `etat_paiement = 'partiel'` (car montant_paye > 0 et montant_restant > 0)

### **Exemple 2 : Création d'une Avance Fournisseur (Pourcentage)**

**Contexte :** Facture validée fournisseur de 200 000 FCFA, paiement de 50% en avance

**Requête :**
```http
POST /api/v1/comptabilite/acomptes/fournisseur
Content-Type: application/json

{
  "entreprise_id": 1,
  "tiers_id": 8,
  "facture_id": 30,
  "type_paiement": "avance",
  "type_montant": "pourcentage",
  "pourcentage": 50.00,
  "montant_reference": 200000.00,
  "date_paiement": "2025-12-22",
  "moyen_paiement_id": 3,
  "notes": "Avance 50% sur facture FAC-2025-0030"
}
```

**Calcul :**
```
montant = (200000 * 50) / 100 = 100000 FCFA
```

**Écriture Comptable Générée :**
```
Journal : BQ (Banque)
Date    : 2025-12-22
Libellé : "Acompte versé - Fournisseur ABC Corp"

DÉBIT  409xxx (Fournisseurs débiteurs) 100 000 FCFA
CRÉDIT 512xxx (Banque)                 100 000 FCFA
```

### **Exemple 3 : Imputation d'un Acompte**

**Contexte :** Acompte de 30 000 FCFA disponible, imputation de 25 000 FCFA sur une facture

**Requête :**
```http
POST /api/v1/comptabilite/acomptes/imputer
Content-Type: application/json

{
  "acompte_id": 19,
  "facture_id": 35,
  "montant_a_imputer": 25000.00
}
```

**Écriture Comptable d'Imputation :**
```
Journal : OD (Opérations Diverses)
Date    : 2025-12-23
Libellé : "Imputation acompte ACC-CLI-2025-0001 sur facture FAC-2025-0035"

DÉBIT  419xxx (Clients créditeurs) 25 000 FCFA
CRÉDIT 411xxx (Clients)            25 000 FCFA
```

**Résultat :**
- Acompte mis à jour :
  - `montant_impute = 25 000`
  - `montant_restant = 5 000`
  - `etat = 'partiel'` (car montant_impute > 0 et montant_restant > 0.01)
- Facture cible mise à jour :
  - `montant_paye += 25 000`
  - `montant_restant` recalculé
  - `etat_paiement` mis à jour selon le nouveau solde ('partiel' ou 'paye')

---

## 🔄 Intégration avec le Système de Factures

### **Lien Facture → Acompte**

Lorsqu'une commande est validée :
1. Une facture de type `proforma` est créée automatiquement avec `commande_id`
2. Cette facture peut recevoir des **acomptes** (type_paiement = 'acompte')
   - **À la création de l'acompte** : La facture est automatiquement mise à jour :
     - `montant_paye` += montant de l'acompte
     - `montant_restant` = montant_ttc - montant_paye
     - `etat_paiement` = 'partiel' ou 'paye' selon le montant
3. Lorsque la facture proforma est convertie en facture (`type = 'facture'`), elle peut recevoir des **avances** (type_paiement = 'avance')
   - **À la création de l'avance** : La facture est automatiquement mise à jour de la même manière

### **Workflow Complet**

```
1. COMMANDE CRÉÉE
   └─> Statut : BROUILLON

2. COMMANDE VALIDÉE
   └─> Facture proforma créée automatiquement
   └─> facture.type = 'proforma'
   └─> facture.commande_id = {commande_id}

3. ACOMPTE (optionnel)
   └─> Création depuis facture proforma
   └─> type_paiement = 'acompte'
   └─> facture_id = {facture_proforma_id}
   └─> **Facture automatiquement mise à jour** :
       • montant_paye += montant acompte
       • montant_restant recalculé
       • etat_paiement mis à jour

4. FACTURE VALIDÉE
   └─> facture.type = 'facture'
   └─> facture.etat_validation_interne = 'valide_par_hierarchie'

5. AVANCE (optionnel)
   └─> Création depuis facture validée
   └─> type_paiement = 'avance'
   └─> facture_id = {facture_id}
   └─> **Facture automatiquement mise à jour** :
       • montant_paye += montant avance
       • montant_restant recalculé
       • etat_paiement mis à jour

6. IMPUTATION (optionnel)
   └─> Acompte peut être imputé sur une autre facture (même tiers)
   └─> Permet de transférer un acompte d'une facture A vers une facture B
   └─> Facture B mise à jour avec le montant imputé
```

---

## 🛠️ Configuration Requise

### **Prérequis**

1. **Moyen de Paiement** : Doit avoir un `journal_id` configuré
2. **Journal Comptable** : Doit avoir un `compte_tresorerie_id` configuré
3. **Plan Comptable** : Comptes suivants doivent exister :
   - `419xxx` : Clients créditeurs
   - `409xxx` : Fournisseurs débiteurs
   - `411xxx` : Clients (ou compte spécifique du tiers)
   - `401xxx` : Fournisseurs (ou compte spécifique du tiers)
   - `512xxx` : Banque (ou compte trésorerie du journal)
   - `531xxx` : Caisse (ou compte trésorerie du journal)

### **Journal OD**

Un journal de type "Opérations Diverses" (OD) doit être configuré pour les écritures d'imputation.

---

## 📝 Notes Importantes

1. **Journal ID** : Le `journal_id` est automatiquement récupéré depuis le moyen de paiement. Si le moyen de paiement n'a pas de `journal_id`, une erreur explicite est retournée.

2. **Montant de Référence** : Pour les acomptes créés depuis une facture, le `montant_reference` est automatiquement le montant TTC de la facture.

3. **Imputation Multiple** : Un acompte peut être imputé sur plusieurs factures différentes, mais une seule fois par facture.

4. **Annulation d'Imputation** : L'annulation d'une imputation remet à jour les montants de l'acompte et de la facture, et supprime l'écriture comptable d'imputation.

5. **Origine** : Tous les acomptes et avances sont **OBLIGATOIREMENT** liés aux factures (`facture_id` NOT NULL). L'origine "commande" n'est plus utilisée.

---

## 🔍 Dépannage

### **Erreur : "journal_id requis"**

**Cause :** Le moyen de paiement n'a pas de `journal_id` configuré.

**Solution :** 
1. Aller dans la configuration des moyens de paiement
2. Sélectionner un journal comptable pour le moyen de paiement utilisé
3. OU fournir explicitement un `journal_id` dans la requête

### **Erreur : "Le moyen de paiement 'X' n'a pas de journal comptable configuré"**

**Cause :** Le moyen de paiement sélectionné n'a pas de journal associé.

**Solution :** Configurer un journal sur le moyen de paiement dans les paramètres.

### **Erreur : "Une avance doit être liée à une facture de type 'proforma'"**

**Cause :** Tentative de créer une avance sur une facture validée.

**Solution :** Utiliser "Créer un acompte" pour les factures validées, "Créer une avance" pour les proformas.

---

## 📚 Références

- **Service :** `AcompteService.php`
- **Controller :** `AcompteController.php`
- **Modèle Acompte :** `Paiement` (avec `type_paiement = 'acompte'` ou `'avance'`)
- **Modèle Imputation :** `AcompteImputation.php`
- **Routes API :** `/api/v1/comptabilite/acomptes/*`
- **Page Frontend :** `/comptabilite/acomptes`
- **Composants :** 
  - `AcompteCreateFromFactureModal.vue`
  - `AcompteImputationModal.vue`

---

**Dernière mise à jour :** 2025-12-22
