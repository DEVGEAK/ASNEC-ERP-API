# Module Comptabilité

Module de gestion comptable pour l'ERP ASNEC.

## 📚 Documentation

- **[Documentation complète du système Facture](./DOCUMENTATION_FACTURE.md)** : Architecture, interfaces, services et interactions
- **[Documentation complète du système de Lettrage Comptable](./DOCUMENTATION_LETTRAGE_COMPTABLE_COMPLETE.md)** : Lettrage automatique (1:1, 1:N, N:1), interface de réconciliation, API et exemples
- **[Création et paiement de facture](./src/App/Services/Facture/DOCUMENTATION_CREATION_PAIEMENT_FACTURE.md)** : Guide complet de l'API de création et paiement immédiat
- **[Exemples de payload](./src/App/Services/Facture/EXEMPLE_PAYLOAD_CREATION_PAIEMENT.json)** : Exemples JSON pour tester l'API

## 📋 Entités Principales

### Factures

Gestion des factures clients et fournisseurs avec génération automatique des écritures comptables.

**Table:** `factures`

**Flux de traitement:**
1. Création de la facture avec prestations et taxes
2. Validation automatique (statut : `valide_par_hierarchie`)
3. Génération des écritures comptables (journal VE pour CLIENT, AC pour FOURNISSEUR)
4. Enregistrement du paiement
5. Génération des écritures comptables de paiement
6. Mise à jour du statut de paiement (`paye`)

### Paiements

Gestion des paiements liés aux factures avec génération automatique des écritures comptables.

**Table:** `paiements`

**Types de paiement:**
- `entrant` : Paiement reçu d'un CLIENT
- `sortant` : Paiement effectué à un FOURNISSEUR

### Statuts Juridiques

Gestion des différents statuts juridiques des structures.

**Table:** `statuts_juridiques`

**Champs:**
- `id` - Identifiant unique
- `code` - Code court (max 10 caractères, unique)
- `libelle` - Libellé complet
- `description` - Description détaillée (optionnel)
- `actif` - Statut actif/inactif
- `timestamps` - Dates de création et modification

## 🔌 API Endpoints

### Factures - Création et Paiement Immédiat

#### POST `/api/v1/comptabilite/factures/creer-et-payer`

Crée une facture, la valide automatiquement, enregistre le paiement et génère toutes les écritures comptables en une seule opération atomique.

**Authentification:** Bearer Token requis

**Headers:**
```
Content-Type: application/json
Accept: application/json
Authorization: Bearer {token}
```

**Body minimal:**
```json
{
  "type_tiers": "CLIENT",
  "tiers_id": 1,
  "prestations": [
    {
      "prestation_id": 1,
      "quantite": 1,
      "prix_unitaire": 1000.00,
      "taxes": [
        {
          "taxe_id": 1,
          "taux": 18,
          "montant": 180.00
        }
      ]
    }
  ],
  "paiement": {
    "moyen_paiement_id": 1,
    "date_paiement": "2025-12-19"
  }
}
```

**Réponse success (200):**
```json
{
  "status": true,
  "msg": "Facture créée, validée et payée avec succès. Écritures comptables générées.",
  "data": {
    "facture": {
      "id": 5,
      "numero_facture": "FAC-2025-1200012",
      "montant_ht": 1000.00,
      "montant_tva": 180.00,
      "montant_ttc": 1180.00,
      "etat_validation_interne": "valide_par_hierarchie",
      "etat_paiement": "paye"
    },
    "paiement": {
      "id": 4,
      "montant": 1180.00,
      "type": "entrant",
      "etat": "valide"
    },
    "ecriture_facture": {
      "id": 7,
      "identifiant": "EC-2025-000005",
      "journal_code": "VE",
      "est_equilibree": true
    },
    "ecriture_paiement": {
      "id": 8,
      "identifiant": "EC-2025-000006",
      "journal_code": "BQ",
      "est_equilibree": true
    }
  }
}
```

**Cas d'utilisation:**
- Création de facture CLIENT avec paiement immédiat (caisse, comptoir, vente directe)
- Enregistrement de facture FOURNISSEUR déjà payée
- Génération automatique de toutes les écritures comptables
- Mise à jour immédiate du statut de paiement

