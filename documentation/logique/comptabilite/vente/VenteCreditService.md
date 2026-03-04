# VenteCreditService — Service Vente à crédit

**Fichier :** `modules/comptabilite/src/App/Services/Vente/VenteCreditService.php`  
**Interface :** [IVenteCreditService](./IVenteCreditService.md)

---

## 1. Importance de la classe

Le **VenteCreditService** est l’implémentation du flux **« Vente à crédit »** (flux 1). Il assure que seules les factures et paiements concernant un **client** (tiers de type CLIENT) déclenchent des écritures de vente et d’encaissement. Il ne contient pas la logique complète de construction des écritures : il vérifie le contexte (client) puis délègue à :

- **FactureEcritureComptableService** pour l’écriture de facture ;
- **PaiementEcritureComptableService** pour l’écriture d’encaissement.

Son rôle est donc de **filtrer par type de flux (vente client)** et de **orchestrer** les services existants.

---

## 2. Moment d’intervention

Le service est utilisé :

| Moment | Appelant typique | Méthode |
|--------|-------------------|--------|
| Après émission / validation d’une **facture client** à régler ultérieurement | Workflow facture, ou API `POST .../ventes-ecritures/credit/facture/{factureId}` | `genererEcritureFacture($facture)` |
| Lors de l’**enregistrement d’un paiement client** (règlement d’une facture) | Workflow paiement, ou API `POST .../ventes-ecritures/credit/encaissement/{paiementId}` | `genererEcritureEncaissement($paiement)` |

Il ne doit **pas** être utilisé pour une facture ou un paiement fournisseur (voir modules Achat).

---

## 3. Logique de programmation implémentée

### 3.1 Dépendances (constructeur)

```text
FactureEcritureComptableService  → génération écriture facture (Client D, Ventes C, TVA C)
PaiementEcritureComptableService → génération écriture encaissement (Banque D, Client C)
```

### 3.2 `genererEcritureFacture(Facture $facture)`

1. Charger la relation `tiers` si nécessaire (`loadMissing('tiers')`).
2. Vérifier que `$facture->tiers` existe et que `tiers->type === 'CLIENT'`.
3. Si non : lever `InvalidArgumentException` avec un message explicite.
4. Si oui : appeler `FactureEcritureComptableService::genererEcritureComptable($facture)` et retourner l’`EcritureComptable` créée.

### 3.3 `genererEcritureEncaissement(Paiement $paiement)`

1. Charger la relation `tiers` si nécessaire.
2. Vérifier que le paiement concerne un tiers de type **CLIENT**.
3. Si non : lever `InvalidArgumentException`.
4. Si oui : appeler `PaiementEcritureComptableService::genererEcritureComptable($paiement)` et retourner l’écriture.

### 3.4 Méthodes privées

- **verifierFactureClient(Facture $facture)** : vérifie tiers présent et type CLIENT.
- **verifierPaiementClient(Paiement $paiement)** : même vérification pour le paiement.

Toute la construction des lignes d’écriture (comptes 411, 707, 44571, 512, etc.) est déléguée aux deux services facture/paiement.

---

## 4. Tables impliquées

| Table | Lecture / Écriture | Rôle |
|-------|--------------------|------|
| **factures** | Lecture | Données de la facture (montants, date, tiers_id, etc.). |
| **paiements** | Lecture | Données du paiement (montant, date, moyen, journal, tiers_id). |
| **tiers** | Lecture | Vérification du type CLIENT et résolution du compte client (411). |
| **ecritures_comptables** | Écriture | Création des en-têtes (une pour la facture, une pour l’encaissement). |
| **lignes_ecritures_comptables** | Écriture | Création des lignes (débit/crédit par compte). |
| **facture_prestations**, **plan_comptable**, **journaux_comptables**, etc. | Lecture | Utilisées indirectement par `FactureEcritureComptableService` et `PaiementEcritureComptableService`. |

---

## 5. Exemple concret

### Données métier

- **Client :** SARL Dupont (tiers_id = 10, type = CLIENT).
- **Facture FAC-2026-001 :** 2 000 € HT, TVA 20 % → 2 400 € TTC, date 01/03/2026, règlement à 30 jours.
- **Paiement :** 2 400 € le 31/03/2026 par virement (paiement_id = 55).

### Code

```php
use Asnec\Comptabilite\App\Interfaces\Vente\IVenteCreditService;

$service = app(IVenteCreditService::class);

// 1) À l’émission de la facture
$facture = Facture::find(123); // FAC-2026-001
$ecritureFacture = $service->genererEcritureFacture($facture);
// → ecritures_comptables : 1 enregistrement (type_ecriture = 'facture', facture_id = 123)
// → lignes_ecritures_comptables : 3 lignes (411 D 2400, 707 C 2000, 44571 C 400)

// 2) Lors du règlement
$paiement = Paiement::find(55);
$ecritureEncaissement = $service->genererEcritureEncaissement($paiement);
// → ecritures_comptables : 1 enregistrement (type_ecriture = 'paiement', paiement_id = 55)
// → lignes_ecritures_comptables : 2 lignes (512 D 2400, 411 C 2400)
```

### Cas d’erreur

```php
$factureFournisseur = Facture::find(999); // facture fournisseur (tiers type = FOURNISSEUR)
$service->genererEcritureFacture($factureFournisseur);
// → InvalidArgumentException : "La facture doit être associée à un tiers de type CLIENT pour une vente à crédit."
```

---

## 6. Voir aussi

- [IVenteCreditService](./IVenteCreditService.md) — contrat du flux.
- `FactureEcritureComptableService` — génération de l’écriture de facture.
- `PaiementEcritureComptableService` — génération de l’écriture d’encaissement.
- Documentation métier : `documentation/metiers/comptabilite/ecritures-comptable/01 - Écritures d'achats et de ventes/ecritures_comptables_ventes.md` (vente à crédit).
