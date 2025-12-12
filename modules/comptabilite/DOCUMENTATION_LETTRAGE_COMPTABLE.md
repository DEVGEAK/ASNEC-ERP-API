# Documentation - Système de Lettrage Comptable

## 📋 Vue d'Ensemble

Le lettrage comptable permet de faire correspondre les écritures de débit et de crédit entre elles, notamment pour les comptes clients (411xxx) et fournisseurs (401xxx). Il permet de :
- Faire correspondre une facture avec son paiement
- Faire correspondre plusieurs factures avec plusieurs paiements (lettrage multiple)
- Gérer le lettrage partiel (une facture peut être partiellement lettrée)
- Suivre les soldes non lettrés

---

## 🎯 Objectif

Le système de lettrage permet de :
1. ✅ **Lettrage automatique** : Apparier automatiquement les factures avec leurs paiements
2. ✅ **Lettrage manuel** : Permettre l'appariement manuel d'écritures
3. ✅ **Lettrage partiel** : Gérer les cas où une facture est partiellement payée
4. ✅ **Lettrage multiple** : Faire correspondre plusieurs factures avec plusieurs paiements
5. ✅ **Suivi des soldes** : Calculer les soldes lettrés vs non lettrés
6. ✅ **Validation** : Valider les lettrages pour les rendre définitifs

---

## 🏗️ Architecture des Tables

### 1. Table `lettrages`

