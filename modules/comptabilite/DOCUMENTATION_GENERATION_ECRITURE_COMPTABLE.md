# Documentation - Génération Automatique des Écritures Comptables

## 📋 Vue d'Ensemble

Le système génère automatiquement une écriture comptable lors de la **validation interne** d'une **facture** (fournisseur ou client). Cette fonctionnalité garantit la traçabilité comptable complète et conforme aux normes comptables.

---

## 🎯 Objectif

Lorsqu'une facture est validée par la hiérarchie, le système :

**Pour les FACTURES FOURNISSEURS (Achats) :**
1. ✅ Crée automatiquement une écriture comptable dans le journal "AC" (Achats)
2. ✅ Génère toutes les lignes d'écriture nécessaires (Fournisseur en CRÉDIT, Charges en DÉBIT, Taxes en DÉBIT)
3. ✅ Vérifie l'équilibre comptable (Débit = Crédit)
4. ✅ Bloque la validation si un compte comptable est manquant

**Pour les FACTURES CLIENTS (Ventes) :**
1. ✅ Crée automatiquement une écriture comptable dans le journal "VE" (Ventes)
2. ✅ Génère toutes les lignes d'écriture nécessaires (Client en DÉBIT, Produits en CRÉDIT, Taxes en CRÉDIT)
3. ✅ Vérifie l'équilibre comptable (Débit = Crédit)
4. ✅ Bloque la validation si un compte comptable est manquant

**Commun aux deux :**
5. ✅ Enregistre l'historique avec référence à l'écriture créée

### **Schéma Visuel - Logique Comptable**

```
┌─────────────────────────────────────────────────────────────────────┐
│                    LOGIQUE COMPTABLE                                │
└─────────────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────────────┐
│  FACTURE FOURNISSEUR (ACHAT)                                        │
├─────────────────────────────────────────────────────────────────────┤
│                                                                     │
│  ┌──────────────────────┐              ┌──────────────────────┐   │
│  │      DÉBIT           │              │      CRÉDIT          │   │
│  │  (Actif augmente)    │              │  (Passif augmente)   │   │
│  └──────────────────────┘              └──────────────────────┘   │
│           │                                    │                    │
│           ├─> Charges HT                       ├─> Fournisseur     │
│           │   (Comptes 6xxx)                  │   (Compte 401xxx) │
│           │                                    │                    │
│           └─> Taxes récupérables               │                    │
│               (TVA, CA, etc.)                  │                    │
│               (Comptes 445xxx)                 │                    │
│                                                                     │
│  Logique :                                                          │
│  • Fournisseur en CRÉDIT = Dette envers lui (passif)              │
│  • Charges en DÉBIT = Augmentation des charges (actif)             │
│  • Taxes en DÉBIT = Créances sur l'État (actif)                    │
│                                                                     │
└─────────────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────────────┐
│  FACTURE CLIENT (VENTE)                                             │
├─────────────────────────────────────────────────────────────────────┤
│                                                                     │
│  ┌──────────────────────┐              ┌──────────────────────┐   │
│  │      DÉBIT           │              │      CRÉDIT          │   │
│  │  (Actif augmente)    │              │  (Produit augmente)   │   │
│  └──────────────────────┘              └──────────────────────┘   │
│           │                                    │                    │
│           ├─> Client                          ├─> Ventes HT        │
│           │   (Compte 411xxx)                 │   (Comptes 7xxx)  │
│           │                                    │                    │
│           │                                    └─> Taxes collectées │
│           │                                        (TVA, CA, etc.)  │
│           │                                        (Comptes 445xxx) │
│           │                                                         │
│  Logique :                                                          │
│  • Client en DÉBIT = Créance sur lui (actif)                       │
│  • Ventes en CRÉDIT = Augmentation des produits (revenus)          │
│  • Taxes en CRÉDIT = Dette envers l'État (passif)                  │
│                                                                     │
└─────────────────────────────────────────────────────────────────────┘
```

---

## 🔧 Architecture Technique

### **Service Principal**

**Fichier:** `src/App/Services/Facture/FactureEcritureComptableService.php`

**Méthode principale:**
```php
public function genererEcritureComptable(Facture $facture): EcritureComptable
```

**Responsabilités:**
- Vérification de la facture (type, tiers, dates, numéro)
- Détection automatique du type (achat ou vente selon le tiers)
- Résolution des comptes comptables selon la hiérarchie
- Récupération du journal comptable approprié ("AC" pour achats, "VE" pour ventes)
- Détermination de l'exercice comptable
- Création de l'écriture comptable avec la logique appropriée
- Création de toutes les lignes d'écriture (débit/crédit selon achat/vente)
- Vérification de l'équilibre

### **Intégration dans le Workflow**

**Fichier:** `src/App/Services/Facture/FactureEtatService.php`

**Méthode:** `validateInterne()`

**Flux:**
```php
1. Vérifier que le document est en brouillon
2. Mettre à jour l'état de validation
3. Si facture (fournisseur ou client):
   └─> Appeler FactureEcritureComptableService::genererEcritureComptable()
   └─> Le service détecte automatiquement le type et applique la bonne logique
4. Logger dans l'historique
```

---

## 📊 Structure de l'Écriture Générée

### **Écriture Comptable**

| Champ | Source | Description |
|-------|--------|-------------|
| `identifiant` | Généré | Format: `EC-YYYY-NNNNNN` (ex: EC-2024-000001) |
| `numero` | `facture->numero_facture` | Numéro de la facture (pour traçabilité) |
| `entreprise_id` | `tiers->entreprise_id` ou entreprise principale | Entreprise propriétaire |
| `journal_id` | Journal "AC" ou "VE" | Journal des Achats (AC) ou Ventes (VE) selon le type |
| `exercice_id` | Déterminé depuis `date_facture` | Exercice comptable |
| `facture_id` | `facture->id` | Référence à la facture |
| `tiers_id` | `facture->tiers_id` | Tiers associé (client ou fournisseur) |
| `type_ecriture` | `'facture'` | Type d'écriture : facture (fixe pour les écritures générées depuis une facture) |
| `numero_piece` | `facture->numero_facture` | Numéro de pièce justificative |
| `date_comptable` | `facture->date_facture` | Date comptable |
| `date_piece` | `facture->date_facture` | Date de la pièce |
| `libelle` | Généré | "Facture {tiers} - {numero_facture}" |
| `statut` | `'validee'` | Écriture déjà validée |
| `piece_justificative` | `facture->numero_facture` | Référence pièce |
| `type_piece` | `'facture_fournisseur'` ou `'facture_client'` | Type de document |
| `montant_lettre` | `0` | Montant lettré (initialisé à 0, sera mis à jour lors du lettrage) |
| `montant_non_lettre` | Calculé | Montant non lettré : `total_debit` (facture client) ou `total_credit` (facture fournisseur) |
| `statut_lettrage` | `'non_lettre'` | Statut de lettrage initial : non_lettre (sera mis à jour lors du lettrage) |
| `date_lettrage` | `null` | Date de lettrage (null au départ, sera remplie lors du lettrage) |

### **Schéma Visuel - Structure des Données**

```
┌─────────────────────────────────────────────────────────────────────┐
│                    FACTURE                                          │
│  ┌──────────────────────────────────────────────────────────────┐   │
│  │ • numero_facture                                             │   │
│  │ • date_facture                                               │   │
│  │ • tiers_id → Tiers (FOURNISSEUR ou CLIENT)                   │   │
│  │ • facture_prestations → [Prestation 1, Prestation 2, ...]    │   │
│  │   └─> Chaque prestation a des taxes                          │   │
│  └──────────────────────────────────────────────────────────────┘   │
└─────────────────────────────────────────────────────────────────────┘
                              │
                              │ génère
                              ▼
┌─────────────────────────────────────────────────────────────────────┐
│              ÉCRITURE COMPTABLE                                    │
│  ┌──────────────────────────────────────────────────────────────┐  │
│  │ • identifiant: EC-YYYY-NNNNNN                               │  │
│  │ • numero: numero_facture                                    │  │
│  │ • journal_id: "AC" ou "VE"                                  │  │
│  │ • facture_id: ID de la facture                              │  │
│  │ • tiers_id: ID du tiers                                      │  │
│  │ • type_ecriture: 'facture'                                  │  │
│  │ • montant_lettre: 0                                          │  │
│  │ • montant_non_lettre: calculé                               │  │
│  │ • statut_lettrage: 'non_lettre'                              │  │
│  └──────────────────────────────────────────────────────────────┘  │
│                              │                                       │
│                              │ contient                              │
│                              ▼                                       │
│  ┌──────────────────────────────────────────────────────────────┐  │
│  │         LIGNES D'ÉCRITURE COMPTABLE                          │  │
│  │  ┌────────────────────────────────────────────────────────┐  │  │
│  │  │ Ligne 1: Tiers (Débit ou Crédit selon type)            │  │  │
│  │  │ Ligne 2-N: Charges/Ventes (Débit ou Crédit)           │  │  │
│  │  │ Ligne Taxes: Taxes (Débit ou Crédit)                  │  │  │
│  │  └────────────────────────────────────────────────────────┘  │  │
│  └──────────────────────────────────────────────────────────────┘  │
└─────────────────────────────────────────────────────────────────────┘
```