**Voir aussi:**
- [Documentation complète avec exemples détaillés](./src/App/Services/Facture/DOCUMENTATION_CREATION_PAIEMENT_FACTURE.md)
- [Exemples de payloads JSON](./src/App/Services/Facture/EXEMPLE_PAYLOAD_CREATION_PAIEMENT.json)

---

### Statuts Juridiques

#### Base URL: `/api/v1/comptabilite/statuts-juridiques`

#### GET `/` 
Liste tous les statuts juridiques avec filtres optionnels

**Query Params:**
- `search` - Recherche par code ou libellé
- `actif` - Filtrer par statut (true/false)
- `sort_by` - Tri par champ (défaut: libelle)
- `sort_order` - Ordre du tri (asc/desc)

#### GET `/actifs`
Liste uniquement les statuts actifs

#### GET `/{id}`
Récupère un statut juridique spécifique

#### POST `/`
Crée un nouveau statut juridique

**Body:**
```json
{
  "code": "SARL",
  "libelle": "Société à Responsabilité Limitée",
  "description": "Description détaillée...",
  "actif": true
}
```

#### PUT `/{id}`
Met à jour un statut juridique existant

#### DELETE `/{id}`
Supprime un statut juridique

#### POST `/{id}/toggle-actif`
Active/Désactive un statut juridique

## 🏗️ Architecture Backend

```
modules/comptabilite/
├── src/
│   ├── App/
│   │   ├── Http/
│   │   │   ├── Controllers/
│   │   │   │   ├── Facture/
│   │   │   │   │   └── FactureController.php
│   │   │   │   └── StatutJuridiqueController.php
│   │   │   └── Requests/
│   │   │       ├── StoreStatutJuridiqueRequest.php
│   │   │       └── UpdateStatutJuridiqueRequest.php
│   │   ├── Interfaces/
│   │   │   └── IStatutJuridiqueService.php
│   │   ├── Models/
│   │   │   ├── Facture.php
│   │   │   ├── FacturePrestation.php
│   │   │   ├── FacturePrestationTaxe.php
│   │   │   ├── Paiement.php
│   │   │   ├── EcritureComptable.php
│   │   │   ├── MoyenPaiement.php
│   │   │   └── StatutJuridique.php
│   │   └── Services/
│   │       ├── Facture/
│   │       │   ├── FactureCreationPaiementService.php
│   │       │   ├── FactureEcritureComptableService.php
│   │       │   └── PaiementEcritureComptableService.php
│   │       └── StatutJuridiqueService.php
│   ├── database/
│   │   └── migrations/
│   │       └── 2025_10_29_000001_create_statuts_juridiques_table.php
│   ├── routes/
│   │   └── api.php
│   └── ComptabiliteServiceProvider.php
└── README.md
```

### Services Principaux

#### FactureCreationPaiementService
Service orchestrateur qui gère le flux complet de création et paiement de facture en une transaction atomique.

**Responsabilités:**
- Validation des données d'entrée
- Création de la facture avec prestations et taxes
- Validation automatique de la facture
- Création du paiement
- Coordination des services de génération d'écritures comptables
- Vérification de cohérence des écritures
- Mise à jour des statuts

**Injection de dépendances:**
```php
public function __construct(
    FactureEcritureComptableService $factureEcritureService,
    PaiementEcritureComptableService $paiementEcritureService
)
```

#### FactureEcritureComptableService
Génère les écritures comptables pour les factures selon le type (CLIENT/FOURNISSEUR).

**Logique CLIENT:**
- Journal: VE (Ventes)
- Débit: 411xxx (Clients)
- Crédit: 707xxx (Ventes de marchandises)
- Crédit: 445710 (TVA collectée)

**Logique FOURNISSEUR:**
- Journal: AC (Achats)
- Crédit: 401xxx (Fournisseurs)
- Débit: 607xxx (Achats de marchandises)
- Débit: 445660 (TVA déductible)

#### PaiementEcritureComptableService
Génère les écritures comptables pour les paiements.

**Type ENTRANT (reçu du client):**
- Débit: 512xxx (Banque) ou 530xxx (Caisse)
- Crédit: 411xxx (Clients)

**Type SORTANT (payé au fournisseur):**
- Débit: 401xxx (Fournisseurs)
- Crédit: 512xxx (Banque) ou 530xxx (Caisse)

