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
│  • Charges en DÉBIT = Appauvrissement de l'entreprise (charges)    │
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

### **📚 Rappel Comptable : Bilan vs Compte de Résultat**

| | BILAN | COMPTE DE RÉSULTAT |
|---|-------|---------------------|
| **Contenu** | Patrimoine de l'entreprise | Activité de l'entreprise |
| **Comptes** | Classes 1-5 | Classes 6-7 |
| **Nature** | Photo à un instant T | Film sur une période |
| **Composantes** | Actif + Passif | Charges + Produits |
| **Équilibre** | Actif = Passif | Résultat = Produits - Charges |

**Dans nos écritures de factures :**

**FACTURE FOURNISSEUR :**
- 🏦 **Bilan** : Fournisseur (401, passif) + TVA/CA (445x, actif)
- 📊 **Compte de résultat** : Charges (6xxx)

**FACTURE CLIENT :**
- 🏦 **Bilan** : Client (411, actif) + TVA/CA (44x, passif)
- 📊 **Compte de résultat** : Produits (7xxx)

---

## 🔧 Architecture Technique

### **Service Principal**

**Classe:** `Asnec\Comptabilite\App\Services\Facture\FactureEcritureComptableService`

**Fichier:** `modules/comptabilite/src/App/Services/Facture/FactureEcritureComptableService.php`

**Méthode principale:**
```php
public function genererEcritureComptable(Facture $facture): EcritureComptable
```

### **Méthodes du Service**

| Méthode | Visibilité | Description | Utilisée pour |
|---------|------------|-------------|---------------|
| `genererEcritureComptable()` | `public` | Point d'entrée principal - Génère l'écriture complète | Génération de l'écriture comptable |
| `verifierFacture()` | `private` | Vérifie que la facture peut être comptabilisée | Validation préalable |
| `getEntreprise()` | `private` | Récupère l'entreprise (tiers → entreprise active) | Résolution entreprise |
| `getJournalAchat()` | `private` | Récupère le journal "AC" (Achats) | Journal pour factures fournisseurs |
| `getJournalVente()` | `private` | Récupère le journal "VE" (Ventes) | Journal pour factures clients |
| `getExerciceComptable()` | `private` | Récupère l'exercice comptable pour une date | Exercice comptable |
| `resoudreCompteFournisseur()` | `private` | Résout le compte fournisseur (tiers → entreprise) | Compte 401xxx |
| `resoudreCompteClient()` | `private` | Résout le compte client (tiers → entreprise) | Compte 411xxx |
| `resoudreLignesCharge()` | `private` | Résout les lignes de charges (catégorie → entreprise) | Comptes 6xxx (achats) |
| `resoudreLignesVente()` | `private` | Résout les lignes de ventes (catégorie → entreprise) | Comptes 7xxx (ventes) |
| `resoudreLignesTaxes()` | `private` | Résout les lignes de taxes (taxe → parent → entreprise) | Comptes 4xxx (taxes) |
| `verifierEquilibre()` | `private` | Vérifie que Débit = Crédit (tolérance 0.01€) | Validation équilibre |
| `creerEcriture()` | `private` | Crée l'écriture comptable avec ses métadonnées | Création écriture |
| `creerLignesEcriture()` | `private` | Crée toutes les lignes d'écriture (tiers, produits, taxes) | Création lignes |
| `genererIdentifiant()` | `private` | Génère l'identifiant unique (EC-YYYY-NNNNNN) | Identifiant écriture |

### **Modèles Utilisés**

| Modèle | Namespace | Description | Utilisé pour |
|--------|-----------|-------------|--------------|
| `Facture` | `Asnec\Comptabilite\App\Models\Facture` | Modèle de facture | Facture source |
| `EcritureComptable` | `Asnec\Comptabilite\App\Models\EcritureComptable` | Modèle d'écriture comptable | Écriture générée |
| `LigneEcritureComptable` | `Asnec\Comptabilite\App\Models\LigneEcritureComptable` | Modèle de ligne d'écriture | Lignes de l'écriture |
| `JournalComptable` | `Asnec\Comptabilite\App\Models\JournalComptable` | Modèle de journal comptable | Journal "AC" ou "VE" |
| `ExerciceComptable` | `Asnec\Comptabilite\App\Models\ExerciceComptable` | Modèle d'exercice comptable | Exercice comptable |
| `Entreprise` | `Asnec\Comptabilite\App\Models\Entreprise` | Modèle d'entreprise | Entreprise propriétaire |
| `Tiers` | `Asnec\Crm\App\Models\Tiers` | Modèle de tiers | Client ou fournisseur |
| `CategoriePrestation` | `Asnec\Referentiels\App\Models\CategoriePrestation` | Modèle de catégorie | Comptes par catégorie |
| `Taxe` | `Asnec\Referentiels\App\Models\Taxe` | Modèle de taxe | Taxes appliquées |

