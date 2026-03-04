# IAchatEscompteService — Interface Achat avec escompte

**Fichier :** `modules/comptabilite/src/App/Interfaces/Achat/IAchatEscompteService.php`

---

## 1. Importance en comptabilité

L’interface **IAchatEscompteService** couvre le cas comptable de l’**achat avec escompte** : réduction obtenue du fournisseur pour **règlement anticipé**. L’escompte obtenu est un produit financier (compte **608 – Escomptes obtenus**).

En pratique : facture fournisseur avec ligne escompte obtenu (crédit 608 ou équivalent), ou écriture séparée. **État actuel** : non implémenté (RuntimeException).

---

## 2. Moment d’intervention

| Événement | Méthode |
|-----------|--------|
| **Facture fournisseur avec escompte** | `genererEcritureFacture(Facture $facture)` → non implémenté. |

---

## 3. Logique de programmation et écritures

Prévue : vérifications type facture, tiers FOURNISSEUR, date, numéro, prestations. Compte fournisseur (401), comptes d’achat (606), TVA déductible, compte escompte obtenu (608). Journal AC. Construction avec ligne 608 en crédit. **Implémentation** : lève RuntimeException « Flux Achat Escompte : à implémenter. »

---

## 4. Tables impliquées

factures, facture_prestations, prestations, categorie_prestation, taxes, tiers, entreprises, journaux_comptables, plan_comptable (401, 606, 44566, 608), ecritures_comptables, lignes_ecritures_comptables.

---

## 5. Exemple concret (comportement actuel)

```php
$service->genererEcritureFacture(Facture::find(220));
// RuntimeException: Flux Achat Escompte : à implémenter.
```

---

## 6. Implémentation de référence

- **Classe :** `Asnec\Comptabilite\App\Services\Achat\AchatEscompteService`
- **Documentation détaillée :** [AchatEscompteService.md](./AchatEscompteService.md)
