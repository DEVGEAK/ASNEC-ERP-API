# Documentation - Génération Automatique des Écritures Comptables

## 📋 Vue d'Ensemble

Le système génère automatiquement une écriture comptable lors de la **validation interne** d'une **facture fournisseur**. Cette fonctionnalité garantit la traçabilité comptable complète et conforme aux normes comptables.

---

## 🎯 Objectif

Lorsqu'une facture fournisseur est validée par la hiérarchie, le système :
1. ✅ Crée automatiquement une écriture comptable dans le journal "Achats" (AC)
2. ✅ Génère toutes les lignes d'écriture nécessaires (Fournisseur, Charges, TVA)
3. ✅ Vérifie l'équilibre comptable (Débit = Crédit)
4. ✅ Bloque la validation si un compte comptable est manquant
5. ✅ Enregistre l'historique avec référence à l'écriture créée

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
- Résolution des comptes comptables selon la hiérarchie
- Récupération du journal comptable "AC" (Achats)
- Détermination de l'exercice comptable
- Création de l'écriture comptable
- Création de toutes les lignes d'écriture
- Vérification de l'équilibre

### **Intégration dans le Workflow**

**Fichier:** `src/App/Services/Facture/FactureEtatService.php`

**Méthode:** `validateInterne()`

**Flux:**
```php
1. Vérifier que le document est en brouillon
2. Mettre à jour l'état de validation
3. Si facture fournisseur:
   └─> Appeler FactureEcritureComptableService::genererEcritureComptable()
4. Logger dans l'historique
```

---

## 📊 Structure de l'Écriture Générée

### **Écriture Comptable**

| Champ | Source | Description |
|-------|--------|-------------|
| `identifiant` | Généré | Format: `EC-YYYY-NNNNNN` (ex: EC-2024-000001) |
| `entreprise_id` | `tiers->entreprise_id` ou entreprise principale | Entreprise propriétaire |
| `journal_id` | Journal "AC" | Journal des Achats |
| `exercice_id` | Déterminé depuis `date_facture` | Exercice comptable |
| `facture_id` | `facture->id` | Référence à la facture |
| `numero_piece` | `facture->numero_facture` | Numéro de pièce justificative |
| `date_comptable` | `facture->date_facture` | Date comptable |
| `date_piece` | `facture->date_facture` | Date de la pièce |
| `libelle` | Généré | "Facture {tiers} - {numero_facture}" |
| `statut` | `'validee'` | Écriture déjà validée |
| `piece_justificative` | `facture->numero_facture` | Référence pièce |
| `type_piece` | `'facture_fournisseur'` | Type de document |

### **Lignes d'Écriture**

#### **LIGNE 1 - DÉBIT (Fournisseur)**
```
Compte: tiers.compte_fournisseur_id OU entreprise.compte_fournisseur_par_defaut_id
Débit: facture.montant_ttc
Crédit: 0
Libellé: "Facture {numero_facture}"
```

#### **LIGNES 2-N - CRÉDIT (Charges par prestation)**
```
Compte: categorie_prestation.compte_plan_comptable_achat_id
        └─> Si vide → entreprise.compte_achat_par_defaut_id
Débit: 0
Crédit: facture_prestation.montant_ht
Libellé: "{prestation.nom}"
Prestation ID: prestation.id
```

**Note :** Une ligne est créée pour chaque prestation. Si la catégorie n'a pas de compte défini, le compte par défaut de l'entreprise est utilisé.

#### **LIGNES TVA - CRÉDIT (TVA déductible)**
```
Filtre: Seules les taxes avec "TVA" dans code_taxe sont prises en compte
Compte: taxe.compte_deduction_id
        └─> Si vide → entreprise.compte_tva_deductible_par_defaut_id
Débit: 0
Crédit: facture_taxe.montant_taxe (regroupé par compte)
Libellé: "TVA {nom_taxe} {taux}%"
Taxe ID: taxe.id
```