### **Lignes d'Écriture**

### **Schéma Visuel - Structure d'une Écriture Comptable**

```
┌─────────────────────────────────────────────────────────────────────┐
│                    ÉCRITURE COMPTABLE                               │
│  Identifiant: EC-2024-000001                                        │
│  Journal: AC (Achats) / VE (Ventes)                                 │
│  Date: 2024-12-19                                                   │
│  Statut: validée                                                    │
└─────────────────────────────────────────────────────────────────────┘
                              │
                              │
        ┌─────────────────────┴─────────────────────┐
        │                                             │
        ▼                                             ▼
┌───────────────────────┐              ┌───────────────────────┐
│   LIGNES DÉBIT        │              │   LIGNES CRÉDIT       │
│   (Actif / Charges)   │              │   (Passif / Produits) │
└───────────────────────┘              └───────────────────────┘
        │                                             │
        │                                             │
        ├─> Ligne 1: Charges HT                       ├─> Ligne 1: Tiers
        ├─> Ligne 2: Charges HT                       │   (Fournisseur/Crédit
        ├─> ...                                        │    ou Client/Débit)
        └─> Ligne N: Taxes                            │
            (TVA, CA, etc.)                           │
                                                       │
                                                       ├─> Ligne 2: Ventes HT
                                                       ├─> Ligne 3: Ventes HT
                                                       ├─> ...
                                                       └─> Ligne N: Taxes
                                                           (TVA, CA, etc.)
                              │
                              ▼
                    ┌──────────────────┐
                    │  ÉQUILIBRE        │
                    │  Débit = Crédit   │
                    └──────────────────┘
```

## 📊 FACTURES FOURNISSEURS (Achats)

#### **LIGNE 1 - CRÉDIT (Fournisseur)**
```
Compte ID: tiers.compte_fournisseur_id OU entreprise.compte_fournisseur_par_defaut_id
Numéro Compte: code du plan_comptable (ex: "401", "401200")
Débit: 0
Crédit: Charges HT + Taxes comptabilisées (calculé, pas facture.montant_ttc)
Libellé: "{raison_sociale} - Facture {numero_facture}"
```

**Note importante :** Le crédit est calculé comme la somme des charges HT et des taxes comptabilisées, et non pas directement depuis `facture.montant_ttc`. Cela permet d'équilibrer l'écriture même si la facture contient d'autres taxes non comptabilisées (ex: CA, IS, etc.).

**Logique d'achat :** Le fournisseur est crédité car c'est une dette envers lui.

#### **LIGNES 2-N - DÉBIT (Charges groupées par compte)**
```
Compte ID: categorie_prestation.compte_plan_comptable_achat_id
            └─> Si vide → entreprise.compte_achat_par_defaut_id
Numéro Compte: code du plan_comptable (ex: "607", "606500")
Débit: Somme des (facture_prestation.montant_prestation × quantity) pour toutes les prestations avec le même compte
Crédit: 0
Libellé: "Achats" (générique, regroupé)
```

**Note :** 
- Les prestations sont **regroupées par compte comptable** (même compte = une seule ligne)
- Le montant HT est la somme de toutes les prestations ayant le même compte
- Le montant HT est calculé comme `montant_prestation × quantity` (pas depuis `montant_ht` qui peut être vide)
- Si la catégorie n'a pas de compte défini, le compte par défaut de l'entreprise est utilisé
- **Comportement Odoo/Sage** : Une seule ligne par compte unique, même si plusieurs prestations utilisent ce compte

#### **LIGNES TAXES - DÉBIT (Taxes groupées par taxe + compte)**
```
Filtre: 
  - taxe.est_comptabilisable = true (sinon ignorée)
  - Si taxe enfant → vérifie aussi que taxe parente.est_comptabilisable = true
Compte ID: 
  - TOUTES les taxes récupérables (TVA, CA, etc.) → taxe.compte_deduction_id
  - Logique : En achat, toutes les taxes récupérables sont des créances sur l'État → elles vont en DÉBIT
  └─> Si vide → entreprise.compte_tva_deductible_par_defaut_id (pour TVA uniquement) ou compte_deduction_id du parent (pour enfants)
Numéro Compte: code du plan_comptable (ex: "44566", "4451", "4452")
Débit: Somme des facture_taxe.montant_taxe pour toutes les occurrences de la même taxe avec le même compte
Crédit: 0
Libellé: "{nom_taxe} ({code_taxe})" (simplifié, sans "TVA" par défaut)
Taxe ID: taxe.id
```

**Logique d'achat :** Les taxes récupérables (TVA déductible, centimes additionnels, etc.) sont débitées car elles augmentent l'actif de l'entreprise (créances sur l'État).

**Note :** 
- **Toutes les taxes** sont prises en compte (pas seulement TVA), si `est_comptabilisable = true`
- Pour les **achats** : **TOUTES les taxes récupérables** (TVA, CA, etc.) utilisent `compte_deduction_id`
- Les taxes sont **regroupées par taxe_id + compte_id** (même taxe + même compte = une seule ligne)
- Le montant est la somme de toutes les occurrences de cette taxe sur toutes les prestations
- **Comportement Odoo/Sage** : Une seule ligne par taxe unique, même si elle apparaît sur plusieurs prestations
- Si une taxe parente a `est_comptabilisable = false`, toutes ses taxes enfants sont aussi ignorées
- Les taxes enfants utilisent le compte de leur parent si elles n'ont pas de compte défini
- Format du libellé simplifié : `{nom_taxe} ({code_taxe})` (ex: "TVA (TVA-18)" au lieu de "TVA TVA 18.00%")

---

## 📊 FACTURES CLIENTS (Ventes)

#### **LIGNE 1 - DÉBIT (Client)**
```
Compte ID: tiers.compte_client_id OU entreprise.compte_client_par_defaut_id
Numéro Compte: code du plan_comptable (ex: "411", "411200")
Débit: Produits HT + Taxes comptabilisées (calculé, pas facture.montant_ttc)
Crédit: 0
Libellé: "{raison_sociale} - Facture {numero_facture}"
```

**Note importante :** Le débit est calculé comme la somme des produits HT et des taxes comptabilisées, et non pas directement depuis `facture.montant_ttc`. Cela permet d'équilibrer l'écriture même si la facture contient d'autres taxes non comptabilisées.

**Logique de vente :** Le client est débité car c'est une créance (actif).

#### **LIGNES 2-N - CRÉDIT (Produits/Ventes groupées par compte)**
```
Compte ID: categorie_prestation.compte_plan_comptable_vente_id
            └─> Si vide → entreprise.compte_vente_par_defaut_id
Numéro Compte: code du plan_comptable (ex: "707", "706500")
Débit: 0
Crédit: Somme des (facture_prestation.montant_prestation × quantity) pour toutes les prestations avec le même compte
Libellé: "Ventes" (générique, regroupé)
```

**Note :** 
- Les prestations sont **regroupées par compte comptable** (même compte = une seule ligne)
- Le montant HT est la somme de toutes les prestations ayant le même compte
- Le montant HT est calculé comme `montant_prestation × quantity`
- Si la catégorie n'a pas de compte défini, le compte par défaut de l'entreprise est utilisé
- **Comportement Odoo/Sage** : Une seule ligne par compte unique, même si plusieurs prestations utilisent ce compte

