# VenteDevisesService — Service Vente en devises

**Fichier :** `modules/comptabilite/src/App/Services/Vente/VenteDevisesService.php`  
**Interface :** [IVenteDevisesService](./IVenteDevisesService.md)

---

## 1. Importance en comptabilité

Le **VenteDevisesService** est prévu pour implémenter le flux des **ventes en devises étrangères** et la **régularisation des différences de change** (comptes 668 / 768). À ce jour, le service **ne contient aucune logique métier** : les deux méthodes `genererEcritureFactureDevises` et `genererEcritureDifferenceChange` lèvent une **RuntimeException** et aucune écriture n’est créée.

---

## 2. Moment d’intervention

| Moment | Appelant | Méthode |
|--------|----------|--------|
| **Facture en devises** | API ou workflow | `genererEcritureFactureDevises($facture)` → **non implémenté** (exception). |
| **Différence de change** | API ou workflow | `genererEcritureDifferenceChange($facture, $montantDifference)` → **non implémenté** (exception). |

---

## 3. Logique de programmation et écritures

### 3.1 Comportement actuel

- **genererEcritureFactureDevises(Facture $facture)** : aucune vérification. **RuntimeException** : *« Flux 7 (Vente en devises) non implémenté. »*
- **genererEcritureDifferenceChange(Facture $facture, float $montantDifference)** : aucune vérification. **RuntimeException** : *« Flux 7 (Différence de change) non implémenté. »*

### 3.2 Logique attendue (à implémenter)

**Facture devises** : Vérifications (type facture, tiers CLIENT, date, numéro, prestations). Résolution des comptes client (411), ventes (707), taxes (44571) comme pour la vente à crédit ; montants convertis en unité comptable. Journal VE (ou journal devises). Construction écriture (D client, C ventes, C taxes). Équilibre ; sauvegarde.

**Différence de change** : Montant positif = gain → C 768, D 411 (ou schéma équivalent). Montant négatif = perte → D 668, C 411. Équilibre ; sauvegarde.

---

## 4. Tables impliquées (attendues)

| Table | Lecture / Écriture | Rôle |
|-------|--------------------|------|
| **factures** | Lecture | Montants, devise, cours, conversion. |
| **facture_prestations**, **prestations**, **categorie_prestation** | Lecture | Comptes de vente. |
| **facture_prestation_taxes**, **taxes** | Lecture | Comptes TVA. |
| **tiers**, **entreprises** | Lecture | Comptes client, devise société. |
| **journaux_comptables** | Lecture | Journal VE / devises. |
| **plan_comptable** (instances) | Lecture | 411, 707, 44571, 668, 768. |
| **ecritures_comptables**, **lignes_ecritures_comptables** | Écriture | À créer lors de l’implémentation. |

---

## 5. Exemple concret (comportement actuel)

```php
$facture = Facture::find(150);
$service = app(IVenteDevisesService::class);
$service->genererEcritureFactureDevises($facture);   // RuntimeException
$service->genererEcritureDifferenceChange($facture, -50.0); // RuntimeException
```

---

## 6. Voir aussi

- [IVenteDevisesService](./IVenteDevisesService.md)
- [VenteCreditService](./VenteCreditService.md) (flux facture standard en monnaie locale)
