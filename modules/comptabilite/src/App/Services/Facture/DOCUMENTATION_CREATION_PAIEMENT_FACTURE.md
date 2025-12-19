# Documentation : Création et Paiement Immédiat de Facture

## 📋 Vue d'ensemble

Cette fonctionnalité permet de **créer une facture et d'enregistrer son paiement en une seule opération atomique**. Elle génère automatiquement toutes les écritures comptables nécessaires selon le type de tiers (CLIENT ou FOURNISSEUR).

## 🎯 Fonctionnalités

### Ce qui est fait automatiquement :

1. ✅ **Création de la facture** avec ses prestations et taxes
2. ✅ **Validation automatique** de la facture
3. ✅ **Génération des écritures comptables de la facture** :
   - Si **CLIENT** : Journal VE (Ventes) → Client en débit, Produits en crédit, TVA collectée en crédit
   - Si **FOURNISSEUR** : Journal AC (Achats) → Fournisseur en crédit, Charges en débit, TVA déductible en débit
4. ✅ **Création du paiement** (montant = montant TTC de la facture)
5. ✅ **Génération des écritures comptables du paiement** :
   - Si **CLIENT** (paiement entrant) : Trésorerie en débit, Client en crédit
   - Si **FOURNISSEUR** (paiement sortant) : Fournisseur en débit, Trésorerie en crédit
6. ✅ **Mise à jour des statuts** : Facture marquée comme payée intégralement
7. ✅ **Vérification de cohérence** entre les deux écritures
8. ✅ **Transaction atomique** : Tout est annulé si une étape échoue

---

## 🔌 Endpoint API

```
POST /api/v1/comptabilite/factures/creer-et-payer
```

**Authentification requise** : Oui (Bearer Token)

---

## 📦 Payload

### Structure complète

```json
{
  "type_tiers": "CLIENT",
  "tiers_id": 50,
  "entreprise_id": 1,
  "date_facture": "2025-01-15",
  "date_echeance": "2025-02-15",
  "numero_facture": "FAC-2025-001",
  "code": "FAC-2025-000001",
  "titre": "Facture de vente",
  "note_public": "Merci pour votre achat",
  "note_privee": "Client prioritaire",

  "prestations": [
    {
      "prestation_id": 10,
      "categorie_prestation_id": 5,
      "quantite": 2,
      "prix_unitaire": 500.00,
      "designation": "Service de conseil",
      "taxes": [
        {
          "taxe_id": 1,
          "taux": 18,
          "montant": 180.00
        }
      ]
    },
    {
      "prestation_id": 12,
      "categorie_prestation_id": 6,
      "quantite": 1,
      "prix_unitaire": 200.00,
      "designation": "Frais de déplacement",
      "taxes": [
        {
          "taxe_id": 1,
          "taux": 18,
          "montant": 36.00
        }
      ]
    }
  ],

  "paiement": {
    "moyen_paiement_id": 3,
    "date_paiement": "2025-01-15",
    "reference": "VIREMENT-001",
    "notes": "Paiement immédiat par virement"
  }
}
```

### Champs obligatoires

| Champ | Type | Description |
|-------|------|-------------|
| `type_tiers` | string | **OBLIGATOIRE**. `"CLIENT"` ou `"FOURNISSEUR"` |
| `tiers_id` | integer | **OBLIGATOIRE**. ID du tiers existant |
| `prestations` | array | **OBLIGATOIRE**. Minimum 1 prestation |
| `prestations[].prestation_id` | integer | **OBLIGATOIRE**. ID de la prestation |
| `prestations[].quantite` | number | **OBLIGATOIRE**. Quantité > 0 |
| `prestations[].prix_unitaire` | number | **OBLIGATOIRE**. Prix >= 0 |
| `paiement` | object | **OBLIGATOIRE**. Données du paiement |
| `paiement.moyen_paiement_id` | integer | **OBLIGATOIRE**. ID du moyen de paiement |
| `paiement.date_paiement` | date | **OBLIGATOIRE**. Date au format YYYY-MM-DD |

### Champs optionnels