Stocke les lettres de lettrage (groupes d'écritures appariées).

**Champs principaux :**
- `numero_lettre` : Identifiant unique de la lettre (ex: LET-2025-001)
- `entreprise_id` : Entreprise concernée
- `tiers_id` : Tiers (client ou fournisseur) concerné
- `compte_comptable_id` : Compte comptable concerné (411xxx pour client, 401xxx pour fournisseur)
- `type` : Type de lettrage (`client` ou `fournisseur`)
- `date_lettrage` : Date du lettrage
- `montant_total`, `montant_debit`, `montant_credit`, `solde` : Montants du lettrage
- `statut` : Statut du lettrage (`brouillon`, `valide`, `annule`)

### 2. Table `lettrage_ecritures`

Table pivot qui lie les écritures comptables aux lettres de lettrage.

**Champs principaux :**
- `lettrage_id` : Référence à la lettre
- `ecriture_comptable_id` : Référence à l'écriture comptable
- `montant_lettre` : Montant lettré pour cette écriture (peut être partiel)
- `sens` : Sens de l'écriture (`debit` ou `credit`)

### 3. Champs ajoutés dans `ecritures_comptables`

**Nouveaux champs :**
- `paiement_id` : Lien avec le paiement (si l'écriture provient d'un paiement)
- `montant_lettre` : Montant de l'écriture qui a été lettré
- `montant_non_lettre` : Montant non lettré (solde restant)
- `statut_lettrage` : Statut (`non_lettre`, `partiel`, `lettre`)
- `date_lettrage` : Date du dernier lettrage

---

## 🔄 Logique de Fonctionnement

### 1. Génération des Écritures Comptables

#### Pour les Factures (déjà implémenté)

**Factures Clients (Ventes) :**
- Écriture créée automatiquement via `FactureEcritureComptableService`
- **Débit** : Compte client (411xxx) - Montant TTC
- **Crédit** : Comptes produits/ventes + Taxes collectées
- Journal : "VE" (Ventes)

**Factures Fournisseurs (Achats) :**
- Écriture créée automatiquement via `FactureEcritureComptableService`
- **Crédit** : Compte fournisseur (401xxx) - Montant TTC
- **Débit** : Comptes charges + Taxes récupérables
- Journal : "AC" (Achats)

#### Pour les Paiements (✅ IMPLÉMENTÉ)

**Paiements Clients (entrants) :**
- Écriture créée automatiquement via `PaiementEcritureComptableService` lors de l'enregistrement d'un paiement
- **Crédit** : Compte client (411xxx) - Montant du paiement
- **Débit** : Compte de trésorerie (banque, caisse, etc.) selon le moyen de paiement
- Journal : Selon le moyen de paiement (BQ pour banque, CA pour caisse, etc.)
- **Service** : `PaiementEcritureComptableService::genererEcritureComptable()`

**Paiements Fournisseurs (sortants) :**
- Écriture créée automatiquement via `PaiementEcritureComptableService` lors de l'enregistrement d'un paiement
- **Débit** : Compte fournisseur (401xxx) - Montant du paiement
- **Crédit** : Compte de trésorerie (banque, caisse, etc.) selon le moyen de paiement
- Journal : Selon le moyen de paiement
- **Service** : `PaiementEcritureComptableService::genererEcritureComptable()`

### 2. Processus de Lettrage

#### Lettrage Automatique

1. **Déclenchement** : Lors de la création d'une écriture de paiement
2. **Recherche** : Trouver les écritures de factures non lettrées pour le même tiers
3. **Appariement** : Faire correspondre les montants (débit facture = crédit paiement pour clients)
4. **Création** : Créer une lettre de lettrage avec les écritures appariées
5. **Mise à jour** : Mettre à jour les statuts de lettrage des écritures

#### Lettrage Manuel

1. **Sélection** : L'utilisateur sélectionne manuellement les écritures à lettrer
2. **Vérification** : Vérifier que les montants sont équilibrés (débit = crédit)
3. **Création** : Créer une lettre de lettrage
4. **Validation** : L'utilisateur valide le lettrage

#### Lettrage Partiel

- Une facture peut être partiellement lettrée
- Le `montant_lettre` dans `ecritures_comptables` indique le montant lettré
- Le `montant_non_lettre` indique le solde restant
- Le `statut_lettrage` passe à `partiel`

#### Lettrage Multiple

- Plusieurs factures peuvent être lettrées avec un seul paiement
- Plusieurs paiements peuvent être lettrés avec une seule facture
- La table `lettrage_ecritures` permet cette relation many-to-many

### 3. Calcul des Montants

#### Pour une Écriture de Facture (Client)
```
montant_non_lettre = total_debit - montant_lettre
statut_lettrage = 
  - 'non_lettre' si montant_lettre = 0
  - 'partiel' si 0 < montant_lettre < total_debit
  - 'lettre' si montant_lettre = total_debit
```

#### Pour une Écriture de Paiement (Client)
```
montant_non_lettre = total_credit - montant_lettre
statut_lettrage = 
  - 'non_lettre' si montant_lettre = 0
  - 'partiel' si 0 < montant_lettre < total_credit
  - 'lettre' si montant_lettre = total_credit
```

#### Pour une Lettre de Lettrage
```
montant_debit = SUM(montant_lettre WHERE sens = 'debit')
montant_credit = SUM(montant_lettre WHERE sens = 'credit')
solde = montant_debit - montant_credit (devrait être 0)
```

---

## 📝 Services à Implémenter

### 1. `PaiementEcritureComptableService`

**Responsabilité** : Générer une écriture comptable lors de l'enregistrement d'un paiement.

**Méthode principale :**
```php
public function genererEcritureComptable(Paiement $paiement): EcritureComptable
```

**Logique :**
- Récupérer le tiers et l'entreprise
- Déterminer le compte de trésorerie selon le moyen de paiement
- Déterminer le journal comptable selon le moyen de paiement
- Créer l'écriture avec les lignes appropriées (débit/crédit selon type)
- Lier l'écriture au paiement via `paiement_id`

### 2. `LettrageService`

**Responsabilité** : Gérer le lettrage automatique et manuel.

**Méthodes principales :**

#### Lettrage Automatique
```php
public function lettrerAutomatiquement(Paiement $paiement): ?Lettrage
```
- Trouver les écritures de factures non lettrées pour le même tiers
- Apparier les montants
- Créer une lettre de lettrage
- Mettre à jour les statuts

#### Lettrage Manuel
```php
public function lettrerManuellement(array $ecrituresIds, int $tiersId, int $compteComptableId): Lettrage
```
- Vérifier que les écritures sont du même tiers
- Vérifier l'équilibre (débit = crédit)
- Créer une lettre de lettrage
- Mettre à jour les statuts

#### Délettrage
```php
public function delettrer(Lettrage $lettrage): bool
```
- Supprimer les liens dans `lettrage_ecritures`
- Mettre à jour les statuts des écritures
- Supprimer ou annuler la lettre

#### Validation
```php
public function valider(Lettrage $lettrage): bool
```
- Vérifier l'équilibre
- Mettre à jour le statut à `valide`
- Enregistrer la date de validation

### 3. `LettrageCalculService`

**Responsabilité** : Calculer les montants et vérifier l'équilibre.

**Méthodes principales :**

```php
public function calculerMontantsLettre(Lettrage $lettrage): array
```
- Calculer `montant_debit`, `montant_credit`, `solde`

```php
public function verifierEquilibre(Lettrage $lettrage): bool
```
- Vérifier que `montant_debit = montant_credit`

```php
public function calculerSoldeNonLettre(int $tiersId, int $compteComptableId): decimal
```
- Calculer le solde non lettré pour un tiers et un compte

---

## 🔍 Requêtes et Filtres

### Écritures Non Lettrées

```php
// Pour un tiers et un compte
EcritureComptable::where('tiers_id', $tiersId)
    ->where('compte_comptable_id', $compteComptableId)
    ->where('statut_lettrage', '!=', 'lettre')
    ->where('montant_non_lettre', '>', 0)
    ->get();
```

### Lettrages d'un Tiers

```php
Lettrage::where('tiers_id', $tiersId)
    ->where('statut', 'valide')
    ->with('ecritures')
    ->get();
```

### Solde Non Lettré

```php
// Débits non lettrés (factures clients)
$debitsNonLettres = EcritureComptable::where('tiers_id', $tiersId)
    ->where('compte_comptable_id', $compteComptableId)
    ->where('type_ecriture', 'facture')
    ->sum('montant_non_lettre');

// Crédits non lettrés (paiements clients)
$creditsNonLettres = EcritureComptable::where('tiers_id', $tiersId)
    ->where('compte_comptable_id', $compteComptableId)
    ->where('type_ecriture', 'paiement')
    ->sum('montant_non_lettre');

$soldeNonLettre = $debitsNonLettres - $creditsNonLettres;
```

---

## 🎨 Interface Utilisateur Proposée

### 1. Vue de Lettrage

- **Liste des écritures non lettrées** pour un tiers
- **Filtres** : Type (facture/paiement), Date, Montant
- **Sélection multiple** pour lettrage manuel
- **Bouton "Lettrage automatique"** pour lettrer automatiquement
- **Affichage du solde non lettré**

### 2. Vue de Détail d'une Lettre

- **Liste des écritures lettrées** (factures et paiements)
- **Montants** : Débit, Crédit, Solde
- **Statut** : Brouillon, Validé, Annulé
- **Actions** : Valider, Annuler, Délettrer

### 3. Vue de Suivi

- **Tableau récapitulatif** par tiers
- **Soldes** : Lettré, Non lettré, Total
- **Graphiques** : Évolution des soldes non lettrés

---

## ⚠️ Points d'Attention

1. **Génération des écritures de paiement** : À implémenter dans `FacturePaiementService`
2. **Résolution des comptes de trésorerie** : Selon le moyen de paiement
3. **Gestion des exercices comptables** : S'assurer que les écritures sont dans le bon exercice
4. **Validation** : Ne pas permettre la modification d'un lettrage validé
5. **Délettrage** : Vérifier les permissions avant de permettre le délettrage
6. **Performance** : Indexer correctement les colonnes pour les requêtes de lettrage

---

## 📚 Exemples d'Utilisation

### Exemple 1 : Lettrage Automatique d'une Facture Client

```
1. Facture client créée → Écriture débit 411000 (1000€)
2. Paiement enregistré → Écriture crédit 411000 (1000€)
3. Lettrage automatique → Lettre créée avec les 2 écritures
4. Statuts mis à jour → Les 2 écritures sont "lettre"
```

### Exemple 2 : Lettrage Partiel

```
1. Facture client créée → Écriture débit 411000 (1000€)
2. Paiement partiel enregistré → Écriture crédit 411000 (600€)
3. Lettrage automatique → Lettre créée avec 600€ lettré
4. Statuts mis à jour → 
   - Facture : "partiel" (600€ lettré, 400€ non lettré)
   - Paiement : "lettre" (600€ lettré)
```

### Exemple 3 : Lettrage Multiple

```
1. Facture 1 créée → Écriture débit 411000 (500€)
2. Facture 2 créée → Écriture débit 411000 (300€)
3. Paiement unique enregistré → Écriture crédit 411000 (800€)
4. Lettrage automatique → Lettre créée avec les 3 écritures
5. Statuts mis à jour → Les 3 écritures sont "lettre"
```

---

## 🚀 Prochaines Étapes

1. ✅ **Migrations créées** : Tables `lettrages`, `lettrage_ecritures`, champs dans `ecritures_comptables`
2. ✅ **Service de génération d'écritures de paiement** : `PaiementEcritureComptableService` (voir `DOCUMENTATION_GENERATION_ECRITURE_COMPTABLE_PAIEMENT.md`)
3. ⏳ **Service de lettrage** : `LettrageService` avec méthodes automatique et manuelle
4. ⏳ **Service de calcul** : `LettrageCalculService`
5. ⏳ **Interface utilisateur** : Vues de lettrage, détails, suivi
6. ⏳ **Tests** : Tests unitaires et d'intégration

---

## 📖 Références

- **Service existant** : `FactureEcritureComptableService` pour la génération d'écritures de factures
- **Documentation** : `DOCUMENTATION_GENERATION_ECRITURE_COMPTABLE.md`
- **Tables** : `factures`, `paiements`, `ecritures_comptables`, `tiers`, `plan_comptable`

