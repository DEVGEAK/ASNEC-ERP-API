# Documentation - Génération Automatique des Écritures Comptables pour les Paiements

## 📋 Vue d'Ensemble

Le système génère automatiquement une écriture comptable lors de l'**enregistrement d'un paiement** (client ou fournisseur). Cette fonctionnalité garantit la traçabilité comptable complète et conforme aux normes comptables.

---

## 🎯 Objectif

Lorsqu'un paiement est enregistré, le système :

**Pour les PAIEMENTS CLIENTS (entrants) :**
1. ✅ Crée automatiquement une écriture comptable dans le journal approprié (selon le moyen de paiement)
2. ✅ Génère toutes les lignes d'écriture nécessaires (Client en CRÉDIT, Trésorerie en DÉBIT)
3. ✅ Vérifie l'équilibre comptable (Débit = Crédit)
4. ✅ Initialise les champs de lettrage

**Pour les PAIEMENTS FOURNISSEURS (sortants) :**
1. ✅ Crée automatiquement une écriture comptable dans le journal approprié (selon le moyen de paiement)
2. ✅ Génère toutes les lignes d'écriture nécessaires (Fournisseur en DÉBIT, Trésorerie en CRÉDIT)
3. ✅ Vérifie l'équilibre comptable (Débit = Crédit)
4. ✅ Initialise les champs de lettrage

**Commun aux deux :**
5. ✅ Enregistre l'historique avec référence à l'écriture créée

---

## 🔧 Architecture Technique

### **Service Principal**

**Fichier:** `src/App/Services/Facture/PaiementEcritureComptableService.php`

**Méthode principale:**
```php
public function genererEcritureComptable(Paiement $paiement): EcritureComptable
```

**Responsabilités:**
- Vérification du paiement (type, tiers, dates, montant, moyen de paiement)
- Détection automatique du type (entrant ou sortant)
- Résolution des comptes comptables selon la hiérarchie
- Récupération du journal comptable depuis le moyen de paiement
- Récupération du compte de trésorerie depuis le journal
- Détermination de l'exercice comptable
- Création de l'écriture comptable avec la logique appropriée
- Création de toutes les lignes d'écriture (débit/crédit selon le type)
- Vérification de l'équilibre comptable
- Initialisation des champs de lettrage

---

## 📊 Structure de l'Écriture Générée

### **Champs Principaux**

| Champ | Source | Description |
|-------|--------|-------------|
| `identifiant` | Généré automatiquement | Identifiant unique (format: EC-YYYY-NNNNNN) |
| `numero` | `paiement->ref` ou `PAY-{id}` | Numéro du paiement |
| `entreprise_id` | `paiement->entreprise_id` ou `tiers->entreprise_id` | Entreprise concernée |
| `journal_id` | `moyen_paiement->journal_id` | Journal comptable (BQ, CA, etc.) |
| `exercice_id` | Calculé depuis `date_paiement` | Exercice comptable |
| `paiement_id` | `paiement->id` | Lien avec le paiement |
| `tiers_id` | `paiement->tiers_id` | Tiers associé (client ou fournisseur) |
| `type_ecriture` | `'paiement'` | Type d'écriture : paiement |
| `numero_piece` | `paiement->ref` ou `PAY-{id}` | Numéro de pièce |
| `date_comptable` | `paiement->date_paiement` | Date comptable |
| `date_piece` | `paiement->date_paiement` | Date de la pièce justificative |
| `libelle` | Généré | Libellé descriptif |
| `statut` | `'validee'` | Statut de l'écriture |
| `est_equilibree` | Calculé | Écriture équilibrée (débit = crédit) |
| `piece_justificative` | `paiement->ref` ou `PAY-{id}` | Référence pièce justificative |
| `type_piece` | `'paiement_client'` ou `'paiement_fournisseur'` | Type de pièce |
| `total_debit` | Calculé | Total débit |
| `total_credit` | Calculé | Total crédit |
| `ecart` | Calculé | Écart (devrait être 0 si équilibrée) |
| `montant_lettre` | `0` | Montant lettré (initialisé à 0) |
| `montant_non_lettre` | Calculé | Montant non lettré (solde disponible pour lettrage) |
| `statut_lettrage` | `'non_lettre'` | Statut de lettrage initial |
| `date_lettrage` | `null` | Date de lettrage (null au départ) |
| `validee_par` | `auth()->id()` | Utilisateur ayant validé |
| `date_validation` | `now()` | Date de validation |
| `cree_par` | `auth()->id()` | Utilisateur créateur |