| Champ | Type | Défaut | Description |
|-------|------|--------|-------------|
| `entreprise_id` | integer | Entreprise active | ID de l'entreprise |
| `date_facture` | date | Aujourd'hui | Date de la facture |
| `date_echeance` | date | null | Date d'échéance |
| `numero_facture` | string | Auto-généré | Numéro de facture |
| `code` | string | Auto-généré | Code unique |
| `titre` | string | "Facture" | Titre de la facture |
| `note_public` | string | null | Note visible par le client |
| `note_privee` | string | null | Note interne |
| `prestations[].categorie_prestation_id` | integer | null | Catégorie |
| `prestations[].designation` | string | null | Description |
| `prestations[].taxes` | array | [] | Taxes applicables |
| `paiement.reference` | string | null | Référence du paiement |
| `paiement.notes` | string | null | Notes sur le paiement |

---

## 📤 Réponse

### Succès (200 OK)

```json
{
  "success": true,
  "message": "Facture créée, validée et payée avec succès. Écritures comptables générées.",
  "data": {
    "facture": {
      "id": 123,
      "code": "FAC-2025-000123",
      "numero_facture": "FAC-2025-001",
      "type": "facture",
      "tiers_id": 50,
      "montant_ht": 1200.00,
      "montant_tva": 216.00,
      "montant_ttc": 1416.00,
      "montant_paye": 1416.00,
      "montant_restant": 0.00,
      "etat_validation_interne": "valide_par_hierarchie",
      "etat_paiement": "paye",
      "date_facture": "2025-01-15",
      "date_validation_interne": "2025-01-15T10:30:00.000000Z",
      "date_premier_paiement": "2025-01-15",
      "date_paiement_complet": "2025-01-15",
      "created_at": "2025-01-15T10:30:00.000000Z"
    },
    "paiement": {
      "id": 456,
      "ref": "VIREMENT-001",
      "facture_id": 123,
      "tiers_id": 50,
      "type": "entrant",
      "montant": 1416.00,
      "moyen_paiement_id": 3,
      "date_paiement": "2025-01-15",
      "etat": "valide",
      "note": "Paiement immédiat par virement",
      "created_at": "2025-01-15T10:30:00.000000Z"
    },
    "ecriture_facture": {
      "id": 789,
      "identifiant": "EC-2025-000789",
      "journal_code": "VE",
      "total_debit": 1416.00,
      "total_credit": 1416.00,
      "est_equilibree": true
    },
    "ecriture_paiement": {
      "id": 790,
      "identifiant": "EC-2025-000790",
      "journal_code": "BQ",
      "total_debit": 1416.00,
      "total_credit": 1416.00,
      "est_equilibree": true
    }
  }
}
```

### Erreur de validation (422)

```json
{
  "success": false,
  "message": "Erreur de validation",
  "errors": {
    "type_tiers": ["Le champ type_tiers est obligatoire"],
    "prestations": ["Au moins une prestation est requise"]
  }
}
```

### Erreur métier (400/500)

```json
{
  "success": false,
  "message": "Le compte client n'est pas défini. Veuillez configurer...",
  "error": "..."
}
```

---

## 🔍 Exemples d'utilisation

### Exemple 1 : Facture CLIENT (Vente)

```bash
curl -X POST http://localhost:8000/api/v1/comptabilite/factures/creer-et-payer \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -d '{
    "type_tiers": "CLIENT",
    "tiers_id": 50,
    "prestations": [
      {
        "prestation_id": 10,
        "quantite": 1,
        "prix_unitaire": 1000.00,
        "taxes": [
          {"taxe_id": 1, "taux": 18, "montant": 180.00}
        ]
      }
    ],
    "paiement": {
      "moyen_paiement_id": 3,
      "date_paiement": "2025-01-15",
      "reference": "VIR-001"
    }
  }'
```

**Résultat :**
- Facture créée : 1180.00 € TTC (1000 HT + 180 TVA)
- Écriture facture :
  - Client (411xxx) : 1180.00 € DÉBIT
  - Ventes (707xxx) : 1000.00 € CRÉDIT
  - TVA collectée (445710) : 180.00 € CRÉDIT
