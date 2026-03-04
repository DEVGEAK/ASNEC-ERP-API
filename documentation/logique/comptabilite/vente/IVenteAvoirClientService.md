# IVenteAvoirClientService — Interface Avoir client

**Fichier :** `modules/comptabilite/src/App/Interfaces/Vente/IVenteAvoirClientService.php`

---

## 1. Importance en comptabilité

L’interface **IVenteAvoirClientService** couvre le cas comptable de l’**avoir client** : réduction ou annulation d’une vente (retour marchandise, geste commercial, erreur de facturation). L’avoir constate une **diminution de la créance client** et l’**annulation (ou la réduction) du produit et de la TVA collectée** ; il peut ensuite être **imputé** sur une facture existante (réduction du solde à payer) ou **remboursé** au client (sortie de trésorerie).

En pratique :

- **À l’émission de l’avoir** : on enregistre l’annulation (ou la réduction) de la vente et de la TVA : **crédit** des comptes **Ventes** (701/707) et **TVA collectée** (443/44571), **débit** du compte **Clients** (411) — la créance client diminue.
- **À l’imputation de l’avoir sur une facture** : on constate le lettrage entre l’avoir et la facture : même compte **411**, une ligne en débit (avoir) et une en crédit (facture) pour le montant imputé.
- **Au remboursement de l’avoir** : on constate la sortie de caisse ou de banque : **débit Clients** (411), **crédit Banque/Caisse** (512/530) — on « paye » le client.

Ce flux se distingue des ventes à crédit, au comptant et des acomptes ; il est le symétrique comptable de la facture de vente.

---

## 2. Moment d’intervention

| Événement | Méthode | Rôle comptable |
|-----------|--------|-----------------|
| **Émission / validation d’un avoir client** | `genererEcritureAvoir(Facture $avoir)` | Constater l’avoir : Ventes (C), TVA collectée (C), Clients (D). |
| **Imputation de l’avoir sur une facture** | `genererEcritureImputationAvoir(int $avoirId, int $factureId, float $montantImputation)` | Constater le lettrage : 411 (D) avoir, 411 (C) facture. |
| **Remboursement de l’avoir au client** | `genererEcritureRemboursement(int $avoirId, Paiement $paiement)` | Constater la sortie de trésorerie : Clients (D), Banque/Caisse (C). |

---

## 3. Logique de programmation et écritures

### 3.1 Écriture d’avoir (déléguée à AvoirService::genererEcritureAvoirPourFacture)

- **Vérifications** : Si une écriture de type `avoir` existe déjà pour cette facture (facture_id, type_ecriture = 'avoir'), on la retourne sans en créer une nouvelle. Sinon, si le **tag** de l’avoir est `client`, alors on poursuit ; sinon exception (VenteAvoirClientService impose tag = 'client').
- **Compte client (411)** : Résolu via CompteTiersService.resoudreCompteClient(tiers, entreprise). Si `tiers.compte_client_id` renseigné → on l’utilise. Sinon `tiers.compte_defaut_client_id`. Sinon `entreprise.compte_client_par_defaut_id`. Sinon → exception. Utilisé pour la **ligne débit** (diminution de la créance).
- **Comptes de vente (701)** : Dans l’implémentation actuelle (AvoirService.creerEcritureAvoir), le compte vente est obtenu par getCompte('701000', entreprise.id) — compte fixe pour l’annulation de vente. Ligne en **crédit** (montant HT de l’avoir).
- **Compte TVA collectée (443)** : Obtenu par getCompte('443000', entreprise.id). Ligne en **crédit** (montant TVA de l’avoir).
- **Journal** : Journal « Ventes » pour le tag client (getJournal(entreprise_id, 'client') — typiquement VE).
- **Construction** : En-tête dans `ecritures_comptables` (type_ecriture = 'avoir', type_piece = 'avoir_client'). Ligne 1 : compte **ventes** (701), **crédit** = montant HT. Ligne 2 : compte **TVA** (443), **crédit** = montant TVA. Ligne 3 : compte **client** (411), **débit** = montant TTC. Vérification équilibre ; sauvegarde.

### 3.2 Écriture d’imputation avoir (déléguée à AvoirService::imputerAvoir)

- **Vérifications** : Si l’avoir a pour type `avoir`, alors on poursuit ; sinon exception. Si la facture cible a pour type `facture`, alors on poursuit ; sinon exception. Si avoir.tiers_id = facture.tiers_id, alors on poursuit ; sinon exception. Si avoir.tag = facture.tag (client), alors on poursuit ; sinon exception. Si aucune imputation existante (avoir_imputations) pour ce couple (avoir_id, facture_id), alors on poursuit ; sinon exception. Montant à imputer : si fourni, on l’utilise ; sinon minimum(solde avoir, solde facture). Si montant ≤ solde avoir et ≤ solde facture, alors on poursuit ; sinon exception.
- **Compte client (411)** : Résolu via CompteTiersService.resoudreCompteClient(tiers, entreprise). Même compte pour les deux lignes (lettrage interne).
- **Construction** : Journal VE (tag client). En-tête (type_ecriture = 'avoir', type_piece = 'imputation_avoir_client'). Ligne 1 : compte **411**, **débit** = montant imputation (avoir). Ligne 2 : compte **411**, **crédit** = montant imputation (facture). Équilibre ; mise à jour avoir (montant_impute_avoir, statut_avoir) et facture (montant_paye, montant_restant, etat_paiement) ; enregistrement dans avoir_imputations.

