# IVenteAcompteClientService — Interface Vente avec acompte client

**Fichier :** `modules/comptabilite/src/App/Interfaces/Vente/IVenteAcompteClientService.php`

---

## 1. Importance en comptabilité

L’interface **IVenteAcompteClientService** couvre le cas comptable de la **vente avec acompte client** : le client verse un acompte avant livraison ou avant émission de la facture finale ; cet acompte est enregistré en **compte 419 – Clients, avances et acomptes reçus sur commandes**, puis **imputé** sur la facture lors de la livraison, le solde éventuel étant encaissé à ce moment-là.

En pratique :

- **À la réception de l’acompte** : on enregistre l’entrée de trésorerie (débit **Banque/Caisse**) et la dette envers le client au titre de l’acompte (crédit **419**).
- **À l’émission de la facture d’acompte (TVA)** : on peut constater la TVA sur acompte (débit **419**, crédit **44571**). *(Méthode prévue par l’interface ; implémentation à compléter.)*
- **À la facture finale** : on enregistre la créance client (débit **Clients**), les ventes (crédit **707**) et la TVA (crédit **44571**).
- **À l’imputation de l’acompte et encaissement du solde** : on débite **419** (diminution de la dette acompte), on débite **Banque** (solde reçu) et on crédite **Clients** (solde de créance). *(Méthode prévue par l’interface ; implémentation à compléter.)*

Ce flux se distingue de la vente au comptant (un seul règlement) et de la vente à crédit (créance puis encaissement unique).

---

## 2. Moment d’intervention

| Événement | Méthode | Rôle comptable |
|-----------|--------|-----------------|
| **Réception d’un acompte client** (avant facture) | `genererEcritureEncaissementAcompte(Paiement $acompte, array $data)` | Constater l’entrée de trésorerie et la dette acompte : Banque/Caisse (D), 419 (C). |
| **Facture d’acompte (TVA)** | `genererEcritureFactureAcompteTva(Paiement $acompte, float $montantTva)` | Constater la TVA sur acompte : 419 (D), 44571 (C). *(À implémenter.)* |
| **Émission de la facture finale** | `genererEcritureFactureFinale(Facture $facture)` | Constater la créance et le produit : Client (D), Ventes (C), TVA (C). |
| **Imputation de l’acompte et encaissement du solde** | `genererEcritureImputationAcompteEtSolde(...)` | 419 (D), Banque (D), Client (C). *(À implémenter.)* |

---

## 3. Logique de programmation et écritures

### 3.1 Écriture d’encaissement d’acompte

- **Vérifications** : Si le paiement (acompte) a un tiers de type CLIENT, alors on poursuit ; sinon exception. Si un journal est disponible (acompte.journal_id ou data['journal_id']), alors on poursuit ; sinon exception. Si le montant (data['montant'] ou acompte.montant) est strictement supérieur à 0, alors on poursuit ; sinon incohérent.
- **Journal** : Le journal est fourni par `$acompte->journal_id` ou `$data['journal_id']`. Si le journal existe et est actif, on l’utilise pour l’écriture ; sinon exception.
- **Compte de trésorerie (512, 530, etc.)** : Résolu **à partir du journal** via CompteJournalService.resoudreCompteTresorerie(journal). Si `journal.compte_tresorerie_id` renseigné → on l’utilise. Sinon `journal.compte_defaut_tresorerie_id`. Sinon selon `journal.type_journal` (caisse → 571, banque → 521). Sinon → exception.
- **Compte 419 (Clients – avances et acomptes reçus)** : Résolu par recherche dans le plan comptable : compte dont le code est `419` ou commence par `419` ; si trouvé → on l’utilise ; sinon → exception.
- **Construction** : En-tête dans `ecritures_comptables` (type_ecriture = 'paiement', libellé « Acompte reçu - Client … »). Ligne 1 : compte **trésorerie**, **débit** = montant, crédit = 0. Ligne 2 : compte **419**, **crédit** = montant, débit = 0. Total débit = total crédit → écriture équilibrée et enregistrée ; sinon → exception.

### 3.2 Écriture de facture d’acompte (TVA)

Prévue par l’interface : 419 (D) + 44571 (C). Non implémentée actuellement (levée d’exception).

### 3.3 Écriture de facture finale (déléguée à FactureEcritureComptableService)