- Écriture paiement :
  - Banque (512xxx) : 1180.00 € DÉBIT
  - Client (411xxx) : 1180.00 € CRÉDIT

---

### Exemple 2 : Facture FOURNISSEUR (Achat)

```bash
curl -X POST http://localhost:8000/api/v1/comptabilite/factures/creer-et-payer \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -d '{
    "type_tiers": "FOURNISSEUR",
    "tiers_id": 25,
    "prestations": [
      {
        "prestation_id": 45,
        "quantite": 3,
        "prix_unitaire": 200.00,
        "taxes": [
          {"taxe_id": 1, "taux": 18, "montant": 108.00}
        ]
      }
    ],
    "paiement": {
      "moyen_paiement_id": 3,
      "date_paiement": "2025-01-15",
      "reference": "CHQ-002"
    }
  }'
```

**Résultat :**
- Facture créée : 708.00 € TTC (600 HT + 108 TVA)
- Écriture facture :
  - Fournisseur (401xxx) : 708.00 € CRÉDIT
  - Charges (607xxx) : 600.00 € DÉBIT
  - TVA récupérable (445660) : 108.00 € DÉBIT
- Écriture paiement :
  - Fournisseur (401xxx) : 708.00 € DÉBIT
  - Banque (512xxx) : 708.00 € CRÉDIT

---

## ⚙️ Configuration requise

Pour que cette fonctionnalité fonctionne correctement, assurez-vous que :

### 1. Entreprise configurée

- `compte_fournisseur_par_defaut_id` (pour achats)
- `compte_client_par_defaut_id` (pour ventes)
- `compte_achat_par_defaut_id` (pour charges)
- `compte_vente_par_defaut_id` (pour produits)

### 2. Tiers configuré

- `type` = `"CLIENT"` ou `"FOURNISSEUR"`
- `compte_fournisseur_id` (si fournisseur)
- `compte_client_id` (si client)
- `entreprise_id`

### 3. Catégorie Prestation configurée

- `compte_plan_comptable_achat_id` (pour achats)
- `compte_plan_comptable_vente_id` (pour ventes)

### 4. Moyen de Paiement configuré

- `journal_id` obligatoire
- Journal avec `compte_tresorerie_id` défini

### 5. Journaux Comptables

- Journal **"AC"** (Achats) actif
- Journal **"VE"** (Ventes) actif
- Journal de banque/caisse avec `compte_tresorerie_id`

### 6. Taxes configurées

- `compte_collecte_id` (pour TVA collectée - ventes)
- `compte_deduction_id` (pour TVA déductible - achats)
- `est_comptabilisable = true`

---

## 🔄 Flux de traitement

```
1. VALIDATION DES DONNÉES
   └─> Vérifier type_tiers, tiers, prestations, paiement

2. CRÉATION FACTURE
   └─> Facture + Prestations + Taxes
   └─> Calcul montants (HT, TVA, TTC)

3. VALIDATION FACTURE
   └─> etat_validation_interne = 'valide_par_hierarchie'

4. GÉNÉRATION ÉCRITURE FACTURE
   └─> Appel FactureEcritureComptableService
   └─> Selon type_tiers : Écritures AC ou VE

5. CRÉATION PAIEMENT
   └─> Montant = Montant TTC de la facture
   └─> Type = 'entrant' (CLIENT) ou 'sortant' (FOURNISSEUR)

6. GÉNÉRATION ÉCRITURE PAIEMENT
   └─> Appel PaiementEcritureComptableService
   └─> Journal déterminé par moyen_paiement

7. VÉRIFICATION COHÉRENCE
   └─> Écritures équilibrées
   └─> Même compte tiers dans les deux écritures

8. MISE À JOUR STATUTS
   └─> montant_paye = montant_ttc
   └─> montant_restant = 0
   └─> etat_paiement = 'paye'

9. COMMIT TRANSACTION
   └─> Tout validé ou tout annulé
```

---

## 🚨 Gestion des erreurs

### Erreurs de validation

