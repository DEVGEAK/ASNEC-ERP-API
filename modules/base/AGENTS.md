# AGENTS — Module Base

Module transversal de l'ERP. Gère les entités partagées entre les modules métier.
Actuellement : gestion des équipes et de leurs membres.

---

## Rôle du module

Ce module contient les fonctionnalités **communes** à l'ensemble de l'ERP qui ne relèvent
pas d'un domaine métier spécifique (comptabilité, facturation, RH...).

Le multi-tenant a été extrait dans le module `tenants` — ce module ne connaît pas
la notion de tenant et s'appuie sur la connexion par défaut basculée par ce module.

---

## Structure

```
modules/base/src/
├── App/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   └── EquipeController.php
│   │   └── Request/
│   │       ├── StoreEquipeRequest.php
│   │       └── UpdateEquipeRequest.php
│   ├── Interfaces/
│   │   └── EquipeInterface.php
│   ├── Models/
│   │   └── Equipe.php
│   └── Services/
│       └── EquipeService.php
├── database/
│   ├── migrations/
│   │   ├── 2025_12_15_100000_create_equipes_table.php
│   │   ├── 2025_12_15_100001_create_equipe_agent_table.php
│   │   └── 2026_03_25_000000_alter_equipes_add_projet_type.php
│   └── seeders/
│       └── BaseSeeder.php
├── routes/
│   └── api.php
└── BaseServiceProvider.php
```

---

## Routes

```
GET    /api/v1/base/equipes                        → index
GET    /api/v1/base/equipes/{id}                   → show
POST   /api/v1/base/equipes                        → store
PUT    /api/v1/base/equipes/{id}                   → update
DELETE /api/v1/base/equipes/{id}                   → destroy
POST   /api/v1/base/equipes/{id}/agents            → assignAgents
DELETE /api/v1/base/equipes/{equipeId}/agents/{agentId} → removeAgent
GET    /api/v1/base/equipes/{id}/agents            → getAgents
PUT    /api/v1/base/equipes/{id}/toggle-status     → toggleStatus
```

Middleware : `cors` → `resolve.tenant` → `auth:api` → `check.token.expiration`

---

## Tables (DB tenant)

```
equipes           — id, nom, description, type_projet, status, timestamps
equipe_agent      — equipe_id, agent_id (pivot)
```

Ces tables sont créées dans chaque DB tenant lors du `tenant:migrate`.

---

## BaseServiceProvider

```php
register():
  loadRoutesFrom(...)
  loadMigrationsFrom(...)
  bind(EquipeInterface::class, EquipeService::class)
```

---

## Règles

- Ne jamais ajouter `$connection` aux modèles de ce module (Equipe, etc.)
- Ne jamais hardcoder `DB::connection('mysql')` ou `DB::connection('tenant')`
- La logique multi-tenant appartient au module `tenants`, pas ici
