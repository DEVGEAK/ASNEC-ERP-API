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

**Classe:** `Asnec\Comptabilite\App\Services\Facture\PaiementEcritureComptableService`

**Fichier:** `modules/comptabilite/src/App/Services/Facture/PaiementEcritureComptableService.php`

**Méthode principale:**
```php
public function genererEcritureComptable(Paiement $paiement): EcritureComptable
```

### **Méthodes du Service**

| Méthode | Visibilité | Description | Utilisée pour |
|---------|------------|-------------|---------------|
| `genererEcritureComptable()` | `public` | Point d'entrée principal - Génère l'écriture complète | Génération de l'écriture comptable |
| `verifierPaiement()` | `private` | Vérifie que le paiement peut être comptabilisé | Validation préalable |
| `getEntreprise()` | `private` | Récupère l'entreprise (paiement → tiers → entreprise active) | Résolution entreprise |
| `getJournal()` | `private` | Récupère le journal depuis le moyen de paiement | Journal comptable |
| `getCompteTresorerie()` | `private` | Récupère le compte de trésorerie depuis le journal | Compte de trésorerie (banque/caisse) |
| `getCompteTiers()` | `private` | Récupère le compte client ou fournisseur (tiers → entreprise) | Compte 411xxx ou 401xxx |
| `getExercice()` | `private` | Récupère l'exercice comptable pour une date | Exercice comptable |
| `creerEcriture()` | `private` | Crée l'écriture comptable avec ses métadonnées | Création écriture |
| `creerLignesEcriture()` | `private` | Crée toutes les lignes d'écriture (tiers, trésorerie) | Création lignes |
| `verifierEquilibre()` | `private` | Vérifie que Débit = Crédit (tolérance 0.01€) | Validation équilibre |
| `calculerMontantNonLettre()` | `private` | Calcule le montant non lettré selon le type | Initialisation lettrage |
| `genererIdentifiant()` | `private` | Génère l'identifiant unique (EC-YYYY-NNNNNN) | Identifiant écriture |

### **Modèles Utilisés**

| Modèle | Namespace | Description | Utilisé pour |
|--------|-----------|-------------|--------------|
| `Paiement` | `Asnec\Comptabilite\App\Models\Paiement` | Modèle de paiement | Paiement source |
| `EcritureComptable` | `Asnec\Comptabilite\App\Models\EcritureComptable` | Modèle d'écriture comptable | Écriture générée |
| `LigneEcritureComptable` | `Asnec\Comptabilite\App\Models\LigneEcritureComptable` | Modèle de ligne d'écriture | Lignes de l'écriture |
| `JournalComptable` | `Asnec\Comptabilite\App\Models\JournalComptable` | Modèle de journal comptable | Journal depuis moyen de paiement |
| `ExerciceComptable` | `Asnec\Comptabilite\App\Models\ExerciceComptable` | Modèle d'exercice comptable | Exercice comptable |
| `Entreprise` | `Asnec\Comptabilite\App\Models\Entreprise` | Modèle d'entreprise | Entreprise propriétaire |
| `Tiers` | `Asnec\Crm\App\Models\Tiers` | Modèle de tiers | Client ou fournisseur |
| `MoyenPaiement` | `Asnec\Referentiels\App\Models\MoyenPaiement` | Modèle de moyen de paiement | Journal et compte trésorerie |
| `PlanComptableInstance` | `Asnec\Comptabilite\App\Models\PlanComptableInstance` | Modèle de compte comptable | Comptes utilisés |

**Responsabilités:**
- Vérification du paiement (type, tiers, dates, montant, moyen de paiement) - `verifierPaiement()`
- Détection automatique du type (entrant ou sortant) - `genererEcritureComptable()`
- Résolution des comptes comptables selon la hiérarchie - Méthodes `get*()`
- Récupération du journal comptable depuis le moyen de paiement - `getJournal()`
- Récupération du compte de trésorerie depuis le journal - `getCompteTresorerie()`
- Détermination de l'exercice comptable - `getExercice()`
- Création de l'écriture comptable avec la logique appropriée - `creerEcriture()`
- Création de toutes les lignes d'écriture (débit/crédit selon le type) - `creerLignesEcriture()`
- Vérification de l'équilibre comptable - `verifierEquilibre()`
- Initialisation des champs de lettrage - `calculerMontantNonLettre()`

