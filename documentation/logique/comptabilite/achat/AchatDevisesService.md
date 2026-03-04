# AchatDevisesService — Service Achat en devises

**Fichier :** `modules/comptabilite/src/App/Services/Achat/AchatDevisesService.php`  
**Interface :** [IAchatDevisesService](./IAchatDevisesService.md)

---

## 1. Importance en comptabilité

Le **AchatDevisesService** est prévu pour les **achats en devises** et le **décaissement en devises**. À ce jour **non implémenté** : `genererEcritureFacture` et `genererEcritureDecaissement` lèvent une RuntimeException.

---

## 2. Moment d’intervention

| Moment | Méthode |
|--------|--------|
| **Facture devises** | `genererEcritureFacture($facture)` → exception. |
| **Décaissement devises** | `genererEcritureDecaissement($paiement)` → exception. |

---

## 3. Logique de programmation et écritures

### 3.1 Comportement actuel

genererEcritureFacture : RuntimeException « Flux Achat Devises : à implémenter. »  
genererEcritureDecaissement : RuntimeException « Flux Achat Devises : à implémenter. »

### 3.2 Logique attendue (à implémenter)

Facture : conversion en unité comptable ; comptes 401, 606, 44566 ; journal AC. Décaissement : 401 D, trésorerie C ; journal du moyen de paiement. Différences de change : 668/768.

---

## 4. Tables impliquées

factures, facture_prestations, prestations, categorie_prestation, taxes, tiers, entreprises, paiements, moyen_paiement, journaux_comptables, plan_comptable, ecritures_comptables, lignes_ecritures_comptables.

---

## 5. Exemple concret

```php
app(IAchatDevisesService::class)->genererEcritureFacture($facture);      // RuntimeException
app(IAchatDevisesService::class)->genererEcritureDecaissement($paiement); // RuntimeException
```

---

## 6. Voir aussi

- [IAchatDevisesService](./IAchatDevisesService.md)
- [AchatCreditService](./AchatCreditService.md)
