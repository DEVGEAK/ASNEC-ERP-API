# IVenteEscompteService — Interface Vente avec escompte

**Fichier :** `modules/comptabilite/src/App/Interfaces/Vente/IVenteEscompteService.php`

---

## 1. Importance en comptabilité

L’interface **IVenteEscompteService** couvre le cas comptable de la **vente avec escompte** : réduction accordée au client pour **règlement anticipé** (paiement avant l’échéance). L’escompte accordé est une charge financière ou un produit négatif pour l’entreprise ; il est enregistré au compte **708 – Escomptes accordés** (en crédit, en contrepartie d’une réduction de la créance ou du produit).

En pratique :

- **À l’émission de la facture avec escompte** : on enregistre la facture classique (Client D, Ventes C, TVA C) et une **ligne supplémentaire** pour l’escompte accordé : **crédit 708** (escompte accordé), ce qui réduit le débit client ou augmente les crédits (selon le schéma retenu : soit réduction du débit client, soit ligne débit client TTC et crédit 708 pour le montant de l’escompte). L’écriture reste équilibrée.

Ce flux se distingue de la vente au comptant sans escompte et de la vente à crédit sans réduction pour anticipation.

---

## 2. Moment d’intervention

| Événement | Méthode | Rôle comptable |
|-----------|--------|-----------------|
| **Émission d’une facture client avec escompte accordé** | `genererEcritureFactureAvecEscompte(Facture $facture, float $montantEscompte)` | Constater la facture + ligne escompte accordé (708 C). |

---

## 3. Logique de programmation et écritures

### 3.1 Écriture de facture avec escompte (prévue par l’interface)

- **Vérifications** : Si le type de la facture est `facture`, alors on poursuit ; sinon exception. Si un tiers est lié et de type CLIENT, alors on poursuit ; sinon exception. Si date et numéro de facture sont renseignés et qu’il existe au moins une prestation, alors on poursuit ; sinon exception. Si le montant de l’escompte est ≥ 0 et cohérent avec le montant de la facture, alors on poursuit ; sinon exception.
- **Compte client (411)** : Si `tiers.compte_client_id` est renseigné → on l’utilise. Sinon si `tiers.compte_defaut_client_id` est renseigné → on l’utilise. Sinon si `entreprise.compte_client_par_defaut_id` est renseigné → on l’utilise. Sinon → exception (compte client obligatoire).
- **Comptes de vente (707, etc.)** : Pour chaque ligne, prestation → catégorie. Si `categorie_prestation.compte_plan_comptable_vente_id` est renseigné → on l’utilise. Sinon si `compte_defaut_vente_id` est renseigné → on l’utilise. Sinon si `entreprise.compte_vente_par_defaut_id` est renseigné → on l’utilise. Sinon → exception. Les montants HT sont groupés par compte.
- **Comptes de taxes (44571, etc.)** : Pour chaque taxe des lignes, si `est_comptabilisable = false` → on ignore. Si `taxe.compte_collecte_id` est renseigné → on l’utilise. Sinon si taxe enfant et parent a un `compte_collecte_id` → on utilise celui du parent. Sinon si TVA et `entreprise.compte_tva_collectee_par_defaut_id` est renseigné → on l’utilise. Sinon → exception ou taxe ignorée. Lignes en **crédit**.
- **Compte escompte accordé (708)** : Résolu par configuration (compte 708 ou équivalent dans le plan comptable). Ligne en **crédit** pour le montant de l’escompte.
- **Construction** : Journal VE. Une ligne **débit** client (TTC, éventuellement TTC moins escompte selon le schéma). Des lignes **crédit** ventes (HT par compte). Des lignes **crédit** taxes. Une ligne **crédit** 708 (escompte accordé). Si total débit = total crédit alors écriture équilibrée et enregistrée ; sinon → exception.

**État actuel** : La méthode est **non implémentée** dans VenteEscompteService ; une `RuntimeException` est levée avec le message « Flux 6 (Vente avec escompte) non implémenté. Utiliser le flux standard pour l'instant. »

---

## 4. Tables impliquées

| Table | Rôle |
|-------|------|
| **factures** | Lecture : facture client (montants, date, tiers_id, type). |
| **facture_prestations** | Lecture : lignes (prestation_id, quantité, montant unitaire). |
| **prestations** | Lecture : lien vers catégorie. |
| **categorie_prestation** | Lecture : comptes de vente. |
| **facture_prestation_taxes** | Lecture : taxes par ligne. |
| **taxes** | Lecture : compte_collecte_id, est_comptabilisable. |
| **tiers** | Lecture : type CLIENT, comptes client. |
| **entreprises** | Lecture : comptes par défaut (client, vente, TVA) ; éventuel compte escompte. |
| **journaux_comptables** | Lecture : journal VE. |
| **plan_comptable** (instances) | Lecture : comptes 411, 707, 44571, 708. |
| **ecritures_comptables** | Écriture : en-tête. |
| **lignes_ecritures_comptables** | Écriture : lignes débit/crédit. |

---

## 5. Exemple concret (schéma attendu une fois implémenté)

### Contexte

- **Client** : SARL Durand (tiers_id = 25, type = CLIENT, compte_client_id = 411003).
- **Facture** : 5 000 € HT, TVA 20 % → 1 000 €, TTC 6 000 €. Escompte accordé 2 % pour paiement à 10 j → 120 €.
- **Écriture attendue** : Journal VE. D 411003 (Clients) 5 880 € (ou 6 000 € avec C 708 120 € selon le schéma). C 707xxx (Ventes) 5 000 €. C 44571x (TVA) 1 000 €. C 708 (Escompte accordé) 120 €. Total débit = total crédit.

### Appel actuel (exception)

```php
$facture = Facture::find(140);
$service = app(IVenteEscompteService::class);
$ecriture = $service->genererEcritureFactureAvecEscompte($facture, 120.0);
// → RuntimeException : "Flux 6 (Vente avec escompte) non implémenté. Utiliser le flux standard pour l'instant."
```

---

## 6. Implémentation de référence

- **Classe :** `Asnec\Comptabilite\App\Services\Vente\VenteEscompteService`
- **Documentation détaillée :** [VenteEscompteService.md](./VenteEscompteService.md)