---

## 📊 Structure de l'Écriture Générée

**Classe/Méthode responsable :** `PaiementEcritureComptableService::creerEcriture()`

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

**Classe/Méthode responsable :** `PaiementEcritureComptableService::genererEcritureComptable()` et `creerLignesEcriture()`

### **Schéma Visuel - Logique Comptable**

```
┌─────────────────────────────────────────────────────────────────────┐
│                    LOGIQUE COMPTABLE PAIEMENTS                      │
└─────────────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────────────┐
│  PAIEMENT CLIENT (ENTRANT)                                          │
├─────────────────────────────────────────────────────────────────────┤
│                                                                     │
│  ┌──────────────────────┐              ┌──────────────────────┐   │
│  │      DÉBIT           │              │      CRÉDIT          │   │
│  │  (Actif augmente)    │              │  (Passif diminue)    │   │
│  └──────────────────────┘              └──────────────────────┘   │
│           │                                    │                    │
│           ├─> Trésorerie                       ├─> Client          │
│           │   (Banque, Caisse)                │   (Compte 411xxx) │
│           │   (Compte 512xxx, 531xxx)         │                    │
│                                                                     │
│  Logique :                                                          │
│  • Client en CRÉDIT = Diminution de la créance (passif diminue)   │
│  • Trésorerie en DÉBIT = Augmentation de la trésorerie (actif)    │
│                                                                     │
└─────────────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────────────┐
│  PAIEMENT FOURNISSEUR (SORTANT)                                     │
├─────────────────────────────────────────────────────────────────────┤
│                                                                     │
│  ┌──────────────────────┐              ┌──────────────────────┐   │
│  │      DÉBIT           │              │      CRÉDIT          │   │
│  │  (Passif diminue)    │              │  (Actif diminue)      │   │
│  └──────────────────────┘              └──────────────────────┘   │
│           │                                    │                    │
│           ├─> Fournisseur                      ├─> Trésorerie       │
│           │   (Compte 401xxx)                  │   (Banque, Caisse)│
│           │                                     │   (Compte 512xxx, │
│           │                                     │    531xxx)        │
│                                                                     │
│  Logique :                                                          │
│  • Fournisseur en DÉBIT = Diminution de la dette (passif diminue) │
│  • Trésorerie en CRÉDIT = Diminution de la trésorerie (actif)     │
│                                                                     │
└─────────────────────────────────────────────────────────────────────┘
```

### **1. Paiements Clients (entrants)**

**Classe/Méthode responsable :** `PaiementEcritureComptableService::creerLignesEcriture()` (branche `if ($paiement->type === 'entrant')`)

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

**Classe/Méthode responsable :** `PaiementEcritureComptableService::creerLignesEcriture()` (branche `else` pour sortants)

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

**Classe/Méthode responsable :** `PaiementEcritureComptableService` (méthodes `get*()`)

### **1. Compte Tiers (Client ou Fournisseur)**

**Classe/Méthode responsable :** `PaiementEcritureComptableService::getCompteTiers()`

**Ordre de résolution :**
1. `tiers->compte_client_id` (pour paiements entrants)
2. `tiers->compte_fournisseur_id` (pour paiements sortants)
3. `entreprise->compte_client_par_defaut_id` (pour paiements entrants)
4. `entreprise->compte_fournisseur_par_defaut_id` (pour paiements sortants)
5. ❌ **Exception** si aucun compte n'est trouvé

### **2. Compte de Trésorerie**

**Classe/Méthode responsable :** `PaiementEcritureComptableService::getCompteTresorerie()`

**Ordre de résolution :**
1. `journal->compte_tresorerie_id` (depuis le journal associé au moyen de paiement)
2. ❌ **Exception** si le compte n'est pas défini

### **3. Journal Comptable**

**Classe/Méthode responsable :** `PaiementEcritureComptableService::getJournal()`

**Ordre de résolution :**
1. `moyen_paiement->journal_id` (depuis le moyen de paiement)
2. ❌ **Exception** si le journal n'est pas défini ou n'est pas actif

---

## ⚙️ Processus de Génération

