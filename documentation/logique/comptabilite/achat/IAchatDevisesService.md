# IAchatDevisesService — Interface Achat en devises

**Fichier :** `modules/comptabilite/src/App/Interfaces/Achat/IAchatDevisesService.php`

## 1. Importance en comptabilité

Interface pour les **achats en devises** : facture et décaissement en devise étrangère, avec conversion et éventuelles différences de change (668/768).

## 2. Moment d’intervention

- `genererEcritureFacture(Facture $facture)` — Facture devises (non implémenté).
- `genererEcritureDecaissement(Paiement $paiement)` — Décaissement devises (non implémenté).

## 3. Logique

Prévue : facture avec conversion (401 C, 606 D, 44566 D). Décaissement 401 D, trésorerie C. **Actuel :** les deux méthodes lèvent RuntimeException « Flux Achat Devises : à implémenter. »

## 4. Tables impliquées

factures, facture_prestations, prestations, categorie_prestation, taxes, tiers, entreprises, paiements, moyen_paiement, journaux_comptables, plan_comptable, ecritures_comptables, lignes_ecritures_comptables.

## 5. Exemple

genererEcritureFacture($facture) → RuntimeException. genererEcritureDecaissement($paiement) → RuntimeException.

## 6. Implémentation

- **Classe :** `Asnec\Comptabilite\App\Services\Achat\AchatDevisesService`
- **Documentation :** [AchatDevisesService.md](./AchatDevisesService.md)