## 🎨 Architecture Frontend

```
app/comptabilite/
├── components/
│   └── statuts-juridiques/
│       └── StatutJuridiqueDialog.vue
├── pages/
│   └── comptabilite/
│       └── statuts-juridiques/
│           └── index.vue
├── stores/
│   └── statut-juridique.ts
├── utils/
│   └── models/
│       └── statut-juridique.ts
└── nuxt.config.ts
```

## 🚀 Utilisation

### Backend - Création et Paiement de Facture

#### Via Service (recommandé pour intégration)

```php
use Asnec\Comptabilite\App\Services\Facture\FactureCreationPaiementService;

$service = app(FactureCreationPaiementService::class);

$result = $service->creerEtPayerFacture([
    'type_tiers' => 'CLIENT',
    'tiers_id' => 1,
    'entreprise_id' => 1,
    'date_facture' => '2025-12-19',
    'titre' => 'Facture de test',
    'prestations' => [
        [
            'prestation_id' => 1,
            'quantite' => 2,
            'prix_unitaire' => 500.00,
            'designation' => 'Service de conseil',
            'taxes' => [
                [
                    'taxe_id' => 1,
                    'taux' => 18,
                    'montant' => 180.00
                ]
            ]
        ]
    ],
    'paiement' => [
        'moyen_paiement_id' => 3,
        'date_paiement' => '2025-12-19',
        'reference' => 'VIR-2025-001'
    ]
]);

// Résultat disponible dans $result['facture'], $result['paiement'],
// $result['ecriture_facture'], $result['ecriture_paiement']
```

#### Via API REST

```bash
curl -X POST http://localhost:8000/api/v1/comptabilite/factures/creer-et-payer \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -d @payload.json
```

Voir [EXEMPLE_PAYLOAD_CREATION_PAIEMENT.json](./src/App/Services/Facture/EXEMPLE_PAYLOAD_CREATION_PAIEMENT.json) pour des exemples de payloads complets.

### Backend - Statuts Juridiques

Le module est automatiquement chargé via le `ComptabiliteServiceProvider` enregistré dans `config/app.php`.

### Frontend

1. Accédez à `/comptabilite/statuts-juridiques` pour gérer les statuts juridiques
2. Utilisez le store Pinia pour interagir avec l'API :

```typescript
import { useStatutJuridiqueStore } from '~/comptabilite/stores/statut-juridique'

const store = useStatutJuridiqueStore()

// Charger tous les statuts
await store.all()

// Charger uniquement les actifs
await store.getActifs()

// Créer un nouveau statut
await store.store({
  code: 'SA',
  libelle: 'Société Anonyme',
  actif: true
})
```

## ✅ Tests

### Tests de Migration
Pour lancer les migrations :
```bash
php artisan migrate --path=modules/comptabilite/src/database/migrations
```

### Tests des Routes
Pour tester les routes :
```bash
php artisan route:list --path=comptabilite
```

### Test de Création et Paiement de Facture

#### Test via script PHP
Créez un fichier `test-facture-paiement.php` à la racine du projet API :

```php
<?php
require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Asnec\Comptabilite\App\Services\Facture\FactureCreationPaiementService;

$service = app(FactureCreationPaiementService::class);

$result = $service->creerEtPayerFacture([
    'type_tiers' => 'CLIENT',
    'tiers_id' => 1,
    'prestations' => [
        [
            'prestation_id' => 1,
            'quantite' => 1,
            'prix_unitaire' => 1000.00,
            'taxes' => [
                ['taxe_id' => 1, 'taux' => 18, 'montant' => 180.00]
            ]
        ]
    ],
    'paiement' => [
        'moyen_paiement_id' => 1,
        'date_paiement' => date('Y-m-d')
    ]
]);

echo "✓ Facture créée: {$result['facture']->numero_facture}\n";
echo "✓ Paiement enregistré: {$result['paiement']->id}\n";
echo "✓ Écriture facture: {$result['ecriture_facture']->identifiant}\n";
echo "✓ Écriture paiement: {$result['ecriture_paiement']->identifiant}\n";
```

Puis exécutez :
```bash
php test-facture-paiement.php
```