**Classe/Méthode responsable :** `PaiementEcritureComptableService::genererEcritureComptable()`

### **Étapes d'Exécution**

1. **Vérification du paiement** - `verifierPaiement()`
   - Montant > 0
   - Tiers associé
   - Moyen de paiement associé
   - Type valide (entrant ou sortant)
   - Date de paiement définie

2. **Récupération de l'entreprise** - `getEntreprise()`
   - Depuis `paiement->entreprise_id`
   - Depuis `tiers->entreprise_id`
   - Entreprise active par défaut

3. **Récupération du journal** - `getJournal()`
   - Depuis `moyen_paiement->journal_id`
   - Vérification que le journal est actif
   - Vérification que le journal appartient à l'entreprise

4. **Récupération du compte de trésorerie** - `getCompteTresorerie()`
   - Depuis `journal->compte_tresorerie_id`
   - Vérification que le compte existe

5. **Récupération du compte tiers** - `getCompteTiers()`
   - Client ou fournisseur selon le type de paiement
   - Hiérarchie : Tiers → Entreprise

6. **Détermination de l'exercice comptable** - `getExercice()`
   - Exercice qui contient la date de paiement
   - Exercice courant de l'entreprise
   - Exercice le plus récent

7. **Création de l'écriture comptable** - `creerEcriture()`
   - Génération de l'identifiant unique - `genererIdentifiant()`
   - Initialisation de tous les champs
   - Initialisation des champs de lettrage

8. **Création des lignes d'écriture** - `creerLignesEcriture()`
   - Ligne 1 : Compte tiers (crédit pour entrants, débit pour sortants)
   - Ligne 2 : Compte de trésorerie (débit pour entrants, crédit pour sortants)

9. **Vérification de l'équilibre** - `verifierEquilibre()`
   - Calcul des totaux débit/crédit
   - Vérification que l'écart est ≤ 0.01€
   - Mise à jour de `est_equilibree`

10. **Calcul du montant non lettré** - `calculerMontantNonLettre()`
    - Pour paiements entrants : `montant_non_lettre = total_credit`
    - Pour paiements sortants : `montant_non_lettre = total_debit`

---

## 7. Initialisation des Champs de Lettrage

**Classe/Méthode responsable :** `PaiementEcritureComptableService::creerEcriture()` et `calculerMontantNonLettre()`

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

**Classe/Méthode responsable :** `PaiementEcritureComptableService::verifierPaiement()` et méthodes `get*()`

### **Erreurs Possibles**

1. **Paiement invalide** - `verifierPaiement()`
   - Message : "Le paiement doit être associé à un tiers (client ou fournisseur)"
   - Solution : Vérifier que le paiement a un `tiers_id`

2. **Moyen de paiement manquant** - `verifierPaiement()`
   - Message : "Le paiement doit être associé à un moyen de paiement"
   - Solution : Vérifier que le paiement a un `moyen_paiement_id`

3. **Journal manquant** - `getJournal()`
   - Message : "Le moyen de paiement '{nom}' n'a pas de journal comptable associé"
   - Solution : Configurer un journal sur le moyen de paiement

4. **Compte de trésorerie manquant** - `getCompteTresorerie()`
   - Message : "Le journal comptable '{nom}' n'a pas de compte de trésorerie associé"
   - Solution : Configurer le compte de trésorerie sur le journal comptable

5. **Compte tiers manquant** - `getCompteTiers()`
   - Message : "Le compte client/fournisseur n'est pas défini"
   - Solution : Configurer le compte sur le tiers ou définir un compte par défaut sur l'entreprise

6. **Écriture non équilibrée** - `verifierEquilibre()`
   - Message : "L'écriture n'est pas équilibrée. Débit: X€, Crédit: Y€"
   - Solution : Vérifier les montants du paiement

---

## 📝 Intégration

### **Appel Automatique**

**Classe appelante :** `Asnec\Comptabilite\App\Services\Facture\FacturePaiementService`

**Fichier :** `modules/comptabilite/src/App/Services/Facture/FacturePaiementService.php`

**Méthode :** `enregistrerPaiement()`

Le service `PaiementEcritureComptableService` est appelé automatiquement lors de l'enregistrement d'un paiement via `FacturePaiementService::enregistrerPaiement()`.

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