- Type tiers invalide (doit être CLIENT ou FOURNISSEUR)
- Tiers introuvable
- Type tiers ne correspond pas au type du tiers
- Aucune prestation fournie
- Moyen de paiement introuvable
- Quantité <= 0
- Prix unitaire < 0

### Erreurs métier

- Compte client/fournisseur non défini
- Compte achat/vente non défini pour une catégorie
- Journal comptable introuvable ou inactif
- Journal sans compte de trésorerie
- Taxe sans compte comptable
- Écriture non équilibrée

### Rollback automatique

En cas d'erreur à n'importe quelle étape, **toutes les opérations sont annulées** :
- Facture supprimée
- Prestations supprimées
- Taxes supprimées
- Paiement supprimé
- Écritures comptables supprimées

Rien n'est conservé en base de données.

---

## 💡 Cas d'usage

### Cas 1 : Vente au comptant

Un client achète un service et paie immédiatement en espèces.

```json
{
  "type_tiers": "CLIENT",
  "tiers_id": 42,
  "prestations": [{...}],
  "paiement": {
    "moyen_paiement_id": 1,
    "date_paiement": "2025-01-15"
  }
}
```

### Cas 2 : Achat fournisseur payé par chèque

Achat de fournitures avec paiement immédiat par chèque.

```json
{
  "type_tiers": "FOURNISSEUR",
  "tiers_id": 15,
  "prestations": [{...}],
  "paiement": {
    "moyen_paiement_id": 2,
    "date_paiement": "2025-01-15",
    "reference": "CHQ-12345"
  }
}
```

### Cas 3 : Facture avec plusieurs prestations

Facture avec plusieurs lignes de prestations et taxes différentes.

```json
{
  "type_tiers": "CLIENT",
  "tiers_id": 50,
  "prestations": [
    {
      "prestation_id": 10,
      "quantite": 2,
      "prix_unitaire": 500.00,
      "taxes": [{"taxe_id": 1, "taux": 18, "montant": 180.00}]
    },
    {
      "prestation_id": 12,
      "quantite": 1,
      "prix_unitaire": 200.00,
      "taxes": [{"taxe_id": 1, "taux": 18, "montant": 36.00}]
    }
  ],
  "paiement": {
    "moyen_paiement_id": 3,
    "date_paiement": "2025-01-15"
  }
}
```

---

## 📊 Logs et Traçabilité

Tous les événements sont loggés pour audit :

```
[FactureCreationPaiement] Début de la création et paiement de facture
[FactureCreationPaiement] Facture créée [facture_id=123]
[FactureCreationPaiement] Prestations et taxes créées [montant_ht=1000, montant_taxes=180, montant_ttc=1180]
[FactureCreationPaiement] Facture validée [facture_id=123]
[FactureCreationPaiement] Écriture comptable facture générée [ecriture_id=789, identifiant=EC-2025-000789]
[FactureCreationPaiement] Paiement créé [paiement_id=456]
[FactureCreationPaiement] Écriture comptable paiement générée [ecriture_id=790, identifiant=EC-2025-000790]
[FactureCreationPaiement] Vérification de cohérence réussie [compte_tiers_id=50, compte_tiers_numero=411001]
[FactureCreationPaiement] Statuts facture mis à jour
[FactureCreationPaiement] Transaction terminée avec succès
```

---

## 🔐 Sécurité

- ✅ Authentification requise (Bearer Token)
- ✅ Validation stricte de toutes les données
- ✅ Vérification de l'existence des entités (tiers, prestations, moyen paiement)
- ✅ Vérification de la cohérence type tiers / type paiement
- ✅ Transaction atomique (rollback en cas d'erreur)
- ✅ Logs détaillés pour audit trail

---

## 📚 Voir aussi

- [Documentation FactureEcritureComptableService](./DOCUMENTATION_GENERATION_ECRITURE_COMPTABLE.md)
- [Documentation PaiementEcritureComptableService](./DOCUMENTATION_PAIEMENT_ECRITURE_COMPTABLE.md)

---

**Date de création** : 2025-01-15
**Auteur** : Service Comptabilité ASNEC ERP
**Version** : 1.0.0