**Responsabilités:**
- Vérification de la facture (type, tiers, dates, numéro) - `verifierFacture()`
- Détection automatique du type (achat ou vente selon le tiers) - `genererEcritureComptable()`
- Résolution des comptes comptables selon la hiérarchie - Méthodes `resoudre*()`
- Récupération du journal comptable approprié ("AC" pour achats, "VE" pour ventes) - `getJournalAchat()`, `getJournalVente()`
- Détermination de l'exercice comptable - `getExerciceComptable()`
- Création de l'écriture comptable avec la logique appropriée - `creerEcriture()`
- Création de toutes les lignes d'écriture (débit/crédit selon achat/vente) - `creerLignesEcriture()`
- Vérification de l'équilibre - `verifierEquilibre()`

### **Intégration dans le Workflow**

**Classe:** `Asnec\Comptabilite\App\Services\Facture\FactureEtatService`

**Fichier:** `modules/comptabilite/src/App/Services/Facture/FactureEtatService.php`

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

**Classe/Méthode responsable :** `FactureEcritureComptableService::creerEcriture()`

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
| `montant_non_lettre` | Calculé | Montant non lettré : <br>- **Factures clients (vente)** : `total_debit` (montant de la ligne client en DÉBIT)<br>- **Factures fournisseurs (achat)** : `total_credit` (montant de la ligne fournisseur en CRÉDIT) |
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

**Classe/Méthode responsable :** `FactureEcritureComptableService::creerLignesEcriture()`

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

**Classe/Méthode responsable :** `FactureEcritureComptableService::genererEcritureComptable()` (branche `if ($isAchat)`)  
**Résolution compte :** `resoudreCompteFournisseur()`  
**Résolution lignes :** `resoudreLignesCharge()` et `resoudreLignesTaxes(..., 'achat')`  
**Création lignes :** `creerLignesEcriture()` avec `$isAchat = true`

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
Libellé: "{nom_taxe} ({code_taxe})" (ex: "TVA 18% (TVA-18)", "Centimes Additionnels 5% (CA-5)")
Taxe ID: taxe.id
```

**Logique d'achat :** Les taxes récupérables (TVA déductible, centimes additionnels, etc.) sont débitées car elles augmentent l'actif de l'entreprise (créances sur l'État).

**Note :** 
- **Toutes les taxes** sont prises en compte (pas seulement TVA), si `est_comptabilisable = true`
- Pour les **achats** : **TOUTES les taxes récupérables** (TVA, CA, etc.) utilisent `compte_deduction_id`
- **Détermination du compte :** 
  - Si `taxe.compte_deduction_id` est défini → utilise ce compte
  - Si taxe enfant sans compte → utilise `taxe_parente.compte_deduction_id`
  - Si TVA sans compte → utilise `entreprise.compte_tva_deductible_par_defaut_id`
  - Sinon → **ERREUR** (bloque la validation pour TOUTES les taxes récupérables, pas seulement TVA)
- Les taxes sont **regroupées par taxe_id + compte_id** (même taxe + même compte = une seule ligne)
- Le montant est la somme de toutes les occurrences de cette taxe sur toutes les prestations
- **Comportement Odoo/Sage** : Une seule ligne par taxe unique, même si elle apparaît sur plusieurs prestations
- Si une taxe parente a `est_comptabilisable = false`, toutes ses taxes enfants sont aussi ignorées
- Les taxes enfants utilisent le compte de leur parent si elles n'ont pas de compte défini
- Format du libellé : `{nom_taxe} ({code_taxe})` (ex: "TVA 18% (TVA-18)", "Centimes Additionnels 5% (CA-5)")

---

## 📊 FACTURES CLIENTS (Ventes)

**Classe/Méthode responsable :** `FactureEcritureComptableService::genererEcritureComptable()` (branche `else` pour ventes)  
**Résolution compte :** `resoudreCompteClient()`  
**Résolution lignes :** `resoudreLignesVente()` et `resoudreLignesTaxes(..., 'vente')`  
**Création lignes :** `creerLignesEcriture()` avec `$isAchat = false`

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
Libellé: "{nom_taxe} ({code_taxe})" (ex: "TVA 18% (TVA-18)", "Centimes Additionnels 5% (CA-5)")
Taxe ID: taxe.id
```

**Logique de vente :** Les taxes collectées (TVA collectée, centimes additionnels, etc.) sont créditées car elles représentent une dette envers l'État.

**Note :**
- **Détermination du compte :**
  - Si `taxe.compte_collecte_id` est défini → utilise ce compte
  - Si taxe enfant sans compte → utilise `taxe_parente.compte_collecte_id`
  - Si TVA sans compte → utilise `entreprise.compte_tva_collectee_par_defaut_id`
  - Sinon → **IGNORÉE** (taxe non comptabilisée, log et continue)