---

## 🔄 Logique de Génération

### **1. Paiements Clients (entrants)**

**Écriture :**
- **Ligne 1 (CRÉDIT)** : Compte client (411xxx) - Montant du paiement
- **Ligne 2 (DÉBIT)** : Compte de trésorerie (banque, caisse, etc.) - Montant du paiement

**Journal :** Déterminé par le moyen de paiement (`moyen_paiement->journal_id`)

**Exemple :**
```
Paiement client de 1000€ par virement bancaire :
- Crédit : 411000 (Client) : 1000€
- Débit : 512000 (Banque) : 1000€
Journal : BQ (Banque)
```

### **2. Paiements Fournisseurs (sortants)**

**Écriture :**
- **Ligne 1 (DÉBIT)** : Compte fournisseur (401xxx) - Montant du paiement
- **Ligne 2 (CRÉDIT)** : Compte de trésorerie (banque, caisse, etc.) - Montant du paiement

**Journal :** Déterminé par le moyen de paiement (`moyen_paiement->journal_id`)

**Exemple :**
```
Paiement fournisseur de 500€ en espèces :
- Débit : 401000 (Fournisseur) : 500€
- Crédit : 531000 (Caisse) : 500€
Journal : CA (Caisse)
```

---

## 🔍 Résolution des Comptes

### **1. Compte Tiers (Client ou Fournisseur)**

**Ordre de résolution :**
1. `tiers->compte_client_id` (pour paiements entrants)
2. `tiers->compte_fournisseur_id` (pour paiements sortants)
3. `entreprise->compte_client_par_defaut_id` (pour paiements entrants)
4. `entreprise->compte_fournisseur_par_defaut_id` (pour paiements sortants)
5. ❌ **Exception** si aucun compte n'est trouvé

### **2. Compte de Trésorerie**

**Ordre de résolution :**
1. `journal->compte_tresorerie_id` (depuis le journal associé au moyen de paiement)
2. ❌ **Exception** si le compte n'est pas défini

### **3. Journal Comptable**

**Ordre de résolution :**
1. `moyen_paiement->journal_id` (depuis le moyen de paiement)
2. ❌ **Exception** si le journal n'est pas défini ou n'est pas actif

---

## ⚙️ Processus de Génération

### **Étapes d'Exécution**

1. **Vérification du paiement**
   - Montant > 0
   - Tiers associé
   - Moyen de paiement associé
   - Type valide (entrant ou sortant)
   - Date de paiement définie

2. **Récupération de l'entreprise**
   - Depuis `paiement->entreprise_id`
   - Depuis `tiers->entreprise_id`
   - Entreprise active par défaut

3. **Récupération du journal**
   - Depuis `moyen_paiement->journal_id`
   - Vérification que le journal est actif
   - Vérification que le journal appartient à l'entreprise

4. **Récupération du compte de trésorerie**
   - Depuis `journal->compte_tresorerie_id`
   - Vérification que le compte existe

5. **Récupération du compte tiers**
   - Client ou fournisseur selon le type de paiement
   - Hiérarchie : Tiers → Entreprise

6. **Détermination de l'exercice comptable**
   - Exercice qui contient la date de paiement
   - Exercice courant de l'entreprise
   - Exercice le plus récent

7. **Création de l'écriture comptable**
   - Génération de l'identifiant unique
   - Initialisation de tous les champs
   - Initialisation des champs de lettrage

8. **Création des lignes d'écriture**
   - Ligne 1 : Compte tiers (crédit pour entrants, débit pour sortants)
   - Ligne 2 : Compte de trésorerie (débit pour entrants, crédit pour sortants)

9. **Vérification de l'équilibre**
   - Calcul des totaux débit/crédit
   - Vérification que l'écart est ≤ 0.01€
   - Mise à jour de `est_equilibree`

