# AchatIntracommunautaireService — Service Acquisition intracommunautaire

**Fichier :** `modules/comptabilite/src/App/Services/Achat/AchatIntracommunautaireService.php`  
**Interface :** [IAchatIntracommunautaireService](./IAchatIntracommunautaireService.md)

## 1. Importance en comptabilité

Implémente l’**acquisition intracommunautaire** : facture fournisseur UE sans TVA déductible. Écriture construite dans le service : journal **AC**, lignes **débit** achats (606) par compte (HT groupé), ligne **crédit** fournisseur (401) = montant HT. Aucune ligne TVA.

## 2. Moment d’intervention

Après réception d’une **facture fournisseur intracommunautaire** : `genererEcritureFacture($facture)`.

## 3. Logique de programmation et écritures

### 3.1 Dépendances

CompteTiersService (resoudreCompteFournisseur), CompteCategoriePrestationService (resoudreCompteAchat).

### 3.2 Vérifications

facture.tiers chargé et existe ; tiers.type === 'FOURNISSEUR'. montant_ht > 0. Pour chaque facture_prestation : prestation et prestation.categoriePrestation existent.

### 3.3 Résolution

**Entreprise :** tiers.entreprise ?? Entreprise::where('actif', true)->first() ?? Entreprise::first(). **Journal :** JournalComptable entreprise_id, code 'AC', actif true, findOrFail. **Exercice :** optionnel (date_facture dans plage ouverte). **Compte fournisseur :** resoudreCompteFournisseur(tiers, entreprise). **Comptes achats :** pour chaque fp, resoudreCompteAchat(categoriePrestation, entreprise) ; mt = montant_prestation * quantity ; groupement par compte_id. Si lignesCharge vide : compte_achat_par_defaut_id ou PlanComptableInstance code LIKE '606%'.

### 3.4 Construction

DB::beginTransaction. Création en-tête (identifiant EC-AC-INTRA-..., type_piece facture_fournisseur_intracommunautaire). **Ordre des lignes :** d’abord les lignes **débit** achats (ordre 1, 2, ...), puis ligne **crédit** fournisseur (ordre suivant). verifierEquilibre ; montant_non_lettre = total_credit ; save. commit.

### 3.5 Tableau récapitulatif — Champs

tiers_id, type FOURNISSEUR, compte_fournisseur_id (tiers), date_facture, numero_facture, montant_ht, facture_prestations, prestation → categorie, resoudreCompteAchat, compte_vente_par_defaut_id / 606%, entreprise_id, journal AC.

## 4. Tables impliquées

factures, facture_prestations, prestations, categorie_prestation, tiers, entreprises, journaux_comptables, exercices_comptables, plan_comptable, ecritures_comptables, lignes_ecritures_comptables.

## 5. Exemple

Facture 230, fournisseur 7, 15 000 € HT. genererEcritureFacture($facture) → D 606100 15 000, C 401002 15 000.

## 6. Voir aussi

- [IAchatIntracommunautaireService](./IAchatIntracommunautaireService.md)
- [AchatCreditService](./AchatCreditService.md)
- CompteTiersService, CompteCategoriePrestationService