- **Vérifications** : Si le type de la facture est `facture`, alors on poursuit ; sinon exception. Si un tiers est lié et de type CLIENT, alors on poursuit ; sinon exception. Si date et numéro de facture sont renseignés et qu’il existe au moins une prestation, alors on poursuit ; sinon exception.
- **Compte client (411)** : Si `tiers.compte_client_id` est renseigné → on l’utilise. Sinon si `tiers.compte_defaut_client_id` est renseigné → on l’utilise. Sinon si `entreprise.compte_client_par_defaut_id` est renseigné → on l’utilise. Sinon → exception (compte client obligatoire).
- **Comptes de vente (707, etc.)** : Pour chaque ligne, prestation → catégorie. Si `categorie_prestation.compte_plan_comptable_vente_id` est renseigné → on l’utilise. Sinon si `compte_defaut_vente_id` est renseigné → on l’utilise. Sinon si `entreprise.compte_vente_par_defaut_id` est renseigné → on l’utilise. Sinon → exception. Les montants HT sont groupés par compte.
- **Comptes de taxes (44571, etc.)** : Pour chaque taxe des lignes, si `est_comptabilisable = false` → on ignore. Si `taxe.compte_collecte_id` est renseigné → on l’utilise. Sinon si taxe enfant et parent a un `compte_collecte_id` → on utilise celui du parent. Sinon si TVA et `entreprise.compte_tva_collectee_par_defaut_id` est renseigné → on l’utilise. Sinon → exception ou taxe ignorée. Lignes en **crédit**.
- **Construction** : Journal VE. Une ligne **débit** client (TTC), des lignes **crédit** ventes (HT par compte), des lignes **crédit** taxes. Si total débit = total crédit alors écriture équilibrée et enregistrée ; sinon → exception.

### 3.4 Écriture d’imputation acompte et solde

Prévue par l’interface : 419 (D), Banque (D), Client (C). Non implémentée actuellement (délégation à AcompteService::imputerAcompte recommandée).

---

## 4. Tables impliquées

| Table | Rôle |
|-------|------|
| **paiements** | Lecture : acompte (montant, date, tiers_id, journal_id, ref). |
| **tiers** | Lecture : type CLIENT, raison_sociale. |
| **journaux_comptables** | Lecture : journal de l’acompte (compte_tresorerie_id, compte_defaut_tresorerie_id, type_journal). |
| **plan_comptable** (instances) | Lecture : comptes 419, 512, 530, etc. |
| **factures** | Lecture : facture finale (tiers_id, date, montants, type, facture_prestations). |
| **facture_prestations**, **prestations**, **categorie_prestation** | Lecture : comptes de vente. |
| **facture_prestation_taxes**, **taxes** | Lecture : comptes de collecte TVA. |
| **entreprises** | Lecture : comptes par défaut (client, vente, TVA). |
| **ecritures_comptables** | Écriture : en-têtes (acompte, facture finale). |
| **lignes_ecritures_comptables** | Écriture : lignes débit/crédit. |

---

## 5. Exemple concret reflétant l’implémentation

### Contexte

- **Client** : SARL Bernard (tiers_id = 20, type = CLIENT).
- **Acompte** : 3 000 € reçu le 01/03, journal BQ (journal_id = 2), compte trésorerie 512000. Compte 419 = 419100.
- **Facture finale** FAC-2026-010 : 10 000 € HT, TVA 20 % → 2 000 €, TTC 12 000 €. Solde à recevoir : 9 000 € après imputation de l’acompte.

### Appel 1 — Écriture encaissement acompte

```php
$acompte = Paiement::find(70); // 3 000 €, client Bernard
$data = [
    'journal_id' => 2,
    'entreprise_id' => 1,
    'date_paiement' => '2026-03-01',
    'montant' => 3000,
];
$service = app(IVenteAcompteClientService::class);
$ecritureAcompte = $service->genererEcritureEncaissementAcompte($acompte, $data);
```

**Résultat en base** : Journal BQ, 2 lignes — D 512000 (Banque) 3 000,00 ; C 419100 (Acomptes reçus) 3 000,00.

### Appel 2 — Écriture facture finale

```php
$facture = Facture::with(['tiers.entreprise', 'facture_prestations.prestation.categoriePrestation', 'facture_prestations.taxes.taxe'])->find(130);
$ecritureFacture = $service->genererEcritureFactureFinale($facture);
```

**Résultat en base** : Journal VE, 3 lignes — D 411002 (Clients) 12 000,00 ; C 707200 (Ventes) 10 000,00 ; C 445710 (TVA) 2 000,00.

---

## 6. Implémentation de référence

- **Classe :** `Asnec\Comptabilite\App\Services\Vente\VenteAcompteClientService`
- **Documentation détaillée :** [VenteAcompteClientService.md](./VenteAcompteClientService.md)