#### **LIGNES TAXES - CRÉDIT (Taxes groupées par taxe + compte)**
```
Filtre: 
  - taxe.est_comptabilisable = true (sinon ignorée)
  - Si taxe enfant → vérifie aussi que taxe parente.est_comptabilisable = true
Compte ID: 
  - Pour toutes les taxes (y compris TVA) → taxe.compte_collecte_id
  └─> Si vide → entreprise.compte_tva_collectee_par_defaut_id (pour TVA uniquement)
Numéro Compte: code du plan_comptable (ex: "44571", "4451")
Débit: 0
Crédit: Somme des facture_taxe.montant_taxe pour toutes les occurrences de la même taxe avec le même compte
Libellé: "{nom_taxe} ({code_taxe})" (simplifié, sans "TVA" par défaut)
Taxe ID: taxe.id
```

**Logique de vente :** Les taxes collectées (TVA collectée, centimes additionnels, etc.) sont créditées car elles représentent une dette envers l'État.

**Note :** 
- **Toutes les taxes** sont prises en compte (pas seulement TVA), si `est_comptabilisable = true`
- Pour les **ventes** : Toutes les taxes utilisent `compte_collecte_id` (TVA collectée, etc.)
- Les taxes sont **regroupées par taxe_id + compte_id** (même taxe + même compte = une seule ligne)
- Le montant est la somme de toutes les occurrences de cette taxe sur toutes les prestations
- **Comportement Odoo/Sage** : Une seule ligne par taxe unique, même si elle apparaît sur plusieurs prestations
- Si une taxe parente a `est_comptabilisable = false`, toutes ses taxes enfants sont aussi ignorées
- Les taxes enfants utilisent le compte de leur parent si elles n'ont pas de compte défini
- Format du libellé simplifié : `{nom_taxe} ({code_taxe})` (ex: "TVA (TVA-18)")

---

## 🔍 Hiérarchie de Résolution des Comptes

### **Schéma Visuel - Hiérarchie de Résolution**

```
┌─────────────────────────────────────────────────────────────────────┐
│              HIÉRARCHIE DE RÉSOLUTION DES COMPTES                   │
└─────────────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────────────┐
│  COMPTE FOURNISSEUR / CLIENT                                       │
└─────────────────────────────────────────────────────────────────────┘
         │
         ├─> 1️⃣ tiers.compte_fournisseur_id
         │   └─> ✅ Utilisé si défini
         │
         ├─> 2️⃣ entreprise.compte_fournisseur_par_defaut_id
         │   └─> ✅ Utilisé si tiers n'a pas de compte
         │
         └─> 3️⃣ ❌ ERREUR si aucun compte trouvé

┌─────────────────────────────────────────────────────────────────────┐
│  COMPTE CHARGE / VENTE (par prestation)                            │
└─────────────────────────────────────────────────────────────────────┘
         │
         ├─> 1️⃣ categorie_prestation.compte_plan_comptable_achat_id
         │   │   (ou compte_plan_comptable_vente_id pour ventes)
         │   └─> ✅ Utilisé si défini
         │
         ├─> 2️⃣ entreprise.compte_achat_par_defaut_id
         │   │   (ou compte_vente_par_defaut_id pour ventes)
         │   └─> ✅ Utilisé si catégorie n'a pas de compte
         │
         └─> 3️⃣ ❌ ERREUR si aucun compte trouvé

┌─────────────────────────────────────────────────────────────────────┐
│  COMPTE TAXES                                                       │
└─────────────────────────────────────────────────────────────────────┘
         │
         ├─> ACHAT (toutes taxes récupérables)
         │   │
         │   ├─> 1️⃣ taxe.compte_deduction_id
         │   │   └─> ✅ Utilisé si défini
         │   │
         │   ├─> 2️⃣ taxe_parente.compte_deduction_id (si taxe enfant)
         │   │   └─> ✅ Utilisé si taxe enfant sans compte
         │   │
         │   ├─> 3️⃣ entreprise.compte_tva_deductible_par_defaut_id
         │   │   └─> ✅ Utilisé si TVA et pas de compte sur taxe
         │   │
         │   └─> 4️⃣ ❌ ERREUR si aucun compte trouvé
         │
         └─> VENTE (toutes taxes)
             │
             ├─> 1️⃣ taxe.compte_collecte_id
             │   └─> ✅ Utilisé si défini
             │
             ├─> 2️⃣ taxe_parente.compte_collecte_id (si taxe enfant)
             │   └─> ✅ Utilisé si taxe enfant sans compte
             │
             ├─> 3️⃣ entreprise.compte_tva_collectee_par_defaut_id
             │   └─> ✅ Utilisé si TVA et pas de compte sur taxe
             │
             └─> 4️⃣ ⚠️ IGNORÉE si aucun compte trouvé (non-TVA)
```

### **FACTURES FOURNISSEURS (Achats)**

### **1. Compte Fournisseur**

**Ordre de priorité :**
```
1. tiers.compte_fournisseur_id
   └─> Si défini → ✅ Utilise ce compte
   
2. entreprise.compte_fournisseur_par_defaut_id
   └─> Si défini → ✅ Utilise ce compte
   
3. Sinon → ❌ ERREUR (bloque la validation)
```

**Message d'erreur :**
```
"Le compte fournisseur n'est pas défini. 
Veuillez configurer le compte fournisseur sur le tiers '{nom}' 
ou définir un compte fournisseur par défaut sur l'entreprise '{nom}'."
```

### **2. Compte Charge (par prestation)**

**Ordre de priorité :**
```
1. categorie_prestation.compte_plan_comptable_achat_id
   └─> Si défini → ✅ Utilise ce compte
   
2. entreprise.compte_achat_par_defaut_id
   └─> Si vide sur la catégorie → ✅ Utilise le compte par défaut de l'entreprise
   
3. Sinon → ❌ ERREUR (bloque la validation)
```

**Logique :**
- Pour chaque prestation, le compte est résolu depuis sa catégorie
- Si la catégorie n'a pas de compte défini (`compte_plan_comptable_achat_id` est vide), on utilise le compte par défaut de l'entreprise
- Une ligne d'écriture est créée pour chaque prestation avec son compte spécifique

**Message d'erreur :**
```
"Le compte d'achat n'est pas défini pour la catégorie '{nom}'. 
Veuillez configurer le compte d'achat sur la catégorie de prestation 
ou définir un compte d'achat par défaut sur l'entreprise."
```

### **FACTURES CLIENTS (Ventes)**

### **1. Compte Client**

**Ordre de priorité :**
```
1. tiers.compte_client_id
   └─> Si défini → ✅ Utilise ce compte
   
2. entreprise.compte_client_par_defaut_id
   └─> Si défini → ✅ Utilise ce compte
   
3. Sinon → ❌ ERREUR (bloque la validation)
```

**Message d'erreur :**
```
"Le compte client n'est pas défini. 
Veuillez configurer le compte client sur le tiers '{nom}' 
ou définir un compte client par défaut sur l'entreprise '{nom}'."
```

### **2. Compte Vente (par prestation)**

**Ordre de priorité :**
```
1. categorie_prestation.compte_plan_comptable_vente_id
   └─> Si défini → ✅ Utilise ce compte
   
2. entreprise.compte_vente_par_defaut_id
   └─> Si vide sur la catégorie → ✅ Utilise le compte par défaut de l'entreprise
   
3. Sinon → ❌ ERREUR (bloque la validation)
```

**Logique :**
- Pour chaque prestation, le compte est résolu depuis sa catégorie
- Si la catégorie n'a pas de compte défini (`compte_plan_comptable_vente_id` est vide), on utilise le compte par défaut de l'entreprise
- Les prestations avec le même compte sont regroupées en une seule ligne

**Message d'erreur :**
```
"Le compte de vente n'est pas défini pour la catégorie '{nom}'. 
Veuillez configurer le compte de vente sur la catégorie de prestation 
ou définir un compte de vente par défaut sur l'entreprise."
```

### **3. Compte Taxes (par taxe, toutes taxes confondues)**

**Pour les VENTES :**

**Filtre préalable :**
```
✅ taxe.est_comptabilisable = true (sinon ignorée)
✅ Si taxe enfant → vérifie aussi que taxe parente.est_comptabilisable = true
   └─> Si parent non comptabilisable → ignore aussi les enfants
```

**Détermination du type de compte pour ACHAT :**
```
TOUTES les taxes récupérables (TVA, CA, IS, etc.) → Utilise compte_deduction_id
Logique : En achat, toutes les taxes récupérables sont des créances sur l'État → elles vont en DÉBIT
```

