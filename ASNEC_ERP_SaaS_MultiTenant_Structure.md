# ASNEC ERP — Structure SaaS Multi-Tenant

> Document de référence de l'architecture de données de la plateforme ASNEC ERP.
> Dernière mise à jour : 2026-04-21

---

## Architecture

- 1 **Tenant** = 1 Client SaaS (entreprise abonnée)
- Chaque tenant a sa propre **base de données isolée** (`erp_tenant_<slug>`)
- La **base master** (`erp_api`) centralise la gouvernance : tenants, pays, plans, licences, modules
- Les restrictions sont appliquées via **Plan** (limite users, modules) et **Licence** (technique)
- La visibilité des modules suit une priorité : surcharge manuelle > licence > plan

---

## Base master (`erp_api`)

### TABLE: countries

Référentiel mondial des pays (~195 pays). Utilisé à l'inscription du tenant.

```sql
CREATE TABLE countries (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name_fr         VARCHAR(100) NOT NULL,
    name_en         VARCHAR(100) NOT NULL,
    iso2            CHAR(2) NOT NULL UNIQUE,
    iso3            CHAR(3) NOT NULL UNIQUE,
    phone_prefix    VARCHAR(8) NOT NULL,         -- ex: "+237"
    currency_code   CHAR(3) NULL,
    timezone        VARCHAR(60) NULL,
    latitude        DECIMAL(10,6) NULL,
    longitude       DECIMAL(10,6) NULL,
    region          VARCHAR(80) NULL,            -- ex: "Afrique centrale"
    flag            VARCHAR(10) NULL,            -- emoji drapeau
    is_active       BOOLEAN DEFAULT TRUE,
    created_at      TIMESTAMP NULL,
    updated_at      TIMESTAMP NULL
);
```

### TABLE: tenants

```sql
CREATE TABLE tenants (
    id                   BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name                 VARCHAR(255) NOT NULL,
    slug                 VARCHAR(150) NOT NULL UNIQUE,
    email                VARCHAR(255) NOT NULL,
    phone                VARCHAR(20) NULL,
    website              VARCHAR(255) NULL,
    country              VARCHAR(100) NULL,           -- dénormalisé (name_fr)
    country_id           BIGINT UNSIGNED NULL,        -- FK → countries
    subdomain            VARCHAR(255) NULL,
    custom_domain        VARCHAR(255) NULL UNIQUE,
    db_host              VARCHAR(255) NULL,
    db_port              SMALLINT NULL,
    db_name              VARCHAR(255) NULL,
    db_username          VARCHAR(255) NULL,
    db_password          TEXT NULL,                   -- encrypted
    status               ENUM('active','suspended','expired') DEFAULT 'suspended',
    is_active            BOOLEAN DEFAULT FALSE,
    provisioning_status  VARCHAR(50) DEFAULT 'pending',
    dns_status           VARCHAR(50) NULL,
    max_visible_modules  INT NULL,                    -- surcharge manuelle
    trial_ends_at        DATETIME NULL,
    suspended_at         DATETIME NULL,
    deactivated_at       DATETIME NULL,
    created_at           TIMESTAMP NULL,
    updated_at           TIMESTAMP NULL,

    FOREIGN KEY (country_id) REFERENCES countries(id) ON DELETE SET NULL
);
```

### TABLE: plans

Catalogue des offres commerciales.

```sql
CREATE TABLE plans (
    id                   BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code                 VARCHAR(50) NOT NULL UNIQUE,  -- ex: "starter", "pro"
    name                 VARCHAR(100) NOT NULL,
    description          TEXT NULL,
    price                DECIMAL(15,2) NOT NULL DEFAULT 0,
    currency             CHAR(3) DEFAULT 'XAF',
    billing_cycle        ENUM('monthly','yearly','lifetime') DEFAULT 'monthly',
    max_users            INT NULL,                    -- NULL = illimité
    max_visible_modules  INT NULL,                    -- NULL = illimité
    features             JSON NULL,                   -- liste de fonctionnalités
    is_active            BOOLEAN DEFAULT TRUE,
    sort_order           INT DEFAULT 0,
    created_at           TIMESTAMP NULL,
    updated_at           TIMESTAMP NULL
);
```

### TABLE: tenant_subscriptions

Historique des abonnements d'un tenant à un plan.

```sql
CREATE TABLE tenant_subscriptions (
    id             BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id      BIGINT UNSIGNED NOT NULL,
    plan_id        BIGINT UNSIGNED NOT NULL,
    status         VARCHAR(50) DEFAULT 'active',
    is_active      BOOLEAN DEFAULT TRUE,
    starts_at      DATETIME NULL,
    ends_at        DATETIME NULL,
    trial_ends_at  DATETIME NULL,
    auto_renew     BOOLEAN DEFAULT FALSE,
    metadata       JSON NULL,
    created_at     TIMESTAMP NULL,
    updated_at     TIMESTAMP NULL,

    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (plan_id) REFERENCES plans(id)
);
```

### TABLE: licenses

Licences techniques attribuées à un tenant.