10. **Calcul du montant non lettré**
    - Pour paiements entrants : `montant_non_lettre = total_credit`
    - Pour paiements sortants : `montant_non_lettre = total_debit`

---

## 7. Initialisation des Champs de Lettrage

Lors de la création de l'écriture comptable pour un paiement, les champs de lettrage sont initialisés avec les valeurs suivantes :

| Champ | Valeur Initiale | Description |
|-------|----------------|-------------|
| `montant_lettre` | `0` | Aucun montant lettré au départ |
| `montant_non_lettre` | Calculé après création des lignes | Montant disponible pour lettrage |
| `statut_lettrage` | `'non_lettre'` | Statut initial : non lettré |
| `date_lettrage` | `null` | Pas de date de lettrage au départ |

**Calcul de `montant_non_lettre` :**
- **Paiements clients (entrants)** : `montant_non_lettre = total_credit` (client en crédit)
- **Paiements fournisseurs (sortants)** : `montant_non_lettre = total_debit` (fournisseur en débit)

Ces valeurs seront mises à jour lors du processus de lettrage comptable.

---

## 🚨 Gestion des Erreurs

### **Erreurs Possibles**

1. **Paiement invalide**
   - Message : "Le paiement doit être associé à un tiers (client ou fournisseur)"
   - Solution : Vérifier que le paiement a un `tiers_id`

2. **Moyen de paiement manquant**
   - Message : "Le paiement doit être associé à un moyen de paiement"
   - Solution : Vérifier que le paiement a un `moyen_paiement_id`

3. **Journal manquant**
   - Message : "Le moyen de paiement '{nom}' n'a pas de journal comptable associé"
   - Solution : Configurer un journal sur le moyen de paiement

4. **Compte de trésorerie manquant**
   - Message : "Le journal comptable '{nom}' n'a pas de compte de trésorerie associé"
   - Solution : Configurer le compte de trésorerie sur le journal comptable

5. **Compte tiers manquant**
   - Message : "Le compte client/fournisseur n'est pas défini"
   - Solution : Configurer le compte sur le tiers ou définir un compte par défaut sur l'entreprise

6. **Écriture non équilibrée**
   - Message : "L'écriture n'est pas équilibrée. Débit: X€, Crédit: Y€"
   - Solution : Vérifier les montants du paiement

---

## 📝 Intégration

### **Appel Automatique**

Le service `PaiementEcritureComptableService` est appelé automatiquement lors de l'enregistrement d'un paiement via `FacturePaiementService::enregistrerPaiement()`.

**Fichier :** `src/App/Services/Facture/FacturePaiementService.php`

```php
// Dans enregistrerPaiement()
try {
    $this->ecritureService->genererEcritureComptable($paiement);
    Log::info('Écriture comptable générée automatiquement pour le paiement', [
        'paiement_id' => $paiement->id,
        'facture_id' => $factureId,
    ]);
} catch (\Exception $e) {
    // Log l'erreur mais ne bloque pas l'enregistrement du paiement
    Log::warning('Impossible de générer l\'écriture comptable pour le paiement', [
        'paiement_id' => $paiement->id,
        'facture_id' => $factureId,
        'erreur' => $e->getMessage(),
    ]);
}
```

**Note :** Si la génération de l'écriture échoue, l'erreur est loggée mais n'empêche pas l'enregistrement du paiement. Cela permet de ne pas bloquer le processus métier en cas de problème de configuration comptable.

---

## 🔗 Liens avec Autres Modules

- **Module CRM** : Utilise `Tiers` pour récupérer les comptes clients/fournisseurs
- **Module Comptabilité** : Utilise `JournalComptable`, `PlanComptableInstance`, `ExerciceComptable`, `Entreprise`
- **Module Référentiels** : Utilise `MoyenPaiement` pour déterminer le journal

---

## 📚 Voir Aussi

- [Documentation Génération Écriture Comptable Facture](./DOCUMENTATION_GENERATION_ECRITURE_COMPTABLE.md)
- [Documentation Lettrage Comptable](./DOCUMENTATION_LETTRAGE_COMPTABLE.md)

