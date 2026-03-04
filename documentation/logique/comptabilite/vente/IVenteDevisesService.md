# IVenteDevisesService — Interface Vente en devises

**Fichier :** `modules/comptabilite/src/App/Interfaces/Vente/IVenteDevisesService.php`

---

## 1. Importance en comptabilité

L’interface **IVenteDevisesService** couvre le cas comptable des **ventes en devises étrangères** : facturation et encaissement dans une devise autre que l’unité comptable (ex. EUR, USD). Les écritures sont généralement libellées en devise locale (ou en devise avec conversion), et les **différences de change** (écarts entre le cours à la facture et au paiement, ou à la clôture) sont enregistrées en **668 – Charges de change** (pertes) ou **768 – Produits de change** (gains).

En pratique :

- **À l’émission de la facture en devises** : on enregistre la créance et le produit (Client D, Ventes C, TVA C) avec conversion au cours du jour ou selon règle métier.
- **À la régularisation des différences de change** : on enregistre l’écart (gain ou perte) : par exemple **D 668** (perte) / **C 411** (client) ou **D 411** / **C 768** (gain), selon le sens de la variation.

Ce flux se distingue des ventes en monnaie locale (crédit, comptant, etc.) et des ventes intracommunautaires.

---

## 2. Moment d’intervention

| Événement | Méthode | Rôle comptable |
|-----------|--------|-----------------|
| **Émission d’une facture client en devise étrangère** | `genererEcritureFactureDevises(Facture $facture)` | Constater la créance et le produit (avec conversion si applicable). |
| **Régularisation des différences de change** | `genererEcritureDifferenceChange(Facture $facture, float $montantDifference)` | Constater gain (768) ou perte (668) de change. |

---

## 3. Logique de programmation et écritures

### 3.1 Écriture de facture en devises (prévue par l’interface)

- **Vérifications** : Si le type de la facture est `facture`, alors on poursuit ; sinon exception. Si un tiers est lié et de type CLIENT, alors on poursuit ; sinon exception. Si date et numéro de facture sont renseignés et qu’il existe au moins une prestation, alors on poursuit ; sinon exception. Si la facture est libellée en devise (devise_id ou champ équivalent) et que le cours ou le montant converti est disponible, alors on poursuit ; sinon selon règles métier.
- **Compte client (411)** : Résolution comme pour la vente à crédit (tiers → entreprise). Ligne **débit** (montant TTC converti).
- **Comptes de vente (707, etc.)** : Résolution par prestation → catégorie. Lignes **crédit** (HT converti par compte).
- **Comptes de taxes (44571, etc.)** : Résolution par taxe. Lignes **crédit** (TVA convertie).
- **Construction** : Journal VE (ou journal dédié devises). Lignes comme une facture classique, avec montants en unité comptable (conversion). Équilibre ; sauvegarde.

**État actuel** : **Non implémenté**. `genererEcritureFactureDevises` lève une `RuntimeException` : « Flux 7 (Vente en devises) non implémenté. »

### 3.2 Écriture de différence de change (prévue par l’interface)

- **Vérifications** : Si la facture existe et est en devises, alors on poursuit. Si le montant de la différence est non nul (positif = gain, négatif = perte), alors on poursuit.
- **Comptes** : 668 (charges de change) pour une perte (débit) ; 768 (produits de change) pour un gain (crédit). Contrepartie : compte **411** (client) pour ajuster la créance.
- **Construction** : Une écriture d’ajustement : par exemple D 668 / C 411 (perte) ou D 411 / C 768 (gain). Équilibre ; sauvegarde.

**État actuel** : **Non implémenté**. `genererEcritureDifferenceChange` lève une `RuntimeException` : « Flux 7 (Différence de change) non implémenté. »

---

## 4. Tables impliquées (attendues)

| Table | Rôle |
|-------|------|
| **factures** | Lecture : facture client (montants, devise, cours, montants convertis). |
| **facture_prestations**, **prestations**, **categorie_prestation** | Lecture : comptes de vente. |
| **facture_prestation_taxes**, **taxes** | Lecture : comptes TVA. |
| **tiers** | Lecture : type CLIENT, comptes client. |
| **entreprises** | Lecture : comptes par défaut ; devise de l’unité comptable. |
| **devises** (si existe) | Lecture : cours, code devise. |
| **journaux_comptables** | Lecture : journal VE ou journal devises. |
| **plan_comptable** (instances) | Lecture : 411, 707, 44571, 668, 768. |
| **ecritures_comptables** | Écriture : en-têtes. |
| **lignes_ecritures_comptables** | Écriture : lignes débit/crédit. |

---

## 5. Exemple concret (comportement actuel)

```php
$facture = Facture::find(150); // facture en USD
$service = app(IVenteDevisesService::class);
$ecriture = $service->genererEcritureFactureDevises($facture);
// RuntimeException: Flux 7 (Vente en devises) non implémenté.

$ecritureChange = $service->genererEcritureDifferenceChange($facture, -50.0); // perte 50
// RuntimeException: Flux 7 (Différence de change) non implémenté.
```

Aucune écriture n’est générée. Pour les ventes en monnaie locale, utiliser **VenteCreditService** ou **VenteComptantService**.

---

## 6. Implémentation de référence

- **Classe :** `Asnec\Comptabilite\App\Services\Vente\VenteDevisesService`
- **Documentation détaillée :** [VenteDevisesService.md](./VenteDevisesService.md)