**Note :** Les taxes sont filtrées pour ne garder que celles dont le `code_taxe` contient "TVA" (insensible à la casse). Les taxes sont regroupées par compte TVA (une ligne par compte unique).

---

## 🔍 Hiérarchie de Résolution des Comptes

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

### **3. Compte TVA (par taxe)**

**Filtre préalable :**
```
✅ Seules les taxes dont le code_taxe contient "TVA" sont prises en compte
   └─> Vérification insensible à la casse (ex: "TVA18", "tva_20", "TVA_NORMALE")
   └─> Les autres taxes (IS, autres impôts) sont ignorées
```

**Ordre de priorité :**
```
1. taxe.compte_deduction_id
   └─> Si défini → ✅ Utilise ce compte
   
2. entreprise.compte_tva_deductible_par_defaut_id
   └─> Si vide sur la taxe → ✅ Utilise le compte par défaut de l'entreprise
   
3. Sinon → ❌ ERREUR (bloque la validation)
```

**Logique :**
- Seules les taxes avec "TVA" dans leur `code_taxe` sont comptabilisées
- Les taxes sont regroupées par compte TVA (plusieurs taxes peuvent utiliser le même compte)
- Le montant total est additionné pour chaque compte TVA unique

**Message d'erreur :**
```
"Le compte TVA déductible n'est pas défini pour la taxe '{nom}' (code: {code_taxe}). 
Veuillez configurer le compte de déduction sur la taxe 
ou définir un compte TVA déductible par défaut sur l'entreprise."
```

---

## ✅ Validations Effectuées

### **Avant Génération de l'Écriture**

1. ✅ **Type de document** : Doit être `'facture'` (pas `'proforma'`)
2. ✅ **Tiers associé** : Doit exister
3. ✅ **Type de tiers** : Doit être `'FOURNISSEUR'`
4. ✅ **Date facture** : Obligatoire
5. ✅ **Numéro facture** : Obligatoire
6. ✅ **Prestations** : Au moins une prestation requise
7. ✅ **État brouillon** : Ne peut pas valider un document déjà validé

### **Pendant la Génération**

8. ✅ **Compte fournisseur** : Doit être défini (tiers ou entreprise)
9. ✅ **Compte charge** : Doit être défini pour chaque catégorie (catégorie ou entreprise par défaut)
10. ✅ **Compte TVA** : Doit être défini pour chaque taxe TVA (taxe ou entreprise par défaut)
    - Seules les taxes avec "TVA" dans `code_taxe` sont prises en compte
11. ✅ **Journal "AC"** : Doit exister et être actif
12. ✅ **Équilibre** : Débit doit égaler Crédit (tolérance 0.01€)

---

## 🚨 Gestion des Erreurs

### **Erreurs qui Bloquent la Validation**

Toutes les erreurs suivantes empêchent la validation de la facture et annulent la transaction :

