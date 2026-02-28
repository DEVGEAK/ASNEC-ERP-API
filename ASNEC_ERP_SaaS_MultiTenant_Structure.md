# ASNEC ERP -- SaaS Multi-Tenant Database Structure

## Architecture

-   1 Tenant = 1 Client SaaS
-   1 Tenant peut avoir plusieurs Companies (entreprises)
-   Le paiement est géré au niveau Tenant
-   Les restrictions sont gérées par Plan
-   La licence contrôle l'activation technique

------------------------------------------------------------------------

# 1. TABLE: tenants

``` sql
CREATE TABLE tenants (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(150) NOT NULL UNIQUE,
    database_name VARCHAR(255) NOT NULL,
    domain VARCHAR(255) NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(50) NULL,
    status ENUM('active','suspended','expired') DEFAULT 'active',
    trial_ends_at DATETIME NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL
);
```

------------------------------------------------------------------------

# 2. TABLE: companies

``` sql
CREATE TABLE companies (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(255) NOT NULL,
    rccm VARCHAR(100) NULL,
    niu VARCHAR(100) NULL,
    address TEXT NULL,
    phone VARCHAR(50) NULL,
    email VARCHAR(255) NULL,
    currency VARCHAR(10) DEFAULT 'XAF',
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,

    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
);
```

------------------------------------------------------------------------

# 3. TABLE: plans

``` sql
CREATE TABLE plans (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    price_monthly DECIMAL(15,2) NOT NULL DEFAULT 0,
    price_yearly DECIMAL(15,2) NOT NULL DEFAULT 0,
    max_users INT DEFAULT 1,
    max_companies INT DEFAULT 1,
    max_storage_mb INT DEFAULT 500,
    features JSON NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL
);
```

------------------------------------------------------------------------

# 4. TABLE: subscriptions

``` sql
CREATE TABLE subscriptions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id BIGINT UNSIGNED NOT NULL,
    plan_id BIGINT UNSIGNED NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    billing_cycle ENUM('monthly','yearly') DEFAULT 'monthly',
    amount DECIMAL(15,2) NOT NULL,
    status ENUM('active','expired','cancelled') DEFAULT 'active',
    payment_reference VARCHAR(255) NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,

    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (plan_id) REFERENCES plans(id)
);
```

------------------------------------------------------------------------

# 5. TABLE: payments

``` sql
CREATE TABLE payments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id BIGINT UNSIGNED NOT NULL,
    subscription_id BIGINT UNSIGNED NOT NULL,
    amount DECIMAL(15,2) NOT NULL,
    currency VARCHAR(10) DEFAULT 'XAF',
    payment_method ENUM('stripe','momo','card','bank') NOT NULL,
    transaction_reference VARCHAR(255) NOT NULL,
    status ENUM('pending','success','failed','refunded') DEFAULT 'pending',
    invoice_number VARCHAR(100) NULL,
    metadata JSON NULL,
    paid_at DATETIME NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,

    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (subscription_id) REFERENCES subscriptions(id) ON DELETE CASCADE
);
```

------------------------------------------------------------------------

# 6. TABLE: licenses

``` sql
CREATE TABLE licenses (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id BIGINT UNSIGNED NOT NULL,
    license_key VARCHAR(255) NOT NULL UNIQUE,
    domain VARCHAR(255) NULL,
    ip_address VARCHAR(100) NULL,
    max_activations INT DEFAULT 1,
    activation_count INT DEFAULT 0,
    expires_at DATETIME NOT NULL,
    status ENUM('active','blocked','expired') DEFAULT 'active',
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,

    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
);
```

------------------------------------------------------------------------

# 7. Modification de la table users

``` sql
ALTER TABLE users
ADD COLUMN tenant_id BIGINT UNSIGNED NOT NULL,
ADD FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE;
```

------------------------------------------------------------------------

# 8. TABLE: company_user

``` sql
CREATE TABLE company_user (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    role_id BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,

    FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

------------------------------------------------------------------------

# Relations finales

Tenant\
├── Companies\
├── Users\
├── Subscription\
│ └── Plan\
├── Payments\
└── License

------------------------------------------------------------------------

# Logique SaaS

-   Paiement géré au niveau Tenant
-   Companies = gestion interne du client
-   Restrictions appliquées via Plan
-   License contrôle l'activation technique
-   Middleware vérifie subscription active