**Ordre de priorité pour toutes taxes récupérables (ACHAT) :**
```
1. taxe.compte_deduction_id
   └─> Si défini → ✅ Utilise ce compte
   
2. Si taxe enfant → taxe_parente.compte_deduction_id
   └─> Si taxe enfant sans compte → ✅ Utilise le compte du parent
   
3. Si TVA et pas défini → entreprise.compte_tva_deductible_par_defaut_id
   └─> Si TVA → ✅ Utilise le compte par défaut de l'entreprise
   
4. Sinon → ❌ ERREUR (bloque la validation)
   └─> Pour TVA : message explicite avec compte TVA déductible
   └─> Pour autres taxes : message avec compte de déduction
```

**Détermination du type de compte pour VENTE :**
```
Toutes les taxes (y compris TVA) → Utilise compte_collecte_id
```

**Ordre de priorité pour toutes taxes (VENTE) :**
```
1. taxe.compte_collecte_id
   └─> Si défini → ✅ Utilise ce compte
   
2. Si taxe enfant → taxe_parente.compte_collecte_id
   └─> Si taxe enfant sans compte → ✅ Utilise le compte du parent
   
3. Si TVA et pas défini → entreprise.compte_tva_collectee_par_defaut_id
   └─> Si TVA → ✅ Utilise le compte par défaut de l'entreprise
   
4. Sinon → ⚠️ IGNORÉE (pas d'erreur, juste ignorée)
```

**Logique générale :**
- **Toutes les taxes** avec `est_comptabilisable = true` sont comptabilisées (pas seulement TVA)
- Les taxes sont **regroupées par taxe_id + compte_id** (même taxe + même compte = une seule ligne)
- Le montant total est additionné pour chaque combinaison taxe + compte unique
- Si une taxe parente a `est_comptabilisable = false`, toutes ses taxes enfants sont ignorées
- Les taxes enfants utilisent le compte de leur parent si elles n'ont pas de compte défini

**Message d'erreur (TVA achat) :**
```
"Le compte TVA déductible n'est pas défini pour la taxe '{nom}' (code: {code_taxe}). 
Veuillez configurer le compte de déduction sur la taxe 
ou définir un compte TVA déductible par défaut sur l'entreprise."
```

**Message d'erreur (autres taxes récupérables achat) :**
```
"Le compte de déduction n'est pas défini pour la taxe récupérable '{nom}' (code: {code_taxe}). 
Veuillez configurer le compte de déduction sur la taxe. 
En achat, toutes les taxes récupérables (TVA, CA, etc.) doivent utiliser compte_deduction_id."
```

---

## ✅ Validations Effectuées

### **Avant Génération de l'Écriture**

1. ✅ **Type de document** : Doit être `'facture'` (pas `'proforma'`)
2. ✅ **Tiers associé** : Doit exister
3. ✅ **Type de tiers** : Doit être `'FOURNISSEUR'` ou `'CLIENT'`
4. ✅ **Date facture** : Obligatoire
5. ✅ **Numéro facture** : Obligatoire
6. ✅ **Prestations** : Au moins une prestation requise
7. ✅ **État brouillon** : Ne peut pas valider un document déjà validé

### **Pendant la Génération**

**Pour ACHATS (factures fournisseurs) :**
8. ✅ **Compte fournisseur** : Doit être défini (tiers ou entreprise)
9. ✅ **Compte charge** : Doit être défini pour chaque catégorie (catégorie ou entreprise par défaut)
10. ✅ **Compte taxes** : Doit être défini pour chaque taxe comptabilisable
    - Toutes les taxes avec `est_comptabilisable = true` sont prises en compte
    - **TOUTES les taxes récupérables** (TVA, CA, etc.) : `compte_deduction_id` (taxe, parent, ou entreprise par défaut pour TVA)
    - Logique : En achat, toutes les taxes récupérables sont des créances sur l'État → elles vont en DÉBIT
    - Si taxe parente a `est_comptabilisable = false`, les enfants sont aussi ignorés
11. ✅ **Journal "AC"** : Doit exister et être actif
12. ✅ **Équilibre** : Total Débit (Charges HT + Taxes) = Total Crédit (Fournisseur TTC) (tolérance 0.01€)

**Pour VENTES (factures clients) :**
8. ✅ **Compte client** : Doit être défini (tiers ou entreprise)
9. ✅ **Compte vente** : Doit être défini pour chaque catégorie (catégorie ou entreprise par défaut)
10. ✅ **Compte taxes** : Doit être défini pour chaque taxe comptabilisable
    - Toutes les taxes avec `est_comptabilisable = true` sont prises en compte
    - Toutes les taxes (y compris TVA) : `compte_collecte_id` (taxe, parent, ou entreprise par défaut pour TVA)
    - Si taxe parente a `est_comptabilisable = false`, les enfants sont aussi ignorés
11. ✅ **Journal "VE"** : Doit exister et être actif
12. ✅ **Équilibre** : Total Débit (Client TTC) = Total Crédit (Produits HT + Taxes) (tolérance 0.01€)

**Commun :**
- Le montant TTC est calculé depuis les prestations et taxes comptabilisées, pas depuis `facture.montant_ttc`

---

## 🚨 Gestion des Erreurs

### **Erreurs Bloquantes (Validation Impossible)**

Toutes les erreurs suivantes empêchent la validation de la facture et annulent la transaction :

| Code | Erreur | Description | Solution |
|------|--------|-------------|----------|
| **ERR_001** | Aucun compte fournisseur/client trouvé | Le tiers n'a pas de compte configuré et l'entreprise n'a pas de compte par défaut | Configurer `compte_fournisseur_id` sur le tiers ou `compte_fournisseur_par_defaut_id` sur l'entreprise (achats)<br>Configurer `compte_client_id` sur le tiers ou `compte_client_par_defaut_id` sur l'entreprise (ventes) |
| **ERR_002** | Aucun compte d'achat/vente trouvé | La catégorie de prestation n'a pas de compte et l'entreprise n'a pas de compte par défaut | Configurer `compte_plan_comptable_achat_id` sur la catégorie ou `compte_achat_par_defaut_id` sur l'entreprise (achats)<br>Configurer `compte_plan_comptable_vente_id` sur la catégorie ou `compte_vente_par_defaut_id` sur l'entreprise (ventes) |
| **ERR_003** | Taxe récupérable sans compte de déduction | Une taxe récupérable (TVA, CA, etc.) n'a pas de `compte_deduction_id` configuré | Configurer `compte_deduction_id` sur la taxe (ou sur le parent si taxe enfant)<br>Pour TVA uniquement : configurer `compte_tva_deductible_par_defaut_id` sur l'entreprise |
| **ERR_004** | Journal comptable introuvable ou inactif | Le journal "AC" (achats) ou "VE" (ventes) n'existe pas ou n'est pas actif | Vérifier que les journaux "AC" et "VE" existent et ont `actif = true` |
| **ERR_005** | Exercice comptable introuvable | Aucun exercice ne couvre la date de la facture et aucun exercice courant n'est défini | Créer un exercice comptable pour la date de la facture ou définir un exercice courant |
| **ERR_006** | Écriture déséquilibrée | Le total débit ≠ total crédit (écart > 0.01€) | Vérifier les calculs des taxes et prestations<br>Vérifier que tous les montants sont corrects |
| **ERR_007** | Facture déjà validée | Tentative de re-générer une écriture pour une facture déjà validée | Impossible de re-générer l'écriture. La facture doit être en brouillon pour être validée |
| **ERR_008** | Données manquantes | Date de facture, numéro de facture ou prestations absents | Vérifier que la facture a une date, un numéro et au moins une prestation |
| **ERR_009** | Entreprise introuvable | Aucune entreprise trouvée (ni sur le tiers, ni entreprise active) | Créer une entreprise ou associer le tiers à une entreprise |
| **ERR_010** | Prestation sans catégorie | Une prestation n'a pas de catégorie associée | Associer une catégorie à la prestation pour déterminer le compte comptable |

### **Avertissements (Non Bloquants)**

Les avertissements suivants n'empêchent pas la validation mais peuvent indiquer des problèmes de configuration :