1. **Compte manquant :**
   - Compte fournisseur non défini (ni sur le tiers, ni sur l'entreprise)
   - Compte achat non défini (ni sur la catégorie, ni sur l'entreprise par défaut)
   - Compte TVA non défini pour une taxe TVA (ni sur la taxe, ni sur l'entreprise par défaut)

2. **Données manquantes :**
   - Date de facture absente
   - Numéro de facture absent
   - Aucune prestation

3. **Configuration manquante :**
   - Journal "AC" inexistant ou inactif
   - Entreprise introuvable

4. **Équilibre non respecté :**
   - Débit ≠ Crédit (écart > 0.01€)

### **Messages d'Erreur Explicites**

Tous les messages d'erreur indiquent :
- ✅ Le problème identifié
- ✅ L'élément concerné (tiers, catégorie, taxe, etc.)
- ✅ La solution (où configurer le compte manquant)

**Exemple :**
```
"Le compte d'achat n'est pas défini pour la catégorie 'Matériel Informatique'. 
Veuillez configurer le compte d'achat sur la catégorie de prestation 
ou définir un compte d'achat par défaut sur l'entreprise."
```

---

## 📝 Exemple Complet

### **Données d'Entrée**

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
   - Montant HT: 8 000€
2. Maintenance (Catégorie: "Services IT" → compte 606500)
   - Montant HT: 2 000€

**Taxe :**
- TVA Normale 20% (compte déduction: 44566)
- Montant: 2 000€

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

LIGNE 1 - DÉBIT:
├─> Compte: 401200 (Fournisseurs - HP France)
├─> Débit: 12 000,00€
└─> Libellé: Facture FACT-HP-2024-001

LIGNE 2 - CRÉDIT:
├─> Compte: 607000 (Achats marchandises)
├─> Crédit: 8 000,00€
├─> Prestation: Ordinateurs
└─> Libellé: Ordinateurs

LIGNE 3 - CRÉDIT:
├─> Compte: 606500 (Sous-traitance informatique)
├─> Crédit: 2 000,00€
├─> Prestation: Maintenance Serveurs
└─> Libellé: Maintenance Serveurs

LIGNE 4 - CRÉDIT:
├─> Compte: 44566 (TVA déductible)
├─> Crédit: 2 000,00€
├─> Taxe: TVA Normale 20%
└─> Libellé: TVA TVA Normale 20% 20.00%

───────────────────────────────────────────────────────────
TOTAL DÉBIT:  12 000,00€
TOTAL CRÉDIT: 12 000,00€
ÉCART: 0,00€ ✅ ÉQUILIBRÉE
```

---

## 🔄 Workflow Complet

### **Étape par Étape**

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
   ├─> Récupère: Entreprise, Journal "AC", Exercice ✅
   ├─> Résout les comptes:
   │   ├─> Compte fournisseur (Tiers → Entreprise)
   │   ├─> Comptes charge (Catégorie → Entreprise)
   │   └─> Comptes TVA (Taxe → Entreprise)
   ├─> Vérifie équilibre (Débit = Crédit) ✅
   ├─> Crée l'écriture comptable
   └─> Crée les lignes:
       ├─> Ligne 1: Débit Fournisseur
       ├─> Lignes 2-N: Crédit Charges
       └─> Lignes TVA: Crédit TVA
   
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
   - `compte_fournisseur_par_defaut_id` (ex: 401000)
   - `compte_achat_par_defaut_id` (ex: 607000)
   - `compte_tva_deductible_par_defaut_id` (ex: 44566)

3. ✅ **Configurer les comptes sur les catégories de prestations**
   - `compte_plan_comptable_achat_id` pour chaque catégorie
   - Si non défini, le compte par défaut de l'entreprise sera utilisé

4. ✅ **Configurer les comptes TVA sur les taxes**
   - `compte_deduction_id` pour chaque taxe dont le `code_taxe` contient "TVA"
   - Si non défini, le compte par défaut de l'entreprise sera utilisé
   - **Important :** Seules les taxes avec "TVA" dans leur code sont comptabilisées

5. ✅ **Vérifier que le journal "AC" existe et est actif**
   - Code: "AC"
   - Type: "achat"
   - Actif: true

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
- `taxes` → Comptes TVA
- `journaux_comptables` → Journal "AC"
- `exercices_comptables` → Exercice
- `plan_comptable` → Comptes comptables
- `ecritures_comptables` → Écriture créée
- `lignes_ecritures_comptables` → Lignes créées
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

### **4. Filtrage et Regroupement des TVA**

**Filtrage :**
- Seules les taxes dont le `code_taxe` contient "TVA" sont prises en compte
- Vérification insensible à la casse (ex: "TVA18", "tva_20", "TVA_NORMALE")
- Les autres taxes (IS, autres impôts) sont ignorées et ne génèrent pas de ligne d'écriture

**Regroupement :**
- Les taxes TVA sont regroupées par compte TVA
- Plusieurs taxes peuvent utiliser le même compte
- Le montant total est additionné pour chaque compte
- Une seule ligne par compte TVA est créée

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
