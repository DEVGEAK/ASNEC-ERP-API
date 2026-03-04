# IVenteCreditService — Interface Vente à crédit

**Fichier :** `modules/comptabilite/src/App/Interfaces/Vente/IVenteCreditService.php`

---

## 1. Importance de la classe

L’interface **IVenteCreditService** définit le contrat du flux comptable **« Vente à crédit »** (flux 1). Elle garantit que toute implémentation :

- produit les écritures comptables liées à la **facture client** (créance) ;
- produit les écritures comptables liées à l’**encaissement** du client (règlement de la créance).

En centralisant ce contrat, on assure une séparation claire entre la logique métier (vente à crédit) et les détails d’implémentation, et on permet des tests et des remplacements d’implémentation sans casser le reste du module.

---

## 2. Moment d’intervention

L’interface (et le service qui l’implémente) intervient :

| Événement | Méthode concernée | Rôle |
|-----------|-------------------|------|
| **Émission / validation d’une facture client** à régler plus tard (30j, 45j, etc.) | `genererEcritureFacture(Facture $facture)` | Générer l’écriture de facture : Client (D), Ventes (C), TVA collectée (C). |
| **Encaissement d’un paiement client** (règlement d’une facture à crédit) | `genererEcritureEncaissement(Paiement $paiement)` | Générer l’écriture d’encaissement : Banque/Caisse (D), Client (C). |

Elle ne s’applique **pas** aux ventes au comptant (facture + encaissement simultanés), ni aux acomptes, avoirs, ventes intracommunautaires, etc.

---

## 3. Logique de programmation (contrat)

L’interface impose deux méthodes publiques, sans préciser l’implémentation :

```php
interface IVenteCreditService
{
    /**
     * Génère l'écriture comptable de la facture (Client D, Ventes C, TVA C).
     * @param Facture $facture Facture client à comptabiliser
     * @return EcritureComptable
     */
    public function genererEcritureFacture(Facture $facture): EcritureComptable;

    /**
     * Génère l'écriture comptable de l'encaissement (Client C, Banque D).
     * @param Paiement $paiement Paiement client à comptabiliser
     * @return EcritureComptable
     */
    public function genererEcritureEncaissement(Paiement $paiement): EcritureComptable;
}
```

- **Entrées :** une `Facture` ou un `Paiement` déjà persistés.
- **Sorties :** une `EcritureComptable` créée (ou existante) et renvoyée.
- L’implémentation actuelle (`VenteCreditService`) vérifie que le tiers est un **CLIENT** puis délègue à `FactureEcritureComptableService` et `PaiementEcritureComptableService`.

---

## 4. Tables impliquées

L’interface ne touche pas directement aux tables ; elle définit uniquement le contrat. Les tables impactées par une **implémentation typique** (ex. `VenteCreditService` + services facture/paiement) sont :

| Table | Rôle |
|-------|------|
| **factures** | Lecture : facture client à l’origine de l’écriture. |
| **paiements** | Lecture : paiement client à l’origine de l’écriture d’encaissement. |
| **ecritures_comptables** | Écriture : en-têtes des écritures (facture et encaissement). |
| **lignes_ecritures_comptables** | Écriture : lignes de chaque écriture (comptes, débit, crédit). |
| **tiers** (via relation) | Lecture : vérification du type CLIENT et résolution du compte 411. |
| **plan_comptable** / **journaux_comptables** | Lecture : comptes et journal (ex. VE) utilisés pour les écritures. |

---

## 5. Exemple concret

### Contexte

- Client « SARL Dupont », facture **FAC-2026-001** : 2 000 € HT, TVA 20 % → 2 400 € TTC, règlement à 30 jours.
- Le 31/03, le client règle 2 400 € par virement (paiement enregistré).

### Appel 1 — Écriture de facture (à l’émission de la facture)

```php
$facture = Facture::with('tiers')->find(123); // FAC-2026-001, tiers_id = client Dupont
$service = app(IVenteCreditService::class);
$ecritureFacture = $service->genererEcritureFacture($facture);
// → Une écriture dans le journal VE :
//   D 411000 (Client Dupont) 2 400,00
//   C 707xxx (Ventes)        2 000,00
//   C 44571  (TVA collectée)   400,00
```

### Appel 2 — Écriture d’encaissement (lors du paiement)

```php
$paiement = Paiement::with('tiers')->find(456); // Paiement 2 400 €, client Dupont
$ecritureEncaissement = $service->genererEcritureEncaissement($paiement);
// → Une écriture (ex. journal banque) :
//   D 512000 (Banque)    2 400,00
//   C 411000 (Client)    2 400,00
```

### Résultat

- Créance née à la facture, soldée à l’encaissement.
- Les écritures sont enregistrées dans `ecritures_comptables` et `lignes_ecritures_comptables`, avec lien vers `factures` et `paiements`.

---

## 6. Implémentation de référence

- **Classe :** `Asnec\Comptabilite\App\Services\Vente\VenteCreditService`
- **Documentation détaillée :** [VenteCreditService.md](./VenteCreditService.md)