```sql
CREATE TABLE licenses (
    id                   BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id            BIGINT UNSIGNED NOT NULL,
    plan_id              BIGINT UNSIGNED NULL,
    subscription_id      BIGINT UNSIGNED NULL,
    name                 VARCHAR(150) NULL,
    license_key          VARCHAR(255) NOT NULL UNIQUE,   -- ex: "XXXXXXXX-XXXXXXXX-XXXXXXXX"
    type                 ENUM('standard','trial','nfr','enterprise') DEFAULT 'standard',
    status               ENUM('active','suspended','revoked','expired') DEFAULT 'active',
    is_active            BOOLEAN DEFAULT TRUE,
    max_visible_modules  INT NULL,
    issued_at            DATETIME NULL,
    starts_at            DATETIME NULL,
    expires_at           DATETIME NULL,
    last_validated_at    DATETIME NULL,
    constraints          JSON NULL,
    created_at           TIMESTAMP NULL,
    updated_at           TIMESTAMP NULL,

    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (plan_id) REFERENCES plans(id) ON DELETE SET NULL
);
```

### TABLE: tenant_modules

État d'exposition des modules ERP pour un tenant.

```sql
CREATE TABLE tenant_modules (
    id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id        BIGINT UNSIGNED NOT NULL,
    license_id       BIGINT UNSIGNED NULL,
    module_code      VARCHAR(100) NOT NULL,   -- ex: "crm", "accounting"
    module_name      VARCHAR(150) NULL,
    is_visible       BOOLEAN DEFAULT FALSE,
    is_enabled       BOOLEAN DEFAULT FALSE,
    granted_by       VARCHAR(50) NULL,        -- "manual", "plan", "license"
    source_reference VARCHAR(255) NULL,
    activated_at     DATETIME NULL,
    deactivated_at   DATETIME NULL,
    last_synced_at   DATETIME NULL,
    metadata         JSON NULL,
    created_at       TIMESTAMP NULL,
    updated_at       TIMESTAMP NULL,

    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    UNIQUE KEY (tenant_id, module_code)
);
```

**Modules ERP disponibles (17) :**

| Code | Nom |
|---|---|
| `crm` | CRM & Clients |
| `sales` | Ventes & Devis |
| `purchases` | Achats & Fournisseurs |
| `inventory` | Stock & Inventaire |
| `accounting` | Comptabilité |
| `hr` | Ressources humaines |
| `payroll` | Paie |
| `projects` | Gestion de projets |
| `timesheet` | Feuilles de temps |
| `assets` | Immobilisations |
| `maintenance` | Maintenance |
| `helpdesk` | Helpdesk & Support |
| `documents` | Gestion documentaire |
| `ecommerce` | E-commerce |
| `pos` | Point de vente |
| `analytics` | Analytique & BI |
| `integrations` | Intégrations |

### TABLE: tenant_audit_logs

Journal de toutes les actions de gouvernance.

```sql
CREATE TABLE tenant_audit_logs (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id   BIGINT UNSIGNED NOT NULL,
    actor_id    BIGINT UNSIGNED NULL,
    actor_type  VARCHAR(50) NULL,    -- "user", "system", "admin"
    action      VARCHAR(150) NOT NULL,
    target_type VARCHAR(150) NULL,
    target_id   VARCHAR(50) NULL,
    old_values  JSON NULL,
    new_values  JSON NULL,
    metadata    JSON NULL,
    ip_address  VARCHAR(45) NULL,
    user_agent  TEXT NULL,
    created_at  TIMESTAMP NULL,

    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
);
```

**Actions tracées :** `tenant.activated`, `tenant.deactivated`, `subscription.assigned`, `license.assigned`, `license.status.updated`, `module.visibility.updated`, `setting.updated`, `tenant_user.attached`

### Autres tables master

| Table | Rôle |
|---|---|
| `tenant_domains` | Domaines et sous-domaines déclarés |
| `tenant_settings` | Paramètres dynamiques clé/valeur |
| `tenant_users` | Liens de gouvernance utilisateurs ↔ tenant |
| `admin_users` | Comptes super-admin |
| `admin_tokens` | Tokens Bearer des super-admins (8h) |

---

## Priorité quota modules visibles

```
tenants.max_visible_modules  (surcharge manuelle)
    ↓ si NULL
licenses.max_visible_modules  (licence active la plus récente)
    ↓ si NULL
plans.max_visible_modules  (plan de l'abonnement actif)
    ↓ si NULL
∞  (illimité)
```

---

## Relations

```
Country
└── Tenants (country_id)

Tenant
├── TenantSubscriptions → Plan
├── Licenses → Plan
├── TenantModules
├── TenantDomains
├── TenantSettings
├── TenantUsers
└── TenantAuditLogs
```

---

## Logique SaaS

- **Inscription** : formulaire `/register` backoffice → `country_id` (FK countries) + provisioning asynchrone
- **Plans** : catalogue commercial (prix, cycle, limites) — désactivation douce uniquement
- **Licences** : clé technique générée automatiquement (`XXXXXXXX-XXXXXXXX-XXXXXXXX`)
- **Modules** : 17 modules ERP, toggle par le super-admin, quota contrôlé en cascade
- **Audit** : toutes les actions de gouvernance passent par `TenantAdministrationService` → `writeAuditLog()`
- **Realtime** : `TenantObserver` → `AdminModelMutated` event → canal `private-admin` Reverb → refresh silencieux frontend admin
