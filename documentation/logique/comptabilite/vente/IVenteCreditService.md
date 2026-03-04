# IVenteCreditService — Interface Vente à crédit

**Fichier :** `modules/comptabilite/src/App/Interfaces/Vente/IVenteCreditService.php`

---

## 1. Importance en comptabilité

L’interface **IVenteCreditService** couvre le cas comptable de la **vente à crédit** (prestation de service ou vente de marchandises à crédit) : le client ne règle pas au comptant ; la **créance client** est constatée à l’émission de la facture et sera **soldée** lors de l’encaissement ultérieur (règlement à 30 j, 45 j, etc.).

En pratique :

- **À la facture** : on enregistre la naissance de la créance (débit du compte **Clients**) et la constatation du produit (crédit des comptes **Ventes** et **TVA collectée**).
- **À l’encaissement** : on enregistre la disparition de la créance (crédit **Clients**) et l’augmentation de la trésorerie (débit **Banque** ou **Caisse**).

Ce flux est distinct de la vente au comptant (facture + encaissement simultanés), des acomptes, des avoirs et des ventes intracommunautaires.

---

## 2. Moment d’intervention

| Événement | Méthode | Rôle comptable |
|-----------|--------|-----------------|
| **Émission / validation d’une facture client** à régler ultérieurement | `genererEcritureFacture(Facture $facture)` | Constater la créance et le produit : Client (D), Ventes (C), TVA collectée (C). |
| **Encaissement d’un paiement client** (règlement de la facture) | `genererEcritureEncaissement(Paiement $paiement)` | Constater le recouvrement : Banque/Caisse (D), Client (C). |

---

## 3. Logique de programmation et écritures

L’interface impose uniquement le contrat (deux méthodes). La logique détaillée (vérifications, résolution des comptes, construction de l’écriture) et les **tableaux récapitulatifs des champs** sont décrits dans [VenteCreditService.md](./VenteCreditService.md) : **écriture facture** → § 3.2 à § 3.5 ; **écriture paiement (encaissement)** → § 3.7 à § 3.10. Résumé :

### 3.1 Écriture de facture (déléguée à FactureEcritureComptableService)

- **Vérifications** : Si le type de la facture est `facture`, alors on poursuit ; sinon exception. Si un tiers est lié et de type CLIENT, alors on poursuit ; sinon exception. Si date et numéro de facture sont renseignés et qu’il existe au moins une prestation, alors on poursuit ; sinon exception.
- **Compte client (411)** : Si `tiers.compte_client_id` est renseigné → on l’utilise. Sinon si `tiers.compte_defaut_client_id` est renseigné → on l’utilise. Sinon si `entreprise.compte_client_par_defaut_id` est renseigné → on l’utilise. Sinon → exception (compte client obligatoire).
- **Comptes de vente (707, etc.)** : Pour chaque ligne, prestation → catégorie. Si `categorie_prestation.compte_plan_comptable_vente_id` est renseigné → on l’utilise. Sinon si `compte_defaut_vente_id` est renseigné → on l’utilise. Sinon si `entreprise.compte_vente_par_defaut_id` est renseigné → on l’utilise. Sinon → exception. Les montants HT sont groupés par compte.
- **Comptes de taxes (44571, etc.)** : Pour chaque taxe des lignes, si `est_comptabilisable = false` → on ignore. Si `taxe.compte_collecte_id` est renseigné → on l’utilise. Sinon si taxe enfant et parent a un `compte_collecte_id` → on utilise celui du parent. Sinon si TVA et `entreprise.compte_tva_collectee_par_defaut_id` est renseigné → on l’utilise. Sinon → exception ou taxe ignorée. Lignes en **crédit**.
- **Construction** : Journal VE. Une ligne **débit** client (TTC), des lignes **crédit** ventes (HT par compte), des lignes **crédit** taxes. Si total débit = total crédit alors écriture équilibrée et enregistrée ; sinon → exception.

### 3.2 Écriture d’encaissement (déléguée à PaiementEcritureComptableService)

- **Vérifications** : Si le paiement a un `tiers_id` renseigné, alors on poursuit ; sinon exception. Si le paiement a un `moyen_paiement_id` renseigné, alors on poursuit (nécessaire pour obtenir le journal) ; sinon exception. Si le type du paiement est `entrant` (client) ou `sortant` (fournisseur), alors on poursuit ; sinon exception. Si le montant du paiement est strictement supérieur à 0, alors on poursuit ; sinon exception. Si la date de paiement est renseignée, alors on poursuit ; sinon exception. *(VenteCreditService impose en plus : tiers de type CLIENT.)*
- **Journal** : Le journal n’est pas fixe (contrairement à la facture en VE). Si `paiement.moyen_paiement_id` est renseigné, on charge le **moyen de paiement** ; si le moyen de paiement existe et a un **journal** associé (`moyen_paiement.journal_id`), alors on utilise ce journal (ex. BQ pour virement, CA pour caisse) ; sinon exception. Si ce journal est actif et appartient à la même entreprise que le contexte, alors on l’utilise pour l’écriture ; sinon exception.
- **Compte client (411)** : Même hiérarchie que pour l’écriture facture. Si `tiers.compte_client_id` est renseigné → on l’utilise. Sinon si `tiers.compte_defaut_client_id` est renseigné → on l’utilise. Sinon si `entreprise.compte_client_par_defaut_id` est renseigné → on l’utilise. Sinon → exception (compte client obligatoire).
- **Compte de trésorerie (512, 530, etc.)** : Il est résolu **à partir du journal** (celui du moyen de paiement), et non du paiement directement. Si `journal.compte_tresorerie_id` est renseigné → on l’utilise. Sinon si `journal.compte_defaut_tresorerie_id` est renseigné → on l’utilise. Sinon selon `journal.type_journal` : si type caisse → compte de type 571 (Caisse), si type banque ou autre → compte de type 521 (Banques), recherché dans le plan comptable ; si trouvé → on l’utilise. Sinon → exception (compte de trésorerie obligatoire sur le journal).
- **Construction** : Journal = celui du **moyen de paiement** (ex. BQ, CA). Une ligne **crédit** client (montant du paiement), une ligne **débit** trésorerie (même montant). Si total débit = total crédit alors écriture équilibrée et enregistrée ; sinon → exception.

