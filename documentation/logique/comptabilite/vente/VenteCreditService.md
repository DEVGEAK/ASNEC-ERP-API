# VenteCreditService — Service Vente à crédit

**Fichier :** `modules/comptabilite/src/App/Services/Vente/VenteCreditService.php`  
**Interface :** [IVenteCreditService](./IVenteCreditService.md)

---

## 1. Importance en comptabilité

Le **VenteCreditService** implémente le flux de la **vente à crédit** (prestation ou marchandise livrée, règlement différé). Il garantit que seules les factures et paiements concernant un **client** (tiers de type CLIENT) génèrent des écritures de vente et d’encaissement. Il ne calcule pas lui‑même les comptes ni les lignes : il **vérifie le contexte** (tiers = CLIENT) puis **délègue** à :

- **FactureEcritureComptableService** pour l’écriture de facture (Client D, Ventes C, TVA C) ;
- **PaiementEcritureComptableService** pour l’écriture d’encaissement (Trésorerie D, Client C).

Son rôle est donc de **filtrer par flux (vente client)** et d’**orchestrer** les services existants.

---

## 2. Moment d’intervention

| Moment | Appelant | Méthode |
|--------|----------|--------|
| Après émission / validation d’une **facture client** à régler ultérieurement | Workflow facture ou API `POST .../ventes-ecritures/credit/facture/{factureId}` | `genererEcritureFacture($facture)` |
| Lors de l’**enregistrement d’un paiement client** | Workflow paiement ou API `POST .../ventes-ecritures/credit/encaissement/{paiementId}` | `genererEcritureEncaissement($paiement)` |

---

## 3. Logique de programmation et écritures

### 3.1 Dépendances

- **FactureEcritureComptableService** : construction de l’écriture de facture.
- **PaiementEcritureComptableService** : construction de l’écriture d’encaissement.

### 3.2 genererEcritureFacture(Facture $facture)

1. Charger la relation `tiers` si besoin (`loadMissing('tiers')`).
2. **Vérifier** : `$facture->tiers` existe et `tiers->type === 'CLIENT'`. Sinon lever `InvalidArgumentException`.
3. Appeler `FactureEcritureComptableService::genererEcritureComptable($facture)` et retourner l’`EcritureComptable`.

La logique détaillée des écritures est dans **FactureEcritureComptableService** :

- **Vérifications** : facture de type `facture`, tiers FOURNISSEUR ou CLIENT (ici toujours CLIENT), date, numéro, au moins une prestation.
- **Chargement** : `tiers.entreprise`, `facture_prestations.prestation.categoriePrestation`, `facture_prestations.taxes.taxe` (et enfants).
- **Compte client** : **tiers** → `compte_client_id` → `compte_defaut_client_id` ; **entreprise** → `compte_client_par_defaut_id` (CompteTiersService.resoudreCompteClient).
- **Comptes de vente** : pour chaque **facture_prestation** → **prestation** → **categoriePrestation** ; puis **catégorie** → `compte_plan_comptable_vente_id` → `compte_defaut_vente_id` ; **entreprise** → `compte_vente_par_defaut_id` (CompteCategoriePrestationService.resoudreCompteVente). Montants HT groupés par compte.
- **Comptes de taxes** : pour chaque **facture_prestation_taxe** (taxe parente et enfants comptabilisables) : **taxe** → `compte_collecte_id` ; si taxe enfant sans compte, compte du parent ; si TVA sans compte → `entreprise.compte_tva_collectee_par_defaut_id`. Lignes en **crédit**.
- **Écriture** : journal VE, une ligne **débit** client (TTC), lignes **crédit** ventes (HT) et **crédit** taxes. Vérification équilibre, mise à jour `montant_non_lettre`.

### 3.3 genererEcritureEncaissement(Paiement $paiement)

1. Charger la relation `tiers` si besoin.
2. **Vérifier** : le paiement concerne un tiers de type **CLIENT**. Sinon lever `InvalidArgumentException`.
3. Appeler `PaiementEcritureComptableService::genererEcritureComptable($paiement)` et retourner l’écriture.

Côté **PaiementEcritureComptableService** (pour un paiement client) :

- **Compte client** : même résolution que ci‑dessus (tiers → entreprise).
- **Compte trésorerie** : journal du **moyen de paiement** → CompteJournalService.resoudreCompteTresorerie (ex. 512, 530).
- **Écriture** : une ligne **crédit** client, une ligne **débit** trésorerie.