#### Test via API
```bash
# Avec curl
curl -X POST http://localhost:8000/api/v1/comptabilite/factures/creer-et-payer \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -d '{
    "type_tiers": "CLIENT",
    "tiers_id": 1,
    "prestations": [
      {
        "prestation_id": 1,
        "quantite": 1,
        "prix_unitaire": 1000.00,
        "taxes": [{"taxe_id": 1, "taux": 18, "montant": 180.00}]
      }
    ],
    "paiement": {
      "moyen_paiement_id": 1,
      "date_paiement": "2025-12-19"
    }
  }'
```

## 📊 Résultats de Test

### Test Réussi - Exemple de Résultat

```
=== TEST CREATION ET PAIEMENT FACTURE ===

✓ SUCCÈS!

FACTURE:
  ID: 5
  Numéro: FAC-2025-1200012
  Montant HT: 1300
  Montant TVA: 234
  Montant TTC: 1534
  État validation: valide_par_hierarchie
  État paiement: paye
  Montant payé: 1534
  Montant restant: 0

PAIEMENT:
  ID: 4
  Montant: 1534.00
  Type: entrant
  État: valide

ÉCRITURE FACTURE:
  ID: 7
  Identifiant: EC-2025-000005
  Journal: VE (Ventes)
  Total débit: 1534.00
  Total crédit: 1534.00
  Est équilibrée: OUI ✓

ÉCRITURE PAIEMENT:
  ID: 8
  Identifiant: EC-2025-000006
  Journal: BQ (Banque)
  Total débit: 1534.00
  Total crédit: 1534.00
  Est équilibrée: OUI ✓

=== TEST RÉUSSI ===
```

## 🔐 Sécurité

### Authentification
Toutes les routes de l'API nécessitent une authentification via Bearer Token.

### Validation des Données
- Validation stricte des types de tiers (CLIENT/FOURNISSEUR uniquement)
- Vérification de l'existence des entités liées (tiers, prestations, moyens de paiement, taxes)
- Validation de cohérence entre type de tiers et données associées
- Vérification de l'équilibre des écritures comptables

### Intégrité des Données
- Transactions atomiques (DB::beginTransaction/commit/rollback)
- Rollback automatique en cas d'erreur
- Logs détaillés de toutes les opérations
- Vérification de cohérence des écritures comptables

### Audit Trail
Toutes les opérations sont loggées avec :
- Timestamps de création et modification
- Utilisateur ayant créé/modifié (`created_by`, `updated_by`)
- Identifiants uniques pour traçabilité
- Détails des écritures comptables générées

## ⚠️ Points d'Attention

### Factures CLIENT vs FOURNISSEUR
- **CLIENT** : Journal VE, compte 411xxx débité, 707xxx crédité, TVA collectée (445710)
- **FOURNISSEUR** : Journal AC, compte 401xxx crédité, 607xxx débité, TVA déductible (445660)

### Paiements ENTRANT vs SORTANT
- **ENTRANT** (CLIENT) : Banque débitée, Client crédité
- **SORTANT** (FOURNISSEUR) : Fournisseur débité, Banque créditée

### Moyen de Paiement
Le moyen de paiement **DOIT** avoir un `journal_id` configuré pour générer les écritures de paiement.

### Prestations
- Les champs `categorie_prestation_id`, `montant_total_ht`, `designation` ne sont PAS supportés dans `facture_prestations`
- Utiliser `quantity` (pas `quantite`), `montant_prestation` (prix unitaire), `contenu` (description)

## 📝 Notes Importantes

### Statuts Juridiques
- Le code est unique et ne peut pas être modifié après création
- Les statuts peuvent être activés/désactivés
- La suppression est définitive (pas de soft delete)

### Factures et Paiements
- La validation est automatique lors de la création via `/creer-et-payer`
- Le statut final est toujours `paye` avec montant_restant = 0
- Les écritures comptables sont générées automatiquement
- Toute erreur annule complètement la transaction

### Configuration Requise
Avant d'utiliser l'API de création et paiement :
1. Configurer les journaux comptables (VE, AC, BQ)
2. Créer les moyens de paiement avec `journal_id`
3. Configurer les comptes comptables (411xxx, 401xxx, 707xxx, 607xxx, etc.)
4. Créer les taxes avec `est_comptabilisable = true`
5. Créer au moins une entreprise active
