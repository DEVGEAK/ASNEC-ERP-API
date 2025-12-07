# Module Comptabilité

Module de gestion comptable pour l'ERP ASNEC.

## 📚 Documentation

- **[Documentation complète du système Facture](./DOCUMENTATION_FACTURE.md)** : Architecture, interfaces, services et interactions

## 📋 Entités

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

### Base URL: `/api/v1/comptabilite/statuts-juridiques`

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
│   │   │   │   └── StatutJuridiqueController.php
│   │   │   └── Requests/
│   │   │       ├── StoreStatutJuridiqueRequest.php
│   │   │       └── UpdateStatutJuridiqueRequest.php
│   │   ├── Interfaces/
│   │   │   └── IStatutJuridiqueService.php
│   │   ├── Models/
│   │   │   └── StatutJuridique.php
│   │   └── Services/
│   │       └── StatutJuridiqueService.php
│   ├── database/
│   │   └── migrations/
│   │       └── 2025_10_29_000001_create_statuts_juridiques_table.php
│   ├── routes/
│   │   └── api.php
│   └── ComptabiliteServiceProvider.php
└── README.md
```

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

### Backend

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

Pour lancer les migrations :
```bash
php artisan migrate --path=modules/comptabilite/src/database/migrations
```

Pour tester les routes :
```bash
php artisan route:list --path=comptabilite
```

## 📝 Notes

- Le code est unique et ne peut pas être modifié après création
- Les statuts peuvent être activés/désactivés
- La suppression est définitive (pas de soft delete)