### 3.3 Écriture de remboursement avoir (déléguée à AvoirService::rembourserAvoir)

- **Vérifications** : Si l’avoir a pour type `avoir`, alors on poursuit ; sinon exception. Si l’avoir n’est pas déjà remboursé (statut_avoir ≠ 'rembourse'), alors on poursuit ; sinon exception. Si l’avoir n’a pas déjà été partiellement imputé (montant_impute_avoir = 0), alors on peut rembourser ; sinon exception. Montant à rembourser = |avoir.montant_ttc|.
- **Journal** : Si `journal_id` est fourni (ex. via Paiement), on l’utilise. Sinon, si le **moyen de paiement** (moyen_paiement_id) a un `journal_id` associé, on l’utilise ; sinon exception « Le moyen de paiement n'a pas de journal configuré ».
- **Compte client (411)** : Résolu via CompteTiersService.resoudreCompteClient(tiers, entreprise). Ligne **débit** (diminution de la créance = on « paye » le client).
- **Compte de trésorerie (512, 530)** : Résolu **à partir du journal** via CompteJournalService.resoudreCompteTresorerie(journal). Si journal.compte_tresorerie_id renseigné → on l’utilise. Sinon compte_defaut_tresorerie_id. Sinon selon type_journal (caisse → 571, banque → 521). Ligne **crédit** (sortie de trésorerie).
- **Construction** : Création d’un **paiement** (type = 'sortant' pour client, ref = RBT-…). En-tête écriture (type_ecriture = 'paiement', type_piece = 'paiement_client'). Ligne 1 : compte **411**, **débit** = montant. Ligne 2 : compte **trésorerie**, **crédit** = montant. Équilibre. Mise à jour avoir (statut_avoir = 'rembourse', montant_rembourse, date_remboursement).

---

## 4. Tables impliquées

| Table | Rôle |
|-------|------|
| **factures** | Lecture : avoir (type, tag, montant_ht, montant_tva, montant_ttc, tiers_id, numero_facture, date_facture) ; facture cible (type, tiers_id, tag, montant_restant, montant_paye). |
| **tiers** | Lecture : type, comptes client (compte_client_id, compte_defaut_client_id). |
| **entreprises** | Lecture : comptes par défaut (compte_client_par_defaut_id) ; contexte. |
| **paiements** | Lecture/Écriture : remboursement (moyen_paiement_id, journal_id pour résolution journal). |
| **moyen_paiement** | Lecture : journal_id (si journal non fourni). |
| **journaux_comptables** | Lecture : journal VE (avoir, imputation), journal du moyen de paiement (remboursement). |
| **plan_comptable** (instances) | Lecture : comptes 411, 701, 443, 512, 530. |
| **ecritures_comptables** | Écriture : en-têtes (avoir, imputation, remboursement). |
| **lignes_ecritures_comptables** | Écriture : lignes débit/crédit. |
| **avoir_imputations** | Écriture : enregistrement imputation (avoir_id, facture_id, montant_impute, ecriture_comptable_id). |

---

## 5. Exemple concret reflétant l’implémentation

### Contexte

- **Avoir** : AVR-2026-001, tag = client, tiers_id = 10, montant_ht = 1 000 €, montant_tva = 200 €, montant_ttc = 1 200 €. Compte client 411001, compte vente 701000, compte TVA 443000.
- **Imputation** : avoir 1 200 € imputé sur facture FAC-2026-005 (même client, solde 2 000 €).
- **Remboursement** : avoir 1 200 € remboursé par virement (moyen_paiement → journal BQ, compte 512000). Paiement fourni avec moyen_paiement_id et journal_id.

### Appel 1 — Écriture avoir

```php
$avoir = Facture::find(200); // AVR-2026-001, tag = client
$service = app(IVenteAvoirClientService::class);
$ecritureAvoir = $service->genererEcritureAvoir($avoir);
```

**Résultat en base** : Journal VE, 3 lignes — C 701000 (Ventes) 1 000,00 ; C 443000 (TVA) 200,00 ; D 411001 (Clients) 1 200,00.

### Appel 2 — Écriture imputation

```php
$ecritureImputation = $service->genererEcritureImputationAvoir(200, 123, 1200);
```

**Résultat en base** : Journal VE, 2 lignes — D 411001 (avoir) 1 200,00 ; C 411001 (facture) 1 200,00. Table avoir_imputations mise à jour.

### Appel 3 — Écriture remboursement

```php
$paiement = new Paiement(['moyen_paiement_id' => 1, 'journal_id' => 2]);
$ecritureRemboursement = $service->genererEcritureRemboursement(200, $paiement);
```

**Résultat en base** : Paiement créé (type sortant). Écriture journal BQ — D 411001 (Clients) 1 200,00 ; C 512000 (Banque) 1 200,00.

---

## 6. Implémentation de référence

- **Classe :** `Asnec\Comptabilite\App\Services\Vente\VenteAvoirClientService`
- **Documentation détaillée :** [VenteAvoirClientService.md](./VenteAvoirClientService.md)
