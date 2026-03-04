# IVenteComptantService — Interface Vente au comptant

**Fichier :** `modules/comptabilite/src/App/Interfaces/Vente/IVenteComptantService.php`

---

## 1. Importance en comptabilité

L’interface **IVenteComptantService** couvre le cas comptable de la **vente au comptant** : le client règle immédiatement à l’émission de la facture (règlement à la livraison, CB, espèces, virement instantané). La créance client et le produit sont constatés en même temps que l’encaissement ; il n’y a pas de décalage temporel entre facture et paiement.

En pratique :

- **À la facture** : on enregistre la naissance de la créance (débit du compte **Clients**) et la constatation du produit (crédit des comptes **Ventes** et **TVA collectée**).
- **À l’encaissement** (même opération) : on enregistre la disparition de la créance (crédit **Clients**) et l’augmentation de la trésorerie (débit **Banque** ou **Caisse**).

Ce flux se distingue de la vente à crédit (facture puis encaissement ultérieur), des acomptes clients, des avoirs et des ventes intracommunautaires.

---

## 2. Moment d’intervention

| Événement | Méthode | Rôle comptable |
|-----------|--------|-----------------|
| **Émission d’une facture client réglée immédiatement** (facture + paiement reçu en une fois) | `genererEcrituresFactureEtEncaissement(Facture $facture, Paiement $paiement)` | Constater en une opération : 1) facture → Client (D), Ventes (C), TVA (C) ; 2) encaissement → Banque/Caisse (D), Client (C). |

---

## 3. Logique de programmation et écritures

L’interface impose une seule méthode qui génère les deux écritures (facture puis encaissement). La logique détaillée est décrite dans [VenteComptantService.md](./VenteComptantService.md). Résumé :

### 3.1 Écriture de facture (déléguée à FactureEcritureComptableService)

- **Vérifications** : Si le type de la facture est `facture`, alors on poursuit ; sinon exception. Si un tiers est lié et de type CLIENT, alors on poursuit ; sinon exception. Si date et numéro de facture sont renseignés et qu’il existe au moins une prestation, alors on poursuit ; sinon exception.
- **Compte client (411)** : Si `tiers.compte_client_id` est renseigné → on l’utilise. Sinon si `tiers.compte_defaut_client_id` est renseigné → on l’utilise. Sinon si `entreprise.compte_client_par_defaut_id` est renseigné → on l’utilise. Sinon → exception (compte client obligatoire).
- **Comptes de vente (707, etc.)** : Pour chaque ligne, prestation → catégorie. Si `categorie_prestation.compte_plan_comptable_vente_id` est renseigné → on l’utilise. Sinon si `compte_defaut_vente_id` est renseigné → on l’utilise. Sinon si `entreprise.compte_vente_par_defaut_id` est renseigné → on l’utilise. Sinon → exception. Les montants HT sont groupés par compte.
- **Comptes de taxes (44571, etc.)** : Pour chaque taxe des lignes, si `est_comptabilisable = false` → on ignore. Si `taxe.compte_collecte_id` est renseigné → on l’utilise. Sinon si taxe enfant et parent a un `compte_collecte_id` → on utilise celui du parent. Sinon si TVA et `entreprise.compte_tva_collectee_par_defaut_id` est renseigné → on l’utilise. Sinon → exception ou taxe ignorée. Lignes en **crédit**.
- **Construction** : Journal VE. Une ligne **débit** client (TTC), des lignes **crédit** ventes (HT par compte), des lignes **crédit** taxes. Si total débit = total crédit alors écriture équilibrée et enregistrée ; sinon → exception.

### 3.2 Écriture d’encaissement (déléguée à PaiementEcritureComptableService)