**Note :** 
- **Toutes les taxes** sont prises en compte (pas seulement TVA), si `est_comptabilisable = true`
- Pour les **ventes** : Toutes les taxes utilisent `compte_collecte_id` (TVA collectée, etc.)
- Les taxes sont **regroupées par taxe_id + compte_id** (même taxe + même compte = une seule ligne)
- Le montant est la somme de toutes les occurrences de cette taxe sur toutes les prestations
- **Comportement Odoo/Sage** : Une seule ligne par taxe unique, même si elle apparaît sur plusieurs prestations
- Si une taxe parente a `est_comptabilisable = false`, toutes ses taxes enfants sont aussi ignorées
- Les taxes enfants utilisent le compte de leur parent si elles n'ont pas de compte défini
- Format du libellé : `{nom_taxe} ({code_taxe})` (ex: "TVA 18% (TVA-18)", "Centimes Additionnels 5% (CA-5)")

---

## 🔍 Hiérarchie de Résolution des Comptes

### **Principe**

Le système applique une logique de **hiérarchie en cascade** pour déterminer quel compte comptable utiliser. Cette hiérarchie garantit la flexibilité tout en maintenant des valeurs par défaut.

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
         │   ├─> 1️⃣ Vérifier si taxe.est_comptabilisable = true
         │   │   ├─ Si false → Ignorer cette taxe (pas de ligne d'écriture)
         │   │   └─ Si true → Passer à l'étape 2
         │   │
         │   ├─> 2️⃣ taxe.compte_deduction_id
         │   │   └─> ✅ Utilisé si défini
         │   │
         │   ├─> 3️⃣ taxe_parente.compte_deduction_id (si taxe enfant)
         │   │   └─> ✅ Utilisé si taxe enfant sans compte
         │   │
         │   ├─> 4️⃣ entreprise.compte_tva_deductible_par_defaut_id
         │   │   └─> ✅ Utilisé si TVA et pas de compte sur taxe
         │   │
         │   └─> 5️⃣ ❌ ERREUR si aucun compte trouvé
         │
         └─> VENTE (toutes taxes)
             │
             ├─> 1️⃣ Vérifier si taxe.est_comptabilisable = true
             │   ├─ Si false → Ignorer cette taxe
             │   └─ Si true → Passer à l'étape 2
             │
             ├─> 2️⃣ taxe.compte_collecte_id
             │   └─> ✅ Utilisé si défini
             │
             ├─> 3️⃣ taxe_parente.compte_collecte_id (si taxe enfant)
             │   └─> ✅ Utilisé si taxe enfant sans compte
             │
             ├─> 4️⃣ entreprise.compte_tva_collectee_par_defaut_id
             │   └─> ✅ Utilisé si TVA et pas de compte sur taxe
             │
             └─> 5️⃣ ⚠️ IGNORÉE si aucun compte trouvé (non-TVA)
```

### **Résolution du Compte de Taxe (4xxx)**

**Pour les ACHATS (Factures Fournisseurs) :**

```
1. Vérifier si taxe.est_comptabilisable = true
   ├─ Si false → Ignorer cette taxe (pas de ligne d'écriture)
   └─ Si true → Passer à l'étape 2

2. Utiliser taxe.compte_deduction_id (toutes taxes récupérables)
   ├─ Si défini → Utiliser ce compte ✅
   └─ Sinon → Passer à l'étape 3

3. Si taxe enfant → Utiliser compte de la taxe parente
   ├─ Si défini → Utiliser ce compte ✅
   └─ Sinon → Passer à l'étape 4

4. Si TVA → Utiliser entreprise.compte_tva_deductible_par_defaut_id
   ├─ Si défini → Utiliser ce compte ✅
   └─ Sinon → ERREUR BLOQUANTE ❌
```

**Note :** La détermination se base sur la présence de `compte_deduction_id`. Si une taxe a `compte_deduction_id`, elle est considérée comme récupérable en achat.

**Pour les VENTES (Factures Clients) :**

```
1. Vérifier si taxe.est_comptabilisable = true
   ├─ Si false → Ignorer cette taxe
   └─ Si true → Passer à l'étape 2

2. Toujours utiliser taxe.compte_collecte_id (taxes collectées)
   ├─ Si défini → Utiliser ce compte ✅
   └─ Sinon → Passer à l'étape 3

3. Si taxe enfant → Utiliser compte de la taxe parente
   ├─ Si défini → Utiliser ce compte ✅
   └─ Sinon → Passer à l'étape 4

4. Si TVA → Utiliser entreprise.compte_tva_collectee_par_defaut_id
   ├─ Si défini → Utiliser ce compte ✅
   └─ Sinon → IGNORÉE (taxe non comptabilisée, log et continue)
```

### **Schéma Visuel - Hiérarchie Compte d'Achat**

```
┌─────────────────────────────────────────────────────────────┐
│         HIÉRARCHIE DE RÉSOLUTION - COMPTE D'ACHAT           │
└─────────────────────────────────────────────────────────────┘

                    Prestation
                        ↓
              Catégorie Prestation
                        ↓
        ┌───────────────┴───────────────┐
        │                               │
compte_plan_comptable_achat_id      Pas défini
        │                               ↓
    ✅ UTILISER                    Entreprise
                                            ↓
                        ┌───────────────────┴─────────┐
                        │                             │
        compte_achat_par_defaut_id              Pas défini
                        │                             ↓
                    ⚠️ UTILISER                  ❌ ERREUR
                 (Moins spécifique)            (Bloquant)
```

### **Résolution du Compte Fournisseur (401xxx)**

```
1. tiers.compte_fournisseur_id (priorité absolue)
   ├─ Si défini → Utiliser ce compte ✅
   └─ Sinon → Passer au niveau 2

2. entreprise.compte_fournisseur_par_defaut_id
   ├─ Si défini → Utiliser ce compte ⚠️
   └─ Sinon → ERREUR BLOQUANTE ❌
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

### **Résolution du Compte d'Achat (6xxx)**

```
1. categorie_prestation.compte_plan_comptable_achat_id
   ├─ Si défini → Utiliser ce compte ✅
   └─ Sinon → Passer au niveau 2

2. entreprise.compte_achat_par_defaut_id
   ├─ Si défini → Utiliser ce compte ⚠️
   └─ Sinon → ERREUR BLOQUANTE ❌
```

**Note :** Le compte est résolu depuis la catégorie de la prestation, pas directement depuis la prestation.

### **2. Compte Charge (par prestation)**

**Classe/Méthode responsable :** `FactureEcritureComptableService::resoudreLignesCharge()`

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

### **3. Compte Taxe (par taxe)**

**Classe/Méthode responsable :** `FactureEcritureComptableService::resoudreLignesTaxes($facture, $entreprise, 'achat')`

**Logique de détermination du compte :**

Pour les **ACHATS**, toutes les taxes récupérables (TVA, CA, etc.) utilisent `compte_deduction_id` :
- Les taxes récupérables sont des créances sur l'État (actif) → elles vont en DÉBIT
- **Toutes les taxes récupérables** (pas seulement TVA) utilisent `compte_deduction_id`

**Ordre de priorité :**
```
1. taxe.compte_deduction_id
   └─> Si défini → ✅ Utilise ce compte
   
2. taxe_parente.compte_deduction_id (si taxe enfant)
   └─> Si défini → ✅ Utilise le compte du parent
   
3. entreprise.compte_tva_deductible_par_defaut_id (pour TVA uniquement)
   └─> Si défini → ✅ Utilise ce compte par défaut
   
4. Sinon → ❌ ERREUR (bloque la validation pour TOUTES les taxes récupérables)
```

**Exemples de taxes récupérables en achat :**
- **TVA 18%** : `est_comptabilisable = true`, `compte_deduction_id = 4451` → DÉBIT
- **CA 5%** : `est_comptabilisable = true`, `compte_deduction_id = 4452` → DÉBIT
- **TVA 0%** : `est_comptabilisable = true`, `compte_deduction_id = 4451` → DÉBIT

**Note importante :** 
- La détermination se base sur la **présence de `compte_deduction_id`** sur la taxe
- Si une taxe a `compte_deduction_id`, elle est considérée comme récupérable en achat
- Les Centimes Additionnels (CA) sont **récupérables** comme la TVA et doivent avoir `compte_deduction_id` configuré
- **TOUTES les taxes récupérables** (TVA, CA, etc.) sans `compte_deduction_id` génèrent une **ERREUR** qui bloque la validation

**Messages d'erreur :**
```
Pour TVA :
"Le compte TVA déductible n'est pas défini pour la taxe '{nom_taxe}' (code: {code_taxe}). 
Veuillez configurer le compte de déduction sur la taxe 
ou définir un compte TVA déductible par défaut sur l'entreprise."

Pour autres taxes récupérables (CA, etc.) :
"Le compte de déduction n'est pas défini pour la taxe récupérable '{nom_taxe}' (code: {code_taxe}). 
Veuillez configurer le compte de déduction sur la taxe. 
En achat, toutes les taxes récupérables (TVA, CA, etc.) doivent utiliser compte_deduction_id."
```

### **Résolution du Compte Client (411xxx)**

```
1. tiers.compte_client_id (priorité absolue)
   ├─ Si défini → Utiliser ce compte ✅
   └─ Sinon → Passer au niveau 2

2. entreprise.compte_client_par_defaut_id
   ├─ Si défini → Utiliser ce compte ⚠️
   └─ Sinon → ERREUR BLOQUANTE ❌
```

### **Résolution du Compte de Vente (7xxx)**

```
1. categorie_prestation.compte_plan_comptable_vente_id
   ├─ Si défini → Utiliser ce compte ✅
   └─ Sinon → Passer au niveau 2

2. entreprise.compte_vente_par_defaut_id
   ├─ Si défini → Utiliser ce compte ⚠️
   └─ Sinon → ERREUR BLOQUANTE ❌
```

**Note :** Le compte est résolu depuis la catégorie de la prestation, pas directement depuis la prestation.

### **FACTURES CLIENTS (Ventes)**

**Classe/Méthode responsable :** `FactureEcritureComptableService::genererEcritureComptable()` (branche `else` pour ventes)

### **1. Compte Client**

**Classe/Méthode responsable :** `FactureEcritureComptableService::resoudreCompteClient()`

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

**Classe/Méthode responsable :** `FactureEcritureComptableService::resoudreLignesVente()`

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

**Classe/Méthode responsable :** `FactureEcritureComptableService::resoudreLignesTaxes($facture, $entreprise, 'vente')`

**Logique de détermination du compte :**

Pour les **VENTES**, toutes les taxes (TVA, CA, etc.) utilisent `compte_collecte_id` :
- Les taxes collectées sont des dettes envers l'État (passif) → elles vont en CRÉDIT
- **Toutes les taxes** utilisent `compte_collecte_id` en vente

**Filtre préalable :**
```
✅ taxe.est_comptabilisable = true (sinon ignorée)
✅ Si taxe enfant → vérifie aussi que taxe parente.est_comptabilisable = true
   └─> Si parent non comptabilisable → ignore aussi les enfants
```

**Ordre de priorité pour toutes taxes (VENTE) :**
```
1. taxe.compte_collecte_id
   └─> Si défini → ✅ Utilise ce compte
   
2. Si taxe enfant → taxe_parente.compte_collecte_id
   └─> Si taxe enfant sans compte → ✅ Utilise le compte du parent
   
3. Si TVA et pas défini → entreprise.compte_tva_collectee_par_defaut_id
   └─> Si TVA → ✅ Utilise le compte par défaut de l'entreprise
   
4. Sinon → ⚠️ IGNORÉE (taxe non comptabilisée, log et continue)
```

**Exemples de taxes en vente :**
- **TVA 18%** : `est_comptabilisable = true`, `compte_collecte_id = 443` → CRÉDIT
- **CA 5%** : `est_comptabilisable = true`, `compte_collecte_id = 4452` → CRÉDIT
- **TVA 0%** : `est_comptabilisable = true`, `compte_collecte_id = 443` → CRÉDIT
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
4. ✅ **Date facture** : Obligatoire (générée automatiquement si manquante lors de la validation)
5. ✅ **Numéro facture** : Obligatoire (généré automatiquement si manquant lors de la validation)
6. ✅ **Prestations** : Au moins une prestation requise
7. ✅ **État brouillon** : Ne peut pas valider un document déjà validé

**Note importante - Génération automatique du numéro de facture :**

Le `numero_facture` est généré automatiquement lors de la validation dans deux cas :

1. **Conversion de proforma en facture** :
   - Si le document est de type `proforma`, il est converti en `facture` lors de la validation
   - Le `numero_facture` est généré automatiquement si non défini

2. **Facture déjà convertie par acompte** :
   - Si la facture a été convertie de `proforma` en `facture` lors du paiement par acompte complet
   - Le `numero_facture` n'est pas généré lors de la conversion (validation interne non forcée)
   - Lors de la validation manuelle ultérieure, le `numero_facture` est généré automatiquement si manquant

**Cas particulier - Génération d'écriture pour acomptes :**

Pour les acomptes, l'écriture comptable de la facture peut être générée automatiquement **même si la facture n'est pas validée** (`etat_validation_interne != 'valide_par_hierarchie'`). Cela permet de comptabiliser les paiements par acompte avant la validation formelle de la facture.

### **Pendant la Génération**

**Classe/Méthode responsable :** `FactureEcritureComptableService::genererEcritureComptable()` (méthodes privées appelées)

**Pour ACHATS (factures fournisseurs) :**
8. ✅ **Compte fournisseur** : Doit être défini (tiers ou entreprise) - `resoudreCompteFournisseur()`
9. ✅ **Compte charge** : Doit être défini pour chaque catégorie (catégorie ou entreprise par défaut) - `resoudreLignesCharge()`
10. ✅ **Compte taxes** : Doit être défini pour chaque taxe comptabilisable - `resoudreLignesTaxes(..., 'achat')`
    - Toutes les taxes avec `est_comptabilisable = true` sont prises en compte
    - **TOUTES les taxes récupérables** (TVA, CA, etc.) : `compte_deduction_id` (taxe, parent, ou entreprise par défaut pour TVA)
    - Logique : En achat, toutes les taxes récupérables sont des créances sur l'État → elles vont en DÉBIT
    - Si taxe parente a `est_comptabilisable = false`, les enfants sont aussi ignorés
11. ✅ **Journal "AC"** : Doit exister et être actif - `getJournalAchat()`
12. ✅ **Équilibre** : Total Débit (Charges HT + Taxes) = Total Crédit (Fournisseur TTC) (tolérance 0.01€) - `verifierEquilibre()`

**Pour VENTES (factures clients) :**
8. ✅ **Compte client** : Doit être défini (tiers ou entreprise) - `resoudreCompteClient()`
9. ✅ **Compte vente** : Doit être défini pour chaque catégorie (catégorie ou entreprise par défaut) - `resoudreLignesVente()`
10. ✅ **Compte taxes** : Doit être défini pour chaque taxe comptabilisable - `resoudreLignesTaxes(..., 'vente')`
    - Toutes les taxes avec `est_comptabilisable = true` sont prises en compte
    - Toutes les taxes (y compris TVA) : `compte_collecte_id` (taxe, parent, ou entreprise par défaut pour TVA)
    - Si taxe parente a `est_comptabilisable = false`, les enfants sont aussi ignorés
11. ✅ **Journal "VE"** : Doit exister et être actif - `getJournalVente()`
12. ✅ **Équilibre** : Total Débit (Client TTC) = Total Crédit (Produits HT + Taxes) (tolérance 0.01€) - `verifierEquilibre()`

**Commun :**
- Le montant TTC est calculé depuis les prestations et taxes comptabilisées, pas depuis `facture.montant_ttc`

---

## 🚨 Gestion des Erreurs

### **Erreurs Bloquantes (Empêchent la validation)**

| Code | Message d'erreur | Cause | Solution |
|------|------------------|-------|----------|
| **ERR_COMPTE_001** | "Aucun compte fournisseur trouvé" | Ni le tiers ni l'entreprise n'ont de compte fournisseur | Configurer `compte_fournisseur_id` sur le tiers OU `compte_fournisseur_par_defaut_id` sur l'entreprise |
| **ERR_COMPTE_002** | "Aucun compte client trouvé" | Ni le tiers ni l'entreprise n'ont de compte client | Configurer `compte_client_id` sur le tiers OU `compte_client_par_defaut_id` sur l'entreprise |
| **ERR_COMPTE_003** | "Aucun compte d'achat trouvé pour la prestation {id}" | Ni la catégorie, ni l'entreprise n'ont de compte d'achat | Configurer `compte_plan_comptable_achat_id` sur la catégorie OU `compte_achat_par_defaut_id` sur l'entreprise |
| **ERR_COMPTE_004** | "Aucun compte de vente trouvé pour la prestation {id}" | Ni la catégorie, ni l'entreprise n'ont de compte de vente | Configurer `compte_plan_comptable_vente_id` sur la catégorie OU `compte_vente_par_defaut_id` sur l'entreprise |
| **ERR_TAXE_001** | "Le compte de déduction n'est pas défini pour la taxe récupérable '{nom}' (code: {code})" | La taxe récupérable n'a ni `compte_deduction_id` ni compte parent ni compte par défaut | Configurer `compte_deduction_id` sur la taxe (ou sur le parent si taxe enfant)<br>Pour TVA uniquement : configurer `compte_tva_deductible_par_defaut_id` sur l'entreprise |
| **ERR_JOURNAL_001** | "Journal comptable '{code}' introuvable" | Le journal "AC" ou "VE" n'existe pas ou n'est pas actif | Créer le journal manquant et s'assurer qu'il est actif |
| **ERR_EXERCICE_001** | "Aucun exercice comptable pour la date {date}" | Aucun exercice ne couvre la date de la facture | Créer un exercice comptable pour la date de la facture |
| **ERR_EQUILIBRE_001** | "Écriture déséquilibrée: Débit {X} ≠ Crédit {Y}" | Erreur de calcul (bug) | Contacter le support technique |
| **ERR_010** | "La prestation '{nom}' n'a pas de catégorie associée" | Une prestation n'a pas de catégorie associée | Associer une catégorie à la prestation pour déterminer le compte comptable |

### **Avertissements (Non Bloquants)**

| Code | Message | Impact | Recommandation |
|------|---------|--------|----------------|
| **WARN_TAXE_001** | "Taxe {code} ignorée: non comptabilisable" | Taxe non incluse dans l'écriture | Normal si `est_comptabilisable = false` |
| **WARN_TAXE_002** | "Taxe {code} ignorée: pas de compte défini" | Taxe non comptabilisée (pour taxes non-TVA en vente) | Configurer un compte si besoin |
| **WARN_COMPTE_001** | "Utilisation du compte par défaut de l'entreprise" | Moins de précision comptable | Configurer des comptes spécifiques sur les catégories ou tiers |
| **WARN_004** | "Exercice comptable non trouvé (écriture sans exercice)" | Aucun exercice ne couvre la date, l'écriture est créée sans exercice | L'écriture est créée mais sans exercice associé (nullable) |

### **Schéma de Gestion des Erreurs**

```
┌─────────────────────────────────────────────────────────────┐
│              VALIDATION FACTURE                             │
└─────────────────────────────────────────────────────────────┘
                        ↓
            ┌───────────┴───────────┐
            │  Génération Écriture  │
            └───────────┬───────────┘
                        ↓
        ┌───────────────┴───────────────┐
        │                               │
    Erreur Bloquante              Tout OK
        │                               │
        ↓                               ↓
┌───────────────────┐         ┌──────────────────┐
│ ❌ ROLLBACK       │         │ ✅ COMMIT         │
│ - Annuler tout    │         │ - Sauvegarder    │
│ - Message erreur  │         │ - Historique     │
│ - Log détaillé    │         │ - Notifications  │
└───────────────────┘         └──────────────────┘
```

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

**Classe principale :** `FactureEcritureComptableService`  
**Méthode principale :** `genererEcritureComptable()`  
**Intégration :** `FactureEtatService::validateInterne()`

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
   ├─> Si proforma → Convertit en facture
   │   └──> Génère numero_facture si manquant
   ├─> Si facture sans numero_facture → Génère numero_facture automatiquement
   │   └──> Cas: Facture convertie par acompte
   ├─> Met à jour: etat_validation_interne = 'valide_par_hierarchie'
   └─> Si facture (fournisseur ou client):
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

**Exemple 1 : Facture avec taxes récupérables (TVA et CA) :**
```
Facture avec :
- Charges HT: 630 000 FCFA
- TVA 18%: 113 400 FCFA (est_comptabilisable: true, compte_deduction_id: 4451)
- CA 5%: 5 670 FCFA (est_comptabilisable: true, compte_deduction_id: 4452)
- Total TTC facture: 749 070 FCFA

Écriture générée :
- Débit Achats: 630 000 FCFA
- Débit TVA récupérable (4451): 113 400 FCFA
- Débit CA récupérables (4452): 5 670 FCFA
- Crédit Fournisseur: 749 070 FCFA (630 000 + 113 400 + 5 670)
- ✅ ÉQUILIBRÉE (Débit = Crédit = 749 070 FCFA)
```

**Exemple 2 : Facture avec taxe non comptabilisable (retenue à la source) :**
```
Facture avec :
- Charges HT: 630 000 FCFA
- TVA 18%: 113 400 FCFA (est_comptabilisable: true)
- CA 5%: 5 670 FCFA (est_comptabilisable: true)
- Retenue à la source 1%: 6 300 FCFA (est_comptabilisable: false)
- Total TTC facture: 742 770 FCFA (749 070 - 6 300)

Écriture générée :
- Débit Achats: 630 000 FCFA
- Débit TVA récupérable: 113 400 FCFA
- Débit CA récupérables: 5 670 FCFA
- Crédit Fournisseur: 749 070 FCFA (net à payer au fournisseur)
- ✅ ÉQUILIBRÉE (Débit = Crédit = 749 070 FCFA)

Note : La retenue à la source (6 300 FCFA) sera enregistrée séparément 
dans une autre écriture (État, retenue à la source à reverser).
```

**Workflow complet avec retenue à la source :**

```
1️⃣ Validation de la facture → Écriture de facture (749 070 FCFA au crédit fournisseur)

2️⃣ Comptabilisation de la retenue → Écriture de retenue :
   - DÉBIT Fournisseur (401) : 6 300 FCFA
   - CRÉDIT État, RAS (447) : 6 300 FCFA
   
   Nouveau solde fournisseur : 749 070 - 6 300 = 742 770 FCFA

3️⃣ Paiement au fournisseur → Écriture de paiement :
   - DÉBIT Fournisseur (401) : 742 770 FCFA
   - CRÉDIT Banque (521) : 742 770 FCFA
   
   Solde final fournisseur : 0 FCFA ✅

4️⃣ Reversement de la retenue à l'État (ultérieurement) :
   - DÉBIT État, RAS (447) : 6 300 FCFA
   - CRÉDIT Banque (521) : 6 300 FCFA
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

### **Statuts de Lettrage Possibles**

| Statut | Condition | Description |
|--------|-----------|-------------|
| `non_lettre` | `montant_lettre = 0` | Aucun paiement reçu/effectué |
| `partiel` | `0 < montant_lettre < montant_non_lettre` (ou `montant_lettre > 0 AND montant_non_lettre > 0`) | Paiement partiel |
| `lettre` | `montant_lettre = montant_non_lettre` (ou `montant_lettre = total_debit` pour facture client, `montant_lettre = total_credit` pour facture fournisseur) | Entièrement payé |

**Transitions de statuts :**
```
non_lettre → partiel → lettre
    │          │          │
    └──────────┴──────────┘
         (selon montant_lettre)
```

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

Après paiement complet de 60 000€ :
- montant_lettre: 60 000€
- montant_non_lettre: 0€ (60 000 - 60 000)
- statut_lettrage: 'lettre'
```

---

## 🔄 Évolutions Futures

### **À Implémenter (Hors Scope Actuel)**

- [ ] **Réductions/Remises** : Comptabilisation des réductions
- [x] **Factures Clients** : Génération pour factures clients (journal "VE") ✅ FAIT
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

## ❓ FAQ - Questions Fréquentes

### **Q1 : Que faire si une écriture est déséquilibrée ?**

**R :** C'est un bug. Vérifiez :

1. Les calculs de taxes (montant_taxe)
2. Les montants de prestations (montant_prestation × quantity)
3. Les taxes avec `est_comptabilisable = true` mais sans compte défini
4. Consultez les logs Laravel pour identifier la cause exacte

### **Q2 : Peut-on modifier une facture après validation ?**

**R :** Non, une fois validée, la facture génère une écriture comptable qui ne peut pas être modifiée (principe d'intangibilité). Si une correction est nécessaire :

- Annuler la facture (génère une écriture d'extourne)
- Créer une nouvelle facture corrigée

### **Q3 : Que se passe-t-il si un compte est manquant ?**

**R :** La validation est **bloquée** avec un message d'erreur explicite. Vous devez configurer le compte manquant :

- Sur le tiers (priorité 1)
- Sur la catégorie de prestation (priorité 2)
- Sur l'entreprise (priorité 3, par défaut)

### **Q4 : Les Centimes Additionnels sont-ils toujours récupérables ?**

**R :** Oui, dans tous les pays OHADA où ils existent, les CA sont récupérables comme la TVA. Configurez toujours :

- `est_comptabilisable = true`
- `compte_deduction_id = 4452` (ou équivalent)

### **Q5 : Comment gérer les retenues à la source ?**

**R :** Les retenues ont `est_comptabilisable = false` car elles ne font pas partie de l'écriture de facture. Elles sont enregistrées dans une écriture séparée qui :

- Débite le compte fournisseur
- Crédite le compte État (447)

### **Q6 : Quelle est la différence entre facture fournisseur et facture client ?**

**R :** La logique comptable est **inversée** :

| | Facture Fournisseur | Facture Client |
|---|---------------------|----------------|
| **Tiers** | CRÉDIT (dette) | DÉBIT (créance) |
| **Charges/Produits** | DÉBIT (charges) | CRÉDIT (produits) |
| **Taxes** | DÉBIT (récupérables) | CRÉDIT (collectées) |
| **Journal** | AC (Achats) | VE (Ventes) |

### **Q7 : Combien de temps faut-il pour générer une écriture ?**

**R :** Performance attendue :

- Facture simple (5 lignes) : < 200ms
- Facture complexe (20 lignes) : < 500ms
- Si > 1s → Vérifier les index de base de données

### **Q8 : Peut-on avoir plusieurs taxes sur une même prestation ?**

**R :** Oui, absolument. Exemple courant :

- TVA 18%
- Centimes Additionnels 5% (calculés sur la TVA)

Chaque taxe génère une ligne d'écriture séparée si `est_comptabilisable = true`.

### **Q9 : Que se passe-t-il si une facture est payée par acompte avant validation ?**

**R :** Le système gère ce cas de manière flexible :

1. **Lors du paiement par acompte complet** :
   - La facture `proforma` est convertie automatiquement en `facture`
   - La validation interne n'est **PAS** forcée (`etat_validation_interne` reste `brouillon`)
   - Le `numero_facture` n'est **PAS** généré lors de la conversion
   - L'écriture comptable de la facture peut être générée automatiquement même si non validée

2. **Lors de la validation ultérieure** :
   - Le `numero_facture` est généré automatiquement si manquant
   - L'écriture comptable est générée si elle n'existe pas déjà
   - La facture peut être validée même si déjà payée

**Avantage :** Permet de payer par acompte sans attendre la validation formelle, tout en conservant la possibilité de valider ultérieurement.

### **Q10 : Pourquoi le numero_facture n'est-il pas généré lors de la conversion par acompte ?**

**R :** Pour respecter le workflow métier :

- La génération du `numero_facture` est liée à la validation interne de la facture
- Lors du paiement par acompte, la validation interne n'est pas forcée (l'utilisateur peut valider manuellement plus tard)
- Le `numero_facture` est généré automatiquement lors de la validation manuelle si manquant
- Cela garantit que le numéro de facture est toujours généré au bon moment (lors de la validation)

---

## 📝 Changelog

### **Décembre 2024 - Version 3.1**

**Nouvelles fonctionnalités :**
- ✅ Génération automatique du `numero_facture` lors de la validation si manquant
- ✅ Support des factures converties par acompte (proforma → facture sans validation forcée)
- ✅ Génération d'écriture comptable pour acomptes même si la facture n'est pas validée
- ✅ Validation manuelle possible même si la facture est déjà payée par acompte

**Améliorations :**
- Le `numero_facture` est généré automatiquement lors de la validation dans deux cas :
  1. Conversion de proforma en facture lors de la validation
  2. Facture déjà convertie par acompte sans numero_facture
- La validation interne n'est plus forcée lors du paiement par acompte
- L'écriture comptable de la facture peut être générée lors du paiement par acompte même si la facture n'est pas validée

**Cas d'usage :**
- Permet de payer par acompte une facture proforma sans validation préalable
- La facture peut être validée ultérieurement même si déjà payée
- Le `numero_facture` est généré automatiquement lors de la validation si manquant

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
