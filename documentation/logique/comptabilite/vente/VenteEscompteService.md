# VenteEscompteService — Service Vente avec escompte

**Fichier :** `modules/comptabilite/src/App/Services/Vente/VenteEscompteService.php`  
**Interface :** [IVenteEscompteService](./IVenteEscompteService.md)

---

## 1. Importance en comptabilité

Le **VenteEscompteService** est prévu pour implémenter le flux de la **vente avec escompte** : facture client avec une **réduction pour règlement anticipé** (escompte accordé), enregistrée au compte **708 – Escomptes accordés**. À ce jour, le service **ne contient aucune logique métier** : la méthode unique `genererEcritureFactureAvecEscompte` lève une **RuntimeException** et invite à utiliser le flux standard (vente à crédit ou au comptant) en attendant l’implémentation.

---

## 2. Moment d’intervention

| Moment | Appelant | Méthode |
|--------|----------|--------|
| **Émission d’une facture avec escompte** | API ou workflow | `genererEcritureFactureAvecEscompte($facture, $montantEscompte)` → **non implémenté** (exception). |

---

## 3. Logique de programmation et écritures

### 3.1 Comportement actuel

- **genererEcritureFactureAvecEscompte(Facture $facture, float $montantEscompte)** : aucune vérification sur la facture ni sur le montant. Une **RuntimeException** est levée immédiatement avec le message : *« Flux 6 (Vente avec escompte) non implémenté. Utiliser le flux standard pour l'instant. »* Aucune écriture n’est créée.

### 3.2 Logique attendue (à implémenter)

- **Vérifications** : Si le type de la facture est `facture`, alors on poursuit ; sinon exception. Si un tiers est lié et de type CLIENT, alors on poursuit ; sinon exception. Si date et numéro de facture sont renseignés et qu’il existe au moins une prestation, alors on poursuit ; sinon exception. Si le montant de l’escompte est ≥ 0 et ≤ montant TTC (ou HT selon règle métier), alors on poursuit ; sinon exception.
- **Compte client (411)** : Résolution comme pour la vente à crédit (tiers.compte_client_id → tiers.compte_defaut_client_id → entreprise.compte_client_par_defaut_id). Ligne **débit** (TTC moins escompte ou TTC selon schéma).
- **Comptes de vente (707, etc.)** : Résolution par prestation → catégorie → compte_plan_comptable_vente_id ou défauts. Lignes **crédit** (HT groupé par compte).
- **Comptes de taxes (44571, etc.)** : Résolution par taxe (compte_collecte_id, parent, entreprise). Lignes **crédit**.
- **Compte escompte accordé (708)** : Résolution d’un compte 708 (ou configurable) dans le plan comptable. Ligne **crédit** = montantEscompte.
- **Construction** : Journal VE. En-tête. Ligne débit client. Lignes crédit ventes. Lignes crédit taxes. Ligne crédit 708 (escompte). Vérification équilibre. Sauvegarde.

---

## 4. Tables impliquées (attendues)

| Table | Lecture / Écriture | Rôle |
|-------|--------------------|------|
| **factures** | Lecture | Données facture (tiers_id, date, montants, type, facture_prestations). |
| **facture_prestations**, **prestations**, **categorie_prestation** | Lecture | Comptes de vente. |
| **facture_prestation_taxes**, **taxes** | Lecture | Comptes TVA. |
| **tiers**, **entreprises** | Lecture | Comptes client et défauts. |
| **journaux_comptables** | Lecture | Journal VE. |
| **plan_comptable** (instances) | Lecture | 411, 707, 44571, 708. |
| **ecritures_comptables**, **lignes_ecritures_comptables** | Écriture | En-tête et lignes (à créer lors de l’implémentation). |

---

## 5. Exemple concret (comportement actuel)

```php
$facture = Facture::find(140);
$service = app(IVenteEscompteService::class);
$ecriture = $service->genererEcritureFactureAvecEscompte($facture, 120.0);
// RuntimeException: Flux 6 (Vente avec escompte) non implémenté. Utiliser le flux standard pour l'instant.
```

Aucune écriture n’est générée. Pour comptabiliser une facture en attendant l’implémentation, utiliser **VenteCreditService::genererEcritureFacture** ou **VenteComptantService::genererEcrituresFactureEtEncaissement** selon le cas.

---

## 6. Voir aussi

- [IVenteEscompteService](./IVenteEscompteService.md)
- [VenteCreditService](./VenteCreditService.md) (flux facture standard)
- **FactureEcritureComptableService** (base pour une future implémentation avec ligne 708)