- **Vérifications** : Si le paiement a un `tiers_id` renseigné, alors on poursuit ; sinon exception. Si le paiement a un `moyen_paiement_id` renseigné, alors on poursuit (nécessaire pour obtenir le journal) ; sinon exception. Si le type du paiement est `entrant` (client) ou `sortant` (fournisseur), alors on poursuit ; sinon exception. Si le montant du paiement est strictement supérieur à 0, alors on poursuit ; sinon exception. Si la date de paiement est renseignée, alors on poursuit ; sinon exception. *(VenteComptantService impose en plus : tiers de type CLIENT.)*
- **Journal** : Le journal n’est pas fixe. Si `paiement.moyen_paiement_id` est renseigné, on charge le **moyen de paiement** ; si le moyen de paiement existe et a un **journal** associé (`moyen_paiement.journal_id`), alors on utilise ce journal (ex. BQ, CA) ; sinon exception. Si ce journal est actif et appartient à la même entreprise que le contexte, alors on l’utilise pour l’écriture ; sinon exception.
- **Compte client (411)** : Si `tiers.compte_client_id` est renseigné → on l’utilise. Sinon si `tiers.compte_defaut_client_id` est renseigné → on l’utilise. Sinon si `entreprise.compte_client_par_defaut_id` est renseigné → on l’utilise. Sinon → exception (compte client obligatoire).
- **Compte de trésorerie (512, 530, etc.)** : Résolu **à partir du journal** (celui du moyen de paiement). Si `journal.compte_tresorerie_id` est renseigné → on l’utilise. Sinon si `journal.compte_defaut_tresorerie_id` est renseigné → on l’utilise. Sinon selon `journal.type_journal` : type caisse → compte type 571, type banque ou autre → compte type 521 (recherche dans le plan comptable) ; sinon → exception.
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

- **Client** : SARL Martin (tiers_id = 15, type = CLIENT, compte_client_id = 411002).
- **Facture** FAC-2026-002 : 1 ligne « Conseil » (prestation_id = 8, catégorie « Prestations de services », compte vente 707200), 1 500 € HT, quantité 1 ; TVA 20 % (taxe_id = 1, compte_collecte_id = 445710) → 300 € TVA, 1 800 € TTC. Règlement immédiat par CB.
- **Paiement** : 1 800 € le 15/03 par CB (moyen de paiement → journal CA, compte trésorerie 531000).

### Résolution des comptes (écriture facture)

- **Client** : tiers 15 → compte_client_id = 411002 → **411002**.
- **Vente** : prestation 8 → catégorie → compte_plan_comptable_vente_id = 707200 → **707200**.
- **TVA** : taxe 1 → compte_collecte_id = 445710 → **445710**.

### Appel — Écritures facture + encaissement

```php
$facture = Facture::with([
    'tiers.entreprise',
    'facture_prestations.prestation.categoriePrestation',
    'facture_prestations.taxes.taxe',
])->find(124); // FAC-2026-002

$paiement = Paiement::with('tiers')->find(60); // 1 800 €, client Martin, moyen = CB

$service = app(IVenteComptantService::class);
$resultat = $service->genererEcrituresFactureEtEncaissement($facture, $paiement);
```

**Résultat en base — Écriture facture** (journal VE, 3 lignes) :

| Compte | Libellé           | Débit   | Crédit  |
|--------|-------------------|---------|---------|
| 411002 | Clients – Martin  | 1 800,00 |         |
| 707200 | Ventes            |         | 1 500,00 |
| 445710 | TVA collectée     |         | 300,00   |

**Résultat en base — Écriture encaissement** (journal CA, 2 lignes) :

| Compte | Libellé  | Débit   | Crédit  |
|--------|----------|---------|---------|
| 531000 | Caisse   | 1 800,00 |         |
| 411002 | Clients  |         | 1 800,00 |

---

## 6. Implémentation de référence

- **Classe :** `Asnec\Comptabilite\App\Services\Vente\VenteComptantService`
- **Documentation détaillée :** [VenteComptantService.md](./VenteComptantService.md)
