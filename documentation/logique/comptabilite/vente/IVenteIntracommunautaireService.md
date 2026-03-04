# IVenteIntracommunautaireService — Interface Vente intracommunautaire

**Fichier :** `modules/comptabilite/src/App/Interfaces/Vente/IVenteIntracommunautaireService.php`

---

## 1. Importance en comptabilité

L’interface **IVenteIntracommunautaireService** couvre le cas comptable des **livraisons intracommunautaires** : vente à un client **assujetti à la TVA** dans un autre État membre de l’Union européenne (numéro TVA intracommunautaire valide). Dans ce cas, la **TVA n’est pas collectée** par le vendeur (autoliquidation par le client dans son pays) ; l’écriture ne comporte que **Clients (débit)** et **Ventes (crédit)** sur la base du **montant HT**, sans ligne TVA collectée (ou éventuellement une ligne de traçabilité en 4458 selon les pays).

En pratique :

- **À l’émission de la facture intracommunautaire** : on enregistre la créance client et le produit au **HT** : **débit Clients (411)**, **crédit Ventes (707)**. Aucune TVA collectée (44571) n’est enregistrée.

Ce flux se distingue des ventes domestiques (TVA collectée) et des ventes en devises ou avec escompte.

---

## 2. Moment d’intervention

| Événement | Méthode | Rôle comptable |
|-----------|--------|-----------------|
| **Émission d’une facture client intracommunautaire** (livraison B2B UE) | `genererEcritureFacture(Facture $facture)` | Constater la créance et le produit au HT : Client (D), Ventes (C). Pas de TVA. |

---

## 3. Logique de programmation et écritures

### 3.1 Écriture de facture intracommunautaire

- **Vérifications** : Si la facture a un tiers lié et que le tiers est de type CLIENT, alors on poursuit ; sinon exception (« La facture doit être associée à un client »). Si le montant HT de la facture est strictement supérieur à 0, alors on poursuit ; sinon exception (« Montant HT requis pour une vente intracommunautaire »). Chaque ligne de facture doit avoir une prestation avec une catégorie ; sinon exception (« Prestation sans catégorie »).
- **Entreprise** : Si tiers.entreprise existe, on l’utilise. Sinon Entreprise actif, sinon première entreprise. Sinon exception.
- **Journal** : Journal **VE (Ventes)** pour l’entreprise (code = 'VE', actif = true). Sinon exception.
- **Exercice** : Exercice comptable ouvert dont la plage (date_debut, date_fin) contient la date de la facture. Optionnel (exercice_id peut rester null).
- **Compte client (411)** : Résolu via CompteTiersService.resoudreCompteClient(tiers, entreprise). Si `tiers.compte_client_id` renseigné → on l’utilise. Sinon `tiers.compte_defaut_client_id`. Sinon `entreprise.compte_client_par_defaut_id`. Sinon → exception. Ligne **débit** (montant HT = créance TTC car pas de TVA).
- **Comptes de vente (707, etc.)** : Pour chaque ligne facture_prestations, prestation → catégorie. Compte vente résolu via CompteCategoriePrestationService.resoudreCompteVente(categorie, entreprise). Si `categorie_prestation.compte_plan_comptable_vente_id` renseigné → on l’utilise. Sinon `compte_defaut_vente_id`. Sinon `entreprise.compte_vente_par_defaut_id`. Sinon → exception. Les montants HT sont **groupés par compte_id**. Si aucune ligne (facture sans prestations détaillées), on utilise entreprise.compte_vente_par_defaut_id ou un compte 707 du plan ; sinon exception. Lignes en **crédit**.
- **Construction** : En-tête dans `ecritures_comptables` (identifiant EC-VE-INTRA-…, type_ecriture = 'facture', type_piece = 'facture_client_intracommunautaire', journal VE). Ligne 1 : compte **client (411)**, **débit** = montant HT (créance). Lignes suivantes : chaque compte **vente** résolu, **crédit** = montant HT groupé. Pas de ligne TVA. Vérification équilibre (verifierEquilibre). montant_non_lettre = total_debit. Sauvegarde.

---

## 4. Tables impliquées

| Table | Rôle |
|-------|------|
| **factures** | Lecture : facture (tiers_id, date_facture, numero_facture, montant_ht, facture_prestations). |
| **facture_prestations** | Lecture : prestation_id, quantity, montant_prestation (calcul HT par ligne). |
| **prestations** | Lecture : lien vers categoriePrestation. |
| **categorie_prestation** | Lecture : comptes de vente (compte_plan_comptable_vente_id, compte_defaut_vente_id). |
| **tiers** | Lecture : type CLIENT, comptes client (compte_client_id, compte_defaut_client_id), raison_sociale. |
| **entreprises** | Lecture : comptes par défaut (compte_client_par_defaut_id, compte_vente_par_defaut_id) ; contexte. |
| **journaux_comptables** | Lecture : journal VE (code = 'VE', actif). |
| **exercices_comptables** | Lecture : exercice ouvert contenant date_facture. |
| **plan_comptable** (instances) | Lecture : comptes 411, 707. |
| **ecritures_comptables** | Écriture : en-tête. |
| **lignes_ecritures_comptables** | Écriture : lignes débit/crédit. |

---

## 5. Exemple concret reflétant l’implémentation

### Contexte

- **Client** : GmbH Müller (tiers_id = 30, type = CLIENT, compte_client_id = 411004), assujetti TVA DE.
- **Facture** FAC-INTRA-2026-001 : livraison intracommunautaire, 10 000 € HT (pas de TVA). 1 ligne prestation « Prestations de services » (catégorie compte vente 707200).

### Résolution des comptes

- **Client** : tiers 30 → compte_client_id = 411004 → **411004**.
- **Vente** : prestation → catégorie → compte_plan_comptable_vente_id = 707200 → **707200**.

### Appel

```php
$facture = Facture::with(['tiers.entreprise', 'facture_prestations.prestation.categoriePrestation'])->find(160);
$service = app(IVenteIntracommunautaireService::class);
$ecriture = $service->genererEcritureFacture($facture);
```

**Résultat en base** : Journal VE, 2 lignes — D 411004 (Clients) 10 000,00 ; C 707200 (Ventes) 10 000,00. Aucune ligne TVA.

---

## 6. Implémentation de référence

- **Classe :** `Asnec\Comptabilite\App\Services\Vente\VenteIntracommunautaireService`
- **Documentation détaillée :** [VenteIntracommunautaireService.md](./VenteIntracommunautaireService.md)
