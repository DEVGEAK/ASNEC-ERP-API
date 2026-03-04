# IAchatAcompteFournisseurService — Interface Achat avec acompte fournisseur

**Fichier :** `modules/comptabilite/src/App/Interfaces/Achat/IAchatAcompteFournisseurService.php`

---

## 1. Importance en comptabilité

L’interface **IAchatAcompteFournisseurService** couvre le cas comptable de l’**achat avec acompte fournisseur** : l’entreprise verse un acompte au fournisseur avant livraison ou avant facture finale ; cet acompte est enregistré en **compte 409 – Fournisseurs, avances et acomptes versés sur commandes**, puis imputé sur la facture à la réception.

En pratique : **À la sortie de l’acompte** : débit **409** (créance sur fournisseur au titre de l’acompte), crédit **Banque/Caisse**. **À la facture finale** : crédit Fournisseurs (401), débit Achats, débit TVA déductible (comme un achat à crédit).

---

## 2. Moment d’intervention

| Événement | Méthode | Rôle comptable |
|-----------|--------|-----------------|
| **Versement d’un acompte fournisseur** | `genererEcritureDecaissementAcompte(Paiement $acompte, array $data)` | Constater la sortie de trésorerie et la créance acompte : 409 (D), Banque/Caisse (C). |
| **Réception de la facture finale** | `genererEcritureFactureFinale(Facture $facture)` | Constater la dette et la charge : Fournisseurs (C), Achats (D), TVA déductible (D). |

---

## 3. Logique de programmation et écritures

### 3.1 Écriture de décaissement d’acompte

**Vérifications** : Si le paiement (acompte) a un tiers de type FOURNISSEUR, alors on poursuit ; sinon exception. Si un journal est disponible (acompte.journal_id ou data['journal_id']), alors on poursuit ; sinon exception. Montant (data['montant'] ou acompte.montant) > 0.

**Journal** : Fourni par acompte.journal_id ou data['journal_id']. Journal existant et actif.

**Compte de trésorerie** : Résolu à partir du journal via CompteJournalService.resoudreCompteTresorerie(journal). Si journal.compte_tresorerie_id → on l’utilise. Sinon journal.compte_defaut_tresorerie_id. Sinon selon journal.type_journal (caisse → 571, banque → 521). Sinon → exception.

**Compte 409** : Résolu par recherche dans le plan comptable (code 409 ou 409%). Si trouvé → on l’utilise ; sinon → exception.

**Construction** : En-tête ecritures_comptables (type_ecriture = 'paiement', libellé « Acompte versé - Fournisseur … »). Ligne 1 : compte **409**, **débit** = montant, crédit = 0. Ligne 2 : compte **trésorerie**, débit = 0, **crédit** = montant. Total débit = total crédit ; sauvegarde.

### 3.2 Écriture de facture finale (déléguée à FactureEcritureComptableService)

**Vérifications** : Type facture, tiers FOURNISSEUR, date, numéro, au moins une prestation. **Compte fournisseur (401)** : tiers.compte_fournisseur_id → tiers.compte_defaut_fournisseur_id → entreprise.compte_fournisseur_par_defaut_id. **Comptes d’achat (606)** : prestation → catégorie → compte_plan_comptable_achat_id ou défauts. **TVA déductible** : résolution par taxe. **Construction** : Journal AC. Crédit fournisseur (TTC), débits achats (HT par compte), débits TVA. Équilibre.

---

## 4. Tables impliquées

| Table | Rôle |
|-------|------|
| **paiements** | Lecture : acompte (montant, date, tiers_id, journal_id, ref). |
| **tiers** | Lecture : type FOURNISSEUR, raison_sociale. |
| **journaux_comptables** | Lecture : journal acompte, compte trésorerie. |
| **plan_comptable** (instances) | Lecture : 409, 512, 530. |
| **factures** | Lecture : facture finale (tiers_id, date, montants, facture_prestations). |
| **facture_prestations**, **prestations**, **categorie_prestation** | Lecture : comptes d’achat. |
| **taxes** | Lecture : TVA déductible. |
| **entreprises** | Lecture : comptes par défaut. |
| **ecritures_comptables**, **lignes_ecritures_comptables** | Écriture : en-têtes et lignes. |

---

## 5. Exemple concret

**Acompte** : 5 000 € versé au fournisseur (tiers_id = 5), journal BQ (compte 512000). Compte 409 = 409100. **Écriture acompte** : D 409100 5 000, C 512000 5 000. **Facture finale** : 20 000 € HT, TVA 20 %, TTC 24 000 €. **Écriture facture** : C 401001 24 000, D 606100 20 000, D 44566x 4 000.

---

## 6. Implémentation de référence

- **Classe :** `Asnec\Comptabilite\App\Services\Achat\AchatAcompteFournisseurService`
- **Documentation détaillée :** [AchatAcompteFournisseurService.md](./AchatAcompteFournisseurService.md)