---

## 4. Tables impliquées

| Table | Rôle |
|-------|------|
| **factures** | Lecture : facture client (montants, date, tiers_id). |
| **facture_prestations** | Lecture : lignes de la facture (prestation_id, quantité, montant unitaire). |
| **prestations** | Lecture : lien vers la catégorie (categorie_prestation_id). |
| **categorie_prestation** | Lecture : comptes de vente (compte_plan_comptable_vente_id, compte_defaut_vente_id). |
| **facture_prestation_taxes** | Lecture : taxes par ligne (taxe_id, montant_taxe, is_parent, parent_taxe_id). |
| **taxes** | Lecture : compte de collecte (compte_collecte_id), est_comptabilisable. |
| **tiers** | Lecture : type CLIENT, comptes client (compte_client_id, compte_defaut_client_id). |
| **entreprises** | Lecture : comptes par défaut (compte_client_par_defaut_id, compte_vente_par_defaut_id, compte_tva_collectee_par_defaut_id). |
| **paiements** | Lecture : encaissement (montant, date, tiers_id, moyen_paiement_id, journal_id). |
| **moyen_paiement** | Lecture : journal_id pour la trésorerie. |
| **journaux_comptables** | Lecture : journal VE (facture), journal du moyen de paiement (encaissement). |
| **plan_comptable** (instances) | Lecture : comptes 411, 707, 44571, 512, etc. |
| **ecritures_comptables** | Écriture : en-têtes des écritures (facture et encaissement). |
| **lignes_ecritures_comptables** | Écriture : lignes débit/crédit par compte. |

---

## 5. Exemple concret reflétant l’implémentation

### Contexte

- **Client** : SARL Dupont (tiers_id = 10, type = CLIENT, compte_client_id = 411001).
- **Facture** FAC-2026-001 : 1 ligne « Formation » (prestation_id = 5, catégorie « Prestations de services », compte vente 707200), 2 000 € HT, quantité 1 ; TVA 20 % (taxe_id = 1, compte_collecte_id = 445710) → 400 € TVA, 2 400 € TTC. Règlement à 30 jours.
- **Paiement** : 2 400 € le 31/03 par virement (moyen de paiement → journal BQ, compte trésorerie 512000).

### Résolution des comptes (écriture facture)

- **Client** : tiers 10 → compte_client_id = 411001 → **411001**.
- **Vente** : prestation 5 → catégorie « Prestations de services » → compte_plan_comptable_vente_id = 707200 → **707200**.
- **TVA** : taxe 1 → compte_collecte_id = 445710 → **445710**.

### Appel 1 — Écriture de facture

```php
$facture = Facture::with([
    'tiers.entreprise',
    'facture_prestations.prestation.categoriePrestation',
    'facture_prestations.taxes.taxe',
])->find(123); // FAC-2026-001

$service = app(IVenteCreditService::class);
$ecritureFacture = $service->genererEcritureFacture($facture);
```

**Résultat en base (écriture facture)** :  
Journal VE, 3 lignes :

| Compte | Libellé           | Débit   | Crédit  |
|--------|-------------------|---------|---------|
| 411001 | Clients – Dupont  | 2 400,00 |         |
| 707200 | Ventes            |         | 2 000,00 |
| 445710 | TVA collectée     |         | 400,00   |

### Appel 2 — Écriture d’encaissement

```php
$paiement = Paiement::with('tiers')->find(55); // 2 400 €, client Dupont, moyen = virement
$ecritureEncaissement = $service->genererEcritureEncaissement($paiement);
```

**Résultat en base (écriture encaissement)** :  
Journal BQ (ou équivalent), 2 lignes :

| Compte | Libellé  | Débit   | Crédit  |
|--------|----------|---------|---------|
| 512000 | Banque   | 2 400,00 |         |
| 411001 | Clients  |         | 2 400,00 |

La créance née à la facture est ainsi soldée à l’encaissement ; les écritures sont enregistrées dans `ecritures_comptables` et `lignes_ecritures_comptables`.

---

## 6. Implémentation de référence

- **Classe :** `Asnec\Comptabilite\App\Services\Vente\VenteCreditService`
- **Documentation détaillée :** [VenteCreditService.md](./VenteCreditService.md)