### 3.4 Méthodes privées

- **verifierFactureClient(Facture $facture)** : s’assure que le tiers existe et est de type CLIENT.
- **verifierPaiementClient(Paiement $paiement)** : idem pour le paiement.

---

## 4. Tables impliquées

| Table | Lecture / Écriture | Rôle |
|-------|--------------------|------|
| **factures** | Lecture | Données facture (tiers_id, date, montants, type). |
| **facture_prestations** | Lecture | Lignes (prestation_id, quantity, montant_prestation). |
| **prestations** | Lecture | Lien vers categoriePrestation. |
| **categorie_prestation** | Lecture | Comptes de vente (compte_plan_comptable_vente_id, compte_defaut_vente_id). |
| **facture_prestation_taxes** | Lecture | Taxes par ligne (taxe_id, montant_taxe). |
| **taxes** | Lecture | compte_collecte_id, est_comptabilisable. |
| **tiers** | Lecture | type, compte_client_id, compte_defaut_client_id. |
| **entreprises** | Lecture | Comptes par défaut (client, vente, TVA collectée). |
| **paiements** | Lecture | Montant, date, tiers_id, moyen_paiement_id, journal_id. |
| **moyen_paiement** | Lecture | journal_id. |
| **journaux_comptables** | Lecture | Journal VE, journal du moyen de paiement. |
| **ecritures_comptables** | Écriture | En-têtes des écritures. |
| **lignes_ecritures_comptables** | Écriture | Lignes débit/crédit. |
| **plan_comptable** (instances) | Lecture | Comptes utilisés (411, 707, 44571, 512, etc.). |

---

## 5. Exemple concret reflétant l’implémentation

### Données

- **Tiers** : SARL Dupont (id = 10, type = CLIENT, compte_client_id = 411001).
- **Prestation** : « Formation » (id = 5, categorie_prestation_id = 2). **Catégorie** id = 2 : « Prestations de services », compte_plan_comptable_vente_id = 707200.
- **Facture** 123 : 1 ligne (prestation 5, 2 000 € HT, qté 1). **Taxe** : TVA 20 % (taxe_id = 1, compte_collecte_id = 445710), montant 400 €.
- **Paiement** 55 : 2 400 €, tiers_id = 10, moyen = Virement (journal BQ, compte trésorerie 512000).

### Code

```php
use Asnec\Comptabilite\App\Interfaces\Vente\IVenteCreditService;

$service = app(IVenteCreditService::class);

// 1) Écriture de facture
$facture = Facture::find(123);
$ecritureFacture = $service->genererEcritureFacture($facture);
```

En base, l’écriture de facture (journal VE) a 3 lignes :

- **D 411001** (Clients) 2 400,00  
- **C 707200** (Ventes) 2 000,00  
- **C 445710** (TVA collectée) 400,00  

Résolution réelle : client via tiers 10 → 411001 ; vente via prestation 5 → catégorie 2 → 707200 ; TVA via taxe 1 → 445710.

```php
// 2) Écriture d’encaissement
$paiement = Paiement::find(55);
$ecritureEncaissement = $service->genererEcritureEncaissement($paiement);
```

En base, l’écriture d’encaissement (journal BQ) :

- **D 512000** (Banque) 2 400,00  
- **C 411001** (Clients) 2 400,00  

### Cas d’erreur

```php
$factureFournisseur = Facture::find(999); // tiers type = FOURNISSEUR
$service->genererEcritureFacture($factureFournisseur);
// → InvalidArgumentException : "La facture doit être associée à un tiers de type CLIENT pour une vente à crédit."
```

---

## 6. Voir aussi

- [IVenteCreditService](./IVenteCreditService.md)
- **FactureEcritureComptableService** : résolution tiers → catégorie prestation → taxes, création écriture facture
- **PaiementEcritureComptableService** : résolution tiers + trésorerie, création écriture encaissement
- **CompteTiersService** : résolution compte client (tiers → entreprise)
- **CompteCategoriePrestationService** : résolution compte vente (catégorie → entreprise)
- Doc métier : `documentation/metiers/comptabilite/ecritures-comptable/01 - Écritures d'achats et de ventes/ecritures_comptables_ventes.md`