| Code | Avertissement | Description | Impact |
|------|---------------|-------------|--------|
| **WARN_001** | Taxe non comptabilisable | Une taxe a `est_comptabilisable = false` | La taxe est ignorée dans l'écriture comptable mais reste dans la facture |
| **WARN_002** | Taxe parente non comptabilisable | Une taxe parente a `est_comptabilisable = false` | Toutes les taxes enfants sont aussi ignorées |
| **WARN_003** | Prestation sans catégorie (compte par défaut utilisé) | Une prestation n'a pas de catégorie, le compte par défaut de l'entreprise est utilisé | Le compte par défaut est utilisé, mais il est recommandé de configurer la catégorie |
| **WARN_004** | Exercice comptable non trouvé (écriture sans exercice) | Aucun exercice ne couvre la date, l'écriture est créée sans exercice | L'écriture est créée mais sans exercice associé (nullable) |

### **Messages d'Erreur Explicites**

Tous les messages d'erreur indiquent :
- ✅ Le problème identifié (code d'erreur)
- ✅ L'élément concerné (tiers, catégorie, taxe, etc.)
- ✅ La solution (où configurer le compte manquant)

**Exemples de messages d'erreur :**

**ERR_001 - Compte fournisseur manquant :**
```
"Le compte fournisseur n'est pas défini. 
Veuillez configurer le compte fournisseur sur le tiers '{nom}' 
ou définir un compte fournisseur par défaut sur l'entreprise '{nom}'."
```

**ERR_002 - Compte achat manquant :**
```
"Le compte d'achat n'est pas défini pour la catégorie 'Matériel Informatique'. 
Veuillez configurer le compte d'achat sur la catégorie de prestation 
ou définir un compte d'achat par défaut sur l'entreprise."
```

**ERR_003 - Taxe sans compte de déduction :**
```
"Le compte de déduction n'est pas défini pour la taxe récupérable 'CA 5%' (code: CA-5). 
Veuillez configurer le compte de déduction sur la taxe. 
En achat, toutes les taxes récupérables (TVA, CA, etc.) doivent utiliser compte_deduction_id."
```

**ERR_004 - Journal introuvable :**
```
"Le journal comptable 'Journal des achats' (code: AC) n'existe pas ou n'est pas actif. 
Veuillez créer le journal 'AC' ou l'activer dans la configuration comptable."
```

**ERR_005 - Exercice introuvable :**
```
"Aucun exercice comptable trouvé pour la date de la facture (2024-12-19). 
Veuillez créer un exercice comptable pour l'entreprise '{nom}'."
```

**ERR_006 - Écriture déséquilibrée :**
```
"L'écriture comptable n'est pas équilibrée. 
Débit: 12 000,00€, Crédit: 11 999,50€, Écart: 0,50€."
```

---

## 📝 Exemple Complet - Facture Fournisseur (Achat)

**Facture :**
- ID: 123
- Type: `facture`
- Numéro: `FACT-HP-2024-001`
- Date: `2024-12-18`
- Tiers: HP France (compte fournisseur: 401200)
- Montant HT: 10 000€
- TVA 20%: 2 000€
- Montant TTC: 12 000€

**Prestations :**
1. Ordinateurs (Catégorie: "Matériel IT" → compte 607000)
   - Montant unitaire: 8 000€
   - Quantité: 1
   - Montant HT: 8 000€ (8 000 × 1)
2. Maintenance (Catégorie: "Services IT" → compte 606500)
   - Montant unitaire: 2 000€
   - Quantité: 1
   - Montant HT: 2 000€ (2 000 × 1)
3. Claviers (Catégorie: "Matériel IT" → compte 607000)
   - Montant unitaire: 500€
   - Quantité: 2
   - Montant HT: 1 000€ (500 × 2)

**Taxes :**
- TVA Normale 20% (compte déduction: 44566, code_taxe: "TVA-20", est_comptabilisable: true)
  - Sur Ordinateurs: 1 600€
  - Sur Maintenance: 400€
  - Sur Claviers: 200€
  - **Total groupé: 2 200€** (une seule ligne d'écriture)

### **Écriture Générée**

```
┌─────────────────────────────────────────────────────────┐
│ ÉCRITURE COMPTABLE                                       │
│ Identifiant: EC-2024-000001                              │
│ Journal: AC (Achats)                                     │
│ Date: 2024-12-18                                         │
│ Pièce: FACT-HP-2024-001                                   │
│ Libellé: Facture HP France - FACT-HP-2024-001            │
│ Statut: validée                                           │
└─────────────────────────────────────────────────────────┘

LIGNE 1 - CRÉDIT:
├─> Compte ID: 401200
├─> Numéro Compte: "401200" (Fournisseurs - HP France)
├─> Crédit: 13 200,00€ (11 000€ HT + 2 200€ TVA, calculé)
└─> Libellé: HP France - Facture FACT-HP-2024-001

LIGNE 2 - DÉBIT:
├─> Compte ID: 607000
├─> Numéro Compte: "607000" (Achats marchandises)
├─> Débit: 9 000,00€ (8 000€ Ordinateurs + 1 000€ Claviers, groupés)
└─> Libellé: Achats

LIGNE 3 - DÉBIT:
├─> Compte ID: 606500
├─> Numéro Compte: "606500" (Sous-traitance informatique)
├─> Débit: 2 000,00€
└─> Libellé: Achats

LIGNE 4 - DÉBIT:
├─> Compte ID: 44566
├─> Numéro Compte: "44566" (TVA déductible)
├─> Débit: 2 200,00€ (1 600€ + 400€ + 200€, groupés)
├─> Taxe: TVA Normale 20%
└─> Libellé: TVA (TVA-20)

───────────────────────────────────────────────────────────
TOTAL DÉBIT:  13 200,00€
TOTAL CRÉDIT: 13 200,00€
ÉCART: 0,00€ ✅ ÉQUILIBRÉE
```

---

## 📝 Exemple Complet - Facture Client (Vente)

### **Données d'Entrée**

**Facture :**
- ID: 456
- Type: `facture`
- Numéro: `FACT-CL-2024-001`
- Date: `2024-12-18`
- Tiers: ACME Corp (compte client: 411200)
- Montant HT: 50 000€
- TVA 20%: 10 000€
- Montant TTC: 60 000€

**Prestations :**
1. Consultation (Catégorie: "Services Conseil" → compte 706500)
   - Montant unitaire: 30 000€
   - Quantité: 1
   - Montant HT: 30 000€
2. Formation (Catégorie: "Services Conseil" → compte 706500)
   - Montant unitaire: 20 000€
   - Quantité: 1
   - Montant HT: 20 000€

**Taxes :**
- TVA Normale 20% (compte collecte: 44571, code_taxe: "TVA-20", est_comptabilisable: true)
  - Sur Consultation: 6 000€
  - Sur Formation: 4 000€
  - **Total groupé: 10 000€** (une seule ligne d'écriture)

### **Écriture Générée**

```
┌─────────────────────────────────────────────────────────────────────┐
│                    ÉCRITURE COMPTABLE                               │
│  Identifiant: EC-2024-000002                                        │
│  Journal: VE (Ventes)                                               │
│  Date: 2024-12-18                                                   │
│  Pièce: FACT-CL-2024-001                                             │
│  Libellé: Facture ACME Corp - FACT-CL-2024-001                       │
│  Statut: validée                                                    │
└─────────────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────────────┐
│                         LIGNES D'ÉCRITURE                            │
└─────────────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────────────┐
│  LIGNE 1 - DÉBIT (Client)                                           │
├─────────────────────────────────────────────────────────────────────┤
│  Compte ID: 411200                                                  │
│  Numéro Compte: "411200" (Clients - ACME Corp)                      │
│  Débit: 60 000,00€ (50 000€ HT + 10 000€ TVA, calculé)              │
│  Crédit: 0,00€                                                      │
│  Libellé: ACME Corp - Facture FACT-CL-2024-001                      │
└─────────────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────────────┐
│  LIGNE 2 - CRÉDIT (Ventes - Compte 706500)                          │
├─────────────────────────────────────────────────────────────────────┤
│  Compte ID: 706500                                                  │
│  Numéro Compte: "706500" (Services Conseil)                         │
│  Débit: 0,00€                                                       │
│  Crédit: 50 000,00€ (30 000€ Consultation + 20 000€ Formation,     │
│                      groupés)                                       │
│  Libellé: Ventes                                                    │
└─────────────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────────────┐
│  LIGNE 3 - CRÉDIT (Taxes - TVA)                                     │
├─────────────────────────────────────────────────────────────────────┤
│  Compte ID: 44571                                                   │
│  Numéro Compte: "44571" (TVA collectée)                              │
│  Débit: 0,00€                                                       │
│  Crédit: 10 000,00€ (6 000€ + 4 000€, groupés)                      │
│  Taxe ID: [ID de la taxe TVA-20]                                    │
│  Libellé: TVA (TVA-20)                                              │
└─────────────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────────────┐
│                            TOTAUX                                   │
├─────────────────────────────────────────────────────────────────────┤
│  TOTAL DÉBIT:  60 000,00€                                           │
│  TOTAL CRÉDIT: 60 000,00€                                           │
│  ÉCART: 0,00€                                                       │
│  ✅ ÉQUILIBRÉE                                                      │
└─────────────────────────────────────────────────────────────────────┘
```

---

## 🔄 Workflow Complet

### **Schéma Visuel du Workflow**

```
┌─────────────────────────────────────────────────────────────────────────┐
│                         WORKFLOW DE VALIDATION                          │
└─────────────────────────────────────────────────────────────────────────┘

    [UTILISATEUR]
         │
         │ POST /comptabilite/factures/{id}/validate-interne
         ▼
    ┌─────────────────────────────────────┐
    │  FactureEtatService::validateInterne() │
    │  ┌─────────────────────────────────┐  │
    │  │ 1. Charger relations             │  │
    │  │    - tiers                       │  │
    │  │    - facture_prestations         │  │
    │  │    - taxes                       │  │
    │  └─────────────────────────────────┘  │
    │  ┌─────────────────────────────────┐  │
    │  │ 2. Vérifications                │  │
    │  │    ✓ Document en brouillon      │  │
    │  │    ✓ Tiers existe               │  │
    │  │    ✓ Prestations présentes      │  │
    │  └─────────────────────────────────┘  │
    │  ┌─────────────────────────────────┐  │
    │  │ 3. Mise à jour état             │  │
    │  │    etat_validation_interne =    │  │
    │  │    'valide_par_hierarchie'      │  │
    │  └─────────────────────────────────┘  │
    └─────────────────┬─────────────────────┘
                      │
                      │ Si facture (fournisseur ou client)
                      ▼
    ┌─────────────────────────────────────────────────────┐
    │  FactureEcritureComptableService::                  │
    │  genererEcritureComptable()                         │
    │  ┌───────────────────────────────────────────────┐ │
    │  │ PHASE 1: Vérifications                        │ │
    │  │  ✓ Type = 'facture'                            │ │
    │  │  ✓ Tiers existe (FOURNISSEUR ou CLIENT)      │ │
    │  │  ✓ Date facture présente                      │ │
    │  │  ✓ Numéro facture présent                      │ │
    │  └───────────────────────────────────────────────┘ │
    │  ┌───────────────────────────────────────────────┐ │
    │  │ PHASE 2: Détection du type                    │ │
    │  │  Si tiers.type = 'FOURNISSEUR' → ACHAT       │ │
    │  │  Si tiers.type = 'CLIENT' → VENTE            │ │
    │  └───────────────────────────────────────────────┘ │
    │  ┌───────────────────────────────────────────────┐ │
    │  │ PHASE 3: Récupération contexte               │ │
    │  │  • Entreprise (tiers → entreprise active)    │ │
    │  │  • Journal ("AC" pour achat, "VE" pour vente) │ │
    │  │  • Exercice (selon date facture)              │ │
    │  └───────────────────────────────────────────────┘ │
    │  ┌───────────────────────────────────────────────┐ │
    │  │ PHASE 4: Résolution des comptes               │ │
    │  │  ┌─────────────────────────────────────────┐  │ │
    │  │  │ ACHAT                                   │  │ │
    │  │  │ • Compte fournisseur                    │  │ │
    │  │  │ • Comptes charges (par catégorie)       │  │ │
    │  │  │ • Comptes taxes (compte_deduction_id)    │  │ │
    │  │  └─────────────────────────────────────────┘  │ │
    │  │  ┌─────────────────────────────────────────┐  │ │
    │  │  │ VENTE                                    │  │ │
    │  │  │ • Compte client                         │  │ │
    │  │  │ • Comptes ventes (par catégorie)        │  │ │
    │  │  │ • Comptes taxes (compte_collecte_id)    │  │ │
    │  │  └─────────────────────────────────────────┘  │ │
    │  └───────────────────────────────────────────────┘ │
    │  ┌───────────────────────────────────────────────┐ │
    │  │ PHASE 5: Création écriture comptable         │ │
    │  │  • Génération identifiant unique             │ │
    │  │  • Initialisation champs lettrage            │ │
    │  │  • Statut = 'validee'                        │ │
    │  └───────────────────────────────────────────────┘ │
    │  ┌───────────────────────────────────────────────┐ │
    │  │ PHASE 6: Création lignes d'écriture           │ │
    │  │  ┌─────────────────────────────────────────┐  │ │
    │  │  │ ACHAT                                   │  │ │
    │  │  │ Ligne 1: CRÉDIT Fournisseur (TTC)       │  │ │
    │  │  │ Lignes 2-N: DÉBIT Charges (HT)          │  │ │
    │  │  │ Lignes Taxes: DÉBIT Taxes              │  │ │
    │  │  └─────────────────────────────────────────┘  │ │
    │  │  ┌─────────────────────────────────────────┐  │ │
    │  │  │ VENTE                                    │  │ │
    │  │  │ Ligne 1: DÉBIT Client (TTC)            │  │ │
    │  │  │ Lignes 2-N: CRÉDIT Ventes (HT)         │  │ │
    │  │  │ Lignes Taxes: CRÉDIT Taxes             │  │ │
    │  │  └─────────────────────────────────────────┘  │ │
    │  └───────────────────────────────────────────────┘ │
    │  ┌───────────────────────────────────────────────┐ │
    │  │ PHASE 7: Vérification équilibre              │ │
    │  │  ✓ Total Débit = Total Crédit                │ │
    │  │  ✓ Écart < 0.01€                             │ │
    │  └───────────────────────────────────────────────┘ │
    └─────────────────┬───────────────────────────────────┘
                      │
                      │ Transaction commitée
                      ▼
    ┌─────────────────────────────────────┐
    │  Historique                         │
    │  • action: 'validation_interne'      │
    │  • ecriture_comptable_id            │
    │  • ecriture_identifiant             │
    └─────────────────────────────────────┘
                      │
                      ▼
    ┌─────────────────────────────────────┐
    │  RÉSULTAT                            │
    │  ✓ Facture validée                  │
    │  ✓ Écriture comptable créée         │
    │  ✓ Toutes les lignes créées          │
    │  ✓ Écriture équilibrée              │
    └─────────────────────────────────────┘
```

### **Étape par Étape (Détaillé)**

```
1. UTILISATEUR VALIDE LA FACTURE
   └─> POST /comptabilite/factures/{id}/validate-interne
   
2. FACTUREETATSERVICE::validateInterne()
   ├─> Charge les relations (tiers, prestations, taxes)
   ├─> Vérifie: Document en brouillon ✅
   ├─> Met à jour: etat_validation_interne = 'valide_par_hierarchie'
   └─> Si facture fournisseur:
       └─> Appelle FactureEcritureComptableService
   
3. FACTUREECRITURECOMPTABLESERVICE::genererEcritureComptable()
   ├─> Vérifie: Type facture, Tiers fournisseur, Date, Numéro ✅
   ├─> Détecte le type (Achat si tiers FOURNISSEUR, Vente si tiers CLIENT)
   ├─> Récupère: Entreprise, Journal ("AC" ou "VE"), Exercice ✅
   ├─> Résout les comptes selon le type:
   │   ├─> **Achat** : Compte fournisseur, Comptes charge, Comptes taxes (déduction)
   │   └─> **Vente** : Compte client, Comptes vente, Comptes taxes (collecte)
   ├─> Vérifie équilibre (Débit = Crédit) ✅
   ├─> Crée l'écriture comptable
   └─> Crée les lignes selon la logique:
       ├─> **Achat** :
       │   ├─> Ligne 1: Crédit Fournisseur
       │   ├─> Lignes 2-N: Débit Charges
       │   └─> Lignes Taxes: Débit Taxes
       └─> **Vente** :
           ├─> Ligne 1: Débit Client
           ├─> Lignes 2-N: Crédit Produits/Ventes
           └─> Lignes Taxes: Crédit Taxes
   
4. HISTORIQUE
   └─> Log dans historique_factures avec:
       ├─> action: 'validation_interne'
       ├─> ecriture_comptable_id: ID de l'écriture
       └─> ecriture_identifiant: Identifiant de l'écriture
   
5. RÉSULTAT
   ├─> Facture validée ✅
   ├─> Écriture comptable créée ✅
   └─> Transaction commitée ✅
```

---

## ⚙️ Configuration Requise

### **Avant d'utiliser le système, il faut :**

1. ✅ **Exécuter les migrations**
   ```bash
   php artisan migrate --path=modules/comptabilite/src/database/migrations
   php artisan migrate --path=modules/crm/src/database/migrations
   ```

2. ✅ **Configurer les comptes par défaut sur l'entreprise**
   - **Pour les achats :**
     - `compte_fournisseur_par_defaut_id` (ex: 401000)
     - `compte_achat_par_defaut_id` (ex: 607000)
     - `compte_tva_deductible_par_defaut_id` (ex: 44566)
   - **Pour les ventes :**
     - `compte_client_par_defaut_id` (ex: 411000)
     - `compte_vente_par_defaut_id` (ex: 707000)
     - `compte_tva_collectee_par_defaut_id` (ex: 44571)

3. ✅ **Configurer les comptes sur les catégories de prestations**
   - **Pour les achats :** `compte_plan_comptable_achat_id` pour chaque catégorie
   - **Pour les ventes :** `compte_plan_comptable_vente_id` pour chaque catégorie
   - Si non défini, le compte par défaut de l'entreprise sera utilisé

4. ✅ **Configurer les comptes sur les taxes**
   - **Pour les achats :**
     - `compte_deduction_id` pour **TOUTES les taxes récupérables** (TVA, CA, IS, etc.)
     - Logique : En achat, toutes les taxes récupérables sont des créances sur l'État → elles vont en DÉBIT
   - **Pour les ventes :**
     - `compte_collecte_id` pour toutes les taxes (y compris TVA)
   - `est_comptabilisable` : `true` pour comptabiliser, `false` pour ignorer
   - Si non défini, le compte par défaut de l'entreprise sera utilisé (pour TVA uniquement en achat)
   - **Important :** Seules les taxes avec `est_comptabilisable = true` sont comptabilisées
   - Si une taxe parente a `est_comptabilisable = false`, ses enfants sont aussi ignorés

5. ✅ **Vérifier que les journaux existent et sont actifs**
   - **Journal "AC"** (Achats) : Code "AC", Type "achat", Actif: true
   - **Journal "VE"** (Ventes) : Code "VE", Type "vente", Actif: true

6. ✅ **Créer un exercice comptable ouvert**
   - Statut: "ouvert"
   - Date de début/fin couvrant les dates de factures

---

## 🔗 Relations et Dépendances

### **Modèles Utilisés**

- `Facture` → Relation avec `tiers`, `facture_prestations`
- `Tiers` → Relation avec `entreprise`, `compte_fournisseur_id`
- `Entreprise` → Comptes par défaut
- `CategoriePrestation` → `compte_plan_comptable_achat_id`
- `Taxe` → `compte_deduction_id`
- `JournalComptable` → Journal "AC"
- `ExerciceComptable` → Exercice courant ou selon date
- `EcritureComptable` → Écriture créée
- `LigneEcritureComptable` → Lignes créées

### **Tables Impliquées**

- `factures` → Facture source
- `tiers` → Fournisseur
- `entreprises` → Entreprise et comptes par défaut
- `categorie_prestations` → Comptes d'achat
- `taxes` → Comptes taxes (TVA et autres), champ `est_comptabilisable`
- `journaux_comptables` → Journal "AC"
- `exercices_comptables` → Exercice
- `plan_comptable` → Comptes comptables (source du `numero_compte`)
- `ecritures_comptables` → Écriture créée
- `lignes_ecritures_comptables` → Lignes créées (avec `compte_id` et `numero_compte`)
- `historique_factures` → Historique de validation

---

## 🧪 Tests et Validation

### **Scénarios de Test**

#### **Test 1 : Validation réussie**
- ✅ Facture fournisseur en brouillon
- ✅ Tous les comptes configurés
- ✅ Résultat : Écriture créée, facture validée

#### **Test 2 : Compte fournisseur manquant**
- ❌ Tiers sans compte fournisseur
- ❌ Entreprise sans compte par défaut
- ✅ Résultat : Erreur explicite, validation bloquée

#### **Test 3 : Compte achat manquant**
- ❌ Catégorie sans compte achat
- ❌ Entreprise sans compte par défaut
- ✅ Résultat : Erreur explicite, validation bloquée

#### **Test 4 : Écriture non équilibrée**
- ❌ Montants incorrects (bug dans calculs)
- ✅ Résultat : Erreur d'équilibre, validation bloquée

#### **Test 5 : Journal "AC" manquant**
- ❌ Journal "AC" inexistant ou inactif
- ✅ Résultat : Erreur explicite, validation bloquée

---

## 📚 Références

### **Fichiers Clés**

- `src/App/Services/Facture/FactureEcritureComptableService.php` - Service principal
- `src/App/Services/Facture/FactureEtatService.php` - Intégration
- `src/App/Models/EcritureComptable.php` - Modèle écriture
- `src/App/Models/LigneEcritureComptable.php` - Modèle ligne
- `src/database/migrations/2025_12_18_100000_add_comptes_defaut_to_entreprises_table.php` - Migration comptes
- `src/database/migrations/2025_12_18_100000_add_entreprise_id_to_tiers_table.php` - Migration entreprise
- `src/database/migrations/2025_12_09_150000_add_est_comptabilisable_to_taxes_table.php` - Migration champ est_comptabilisable

### **Documentation Associée**

- `WORKFLOW_VALIDATION_FACTURE.md` - Workflow de validation complet
- `PLAN_IMPLEMENTATION_ECRITURE_COMPTABLE.md` - Plan d'implémentation détaillé
- `IMPLEMENTATION_ECRITURE_COMPTABLE_COMPLETE.md` - Récapitulatif d'implémentation
- `RECOMMANDATIONS_COMPTES_DEFAUT.md` - Recommandations de configuration

---

## 🚀 Utilisation

### **Appel depuis le Code**

```php
use Asnec\Comptabilite\App\Services\Facture\FactureEcritureComptableService;

// Dans un service ou contrôleur
$ecritureService = app(FactureEcritureComptableService::class);
$ecriture = $ecritureService->genererEcritureComptable($facture);
```

### **Appel Automatique**

L'écriture est créée automatiquement lors de :
```php
// Validation interne d'une facture fournisseur
POST /comptabilite/factures/{id}/validate-interne
```

### **Vérification de l'Écriture**

```php
// Récupérer l'écriture d'une facture
$facture = Facture::find($id);
$ecriture = $facture->ecritureComptable; // Relation HasOne

// Récupérer toutes les écritures (si plusieurs)
$ecritures = $facture->ecrituresComptables; // Relation HasMany

// Vérifier l'équilibre
$ecriture->verifierEquilibre();
$isEquilibree = $ecriture->est_equilibree;
```

---

## ⚠️ Points d'Attention

### **1. Transaction Database**

Toute la génération se fait dans une transaction :
- ✅ Si une erreur survient → Rollback complet
- ✅ Aucune écriture partielle créée
- ✅ La facture n'est pas validée si l'écriture échoue

### **2. Unicité de l'Identifiant**

L'identifiant de l'écriture est généré avec un format unique :
- Format: `EC-YYYY-NNNNNN`
- Vérification d'unicité avant création
- Incrémentation automatique en cas de collision

### **3. Exercice Comptable**

- Cherche d'abord l'exercice qui contient la date de facture
- Si non trouvé, utilise l'exercice courant
- Si toujours pas trouvé, l'écriture est créée sans exercice (nullable)
- Un warning est loggé mais ne bloque pas la création

### **4. Filtrage et Regroupement des Taxes**

**Filtrage :**
- Seules les taxes avec `est_comptabilisable = true` sont prises en compte
- Si une taxe parente a `est_comptabilisable = false`, toutes ses taxes enfants sont aussi ignorées
- **Toutes les taxes** peuvent être comptabilisées (TVA, CA, IS, etc.), pas seulement TVA
- Les taxes non comptabilisables ne génèrent pas de ligne d'écriture

**Détermination du compte :**
- **Pour ACHATS** : TOUTES les taxes récupérables (TVA, CA, etc.) → utilise `compte_deduction_id`
- **Pour VENTES** : TOUTES les taxes → utilise `compte_collecte_id`
- Les taxes enfants utilisent le compte de leur parent si elles n'ont pas de compte défini
- Logique : En achat, toutes les taxes récupérables sont des créances sur l'État → elles vont en DÉBIT

**Regroupement :**
- **Prestations** : Regroupées par `compte_id` (même compte = une seule ligne avec montant total)
- **Taxes** : Regroupées par `taxe_id + compte_id` (même taxe + même compte = une seule ligne avec montant total)
- Le montant total est additionné pour chaque combinaison unique
- **Comportement Odoo/Sage** : Une seule ligne par compte/taxe unique, même si elle apparaît sur plusieurs prestations

### **5. Calcul du Montant TTC pour l'Écriture**

**Important :** Le crédit (montant fournisseur) n'utilise pas directement `facture.montant_ttc` car :
- `facture.montant_ttc` peut inclure d'autres taxes non comptabilisées (CA, IS, etc.)
- L'écriture doit être équilibrée avec uniquement les montants comptabilisés

**Calcul utilisé :**
```
Total Débit = Charges HT (somme des montant_prestation × quantity, groupées par compte) 
            + Taxes comptabilisées (somme des montant_taxe des taxes avec est_comptabilisable = true, groupées par taxe + compte)

Total Crédit = Fournisseur (montant TTC calculé = Charges HT + Taxes comptabilisées)
```

Cela garantit que l'écriture est toujours équilibrée, même si la facture contient des taxes non comptabilisables.

### **6. Taxes Non Comptabilisées**

**Taxes ignorées :**
- Les taxes avec `est_comptabilisable = false` ne sont pas comptabilisées
- Si une taxe parente a `est_comptabilisable = false`, toutes ses taxes enfants sont aussi ignorées
- Les taxes sans compte défini (pour non-TVA) sont ignorées (pas d'erreur)
- Ces taxes peuvent être présentes dans `facture.montant_tva` et `facture.montant_ttc`, mais ne génèrent pas de ligne d'écriture

**Impact sur l'équilibre :**
- Le crédit fournisseur de l'écriture est calculé comme `Charges HT + Taxes comptabilisées` (pas `facture.montant_ttc`)
- Cela garantit que l'écriture est toujours équilibrée, même si la facture contient d'autres taxes
- Les taxes non comptabilisables restent dans la facture mais ne sont pas reflétées dans l'écriture comptable

**Exemple :**
```
Facture avec :
- Charges HT: 630 000€
- TVA 18%: 113 400€ (est_comptabilisable: true)
- CA 5%: 5 670€ (est_comptabilisable: false)
- Total TTC facture: 749 070€

Écriture générée :
- Débit: 743 400€ (630 000 + 113 400, pas 749 070)
- Crédit: 743 400€ (630 000 + 113 400)
- La CA (5 670€) n'est pas comptabilisée car est_comptabilisable = false
```

### **7. Initialisation des Champs de Lettrage**

Lors de la création de l'écriture comptable depuis une facture, les champs de lettrage sont initialisés pour préparer le système de lettrage :

**Champs initialisés :**
- `numero` : Copie de `facture->numero_facture` pour faciliter la traçabilité
- `tiers_id` : Copie de `facture->tiers_id` pour faciliter les requêtes de lettrage
- `type_ecriture` : Fixé à `'facture'` pour distinguer des écritures de paiement
- `montant_lettre` : Initialisé à `0` (aucun montant lettré au départ)
- `montant_non_lettre` : Calculé après création des lignes :
  - **Factures clients (vente)** : `montant_non_lettre = total_debit` (client en débit)
  - **Factures fournisseurs (achat)** : `montant_non_lettre = total_credit` (fournisseur en crédit)
- `statut_lettrage` : Initialisé à `'non_lettre'` (sera mis à jour lors du lettrage)
- `date_lettrage` : Initialisé à `null` (sera rempli lors du lettrage)

**Logique :**
- Le `montant_non_lettre` représente le montant disponible pour le lettrage
- Pour une facture client, c'est le montant en débit (créance à recouvrer)
- Pour une facture fournisseur, c'est le montant en crédit (dette à payer)
- Ces valeurs seront mises à jour automatiquement lors du lettrage avec les paiements

**Exemple :**
```
Facture client créée :
- total_debit: 60 000€ (client)
- montant_lettre: 0€
- montant_non_lettre: 60 000€ (initialisé = total_debit)
- statut_lettrage: 'non_lettre'

Après paiement partiel de 30 000€ :
- montant_lettre: 30 000€
- montant_non_lettre: 30 000€ (60 000 - 30 000)
- statut_lettrage: 'partiel'
```

---

## 🔄 Évolutions Futures

### **À Implémenter (Hors Scope Actuel)**

- [ ] **Réductions/Remises** : Comptabilisation des réductions
- [ ] **Factures Clients** : Génération pour factures clients (journal "VE")
- [ ] **Avoirs/Notes de crédit** : Écritures inversées
- [ ] **Annulation d'écriture** : Si facture annulée après validation
- [ ] **Modification d'écriture** : Si facture modifiée après validation (avec restrictions)

---

## 📞 Support

Pour toute question ou problème :
1. Vérifier les messages d'erreur (très explicites)
2. Vérifier la configuration des comptes
3. Consulter les logs Laravel pour les détails
4. Vérifier l'historique de la facture pour les références d'écriture

---

*Documentation créée le: Décembre 2024*  
*Dernière mise à jour: Décembre 2024*

---

## 📝 Changelog

### **Décembre 2024 - Version 3.0**

**Nouvelles fonctionnalités :**
- ✅ Support complet des **factures clients** (ventes) avec génération automatique d'écritures comptables
- ✅ Journal "VE" (Ventes) pour les factures clients
- ✅ Logique comptable adaptée selon le type (achat ou vente)
- ✅ Comptes vente par défaut sur entreprise (`compte_vente_par_defaut_id`)
- ✅ Résolution des comptes clients selon la hiérarchie
- ✅ Résolution des comptes produits/ventes depuis les catégories de prestations

**Logique de vente :**
- Client en DÉBIT (créance)
- Produits/Ventes en CRÉDIT (revenus)
- Taxes collectées en CRÉDIT (dette envers l'État)
- Toutes les taxes utilisent `compte_collecte_id` pour les ventes

**Détection automatique :**
- Le service détecte automatiquement si la facture est un achat (tiers FOURNISSEUR) ou une vente (tiers CLIENT)
- Applique la logique comptable appropriée (débit/crédit inversés)

### **Décembre 2024 - Version 2.1**

**Nouvelles fonctionnalités :**
- ✅ Ajout du champ `numero_compte` dans la table `lignes_ecritures_comptables`
- ✅ Stockage du numéro de compte (code du plan comptable) directement dans chaque ligne d'écriture
- ✅ Optimisation : évite les jointures supplémentaires pour afficher le numéro de compte

**Améliorations :**
- Le numéro de compte est récupéré en une seule requête pour toutes les lignes
- Chaque ligne d'écriture contient maintenant `compte_id` (FK) et `numero_compte` (code, ex: "401", "607", "44566")
- Le libellé du tiers inclut maintenant la raison sociale : `"{raison_sociale} - Facture {numero_facture}"`

### **Décembre 2024 - Version 2.0**

### **Décembre 2024 - Version 2.0**

**Nouvelles fonctionnalités :**
- ✅ Ajout du champ `est_comptabilisable` dans la table `taxes`
- ✅ Support de toutes les taxes (pas seulement TVA) avec comptes dynamiques
- ✅ Gestion des taxes enfants avec héritage du compte parent
- ✅ Regroupement des prestations par compte comptable (comportement Odoo/Sage)
- ✅ Regroupement des taxes par taxe + compte (une ligne par taxe unique)
- ✅ Simplification des libellés (suppression de "TVA" par défaut)

**Améliorations :**
- Les prestations avec le même compte sont regroupées en une seule ligne
- Les taxes identiques (même taxe + même compte) sont regroupées en une seule ligne
- Format de libellé simplifié : `{nom_taxe} ({code_taxe})`
- Les taxes enfants utilisent le compte de leur parent si non défini
- Si une taxe parente a `est_comptabilisable = false`, ses enfants sont aussi ignorés
