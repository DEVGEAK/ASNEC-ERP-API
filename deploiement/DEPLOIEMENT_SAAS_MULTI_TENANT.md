# Deploiement SaaS Multi-Tenant

Mode SaaS : chaque client dispose de sa propre base de donnees.
L'inscription provisionne automatiquement un tenant (DB, DNS, migrations, admin).

---

## Pre-requis

- PHP >= 8.2 avec extensions : pdo_mysql, mbstring, openssl, tokenizer, xml, ctype, json, bcmath
- Composer 2.x
- MySQL 8.x ou MariaDB 10.6+ (l'utilisateur MySQL doit avoir les droits CREATE DATABASE / CREATE USER / GRANT)
- Node.js >= 18 + npm (pour le frontend)
- Serveur web : Nginx ou Apache
- (Optionnel) Redis, Supervisor (queues + Reverb), Certbot (SSL)
- Acces DNS : cPanel ou Cloudflare (pour la creation automatique de sous-domaines)

---

## 1. Cloner les depots

```bash
# Backend
git clone <url-repo-api> /var/www/erp-api
cd /var/www/erp-api
git checkout experimentation

# Frontend
git clone <url-repo-backoffice> /var/www/erp-front
cd /var/www/erp-front
git checkout experimentation
```

---

## 2. Backend — Installation

```bash
cd /var/www/erp-api
composer install --no-dev --optimize-autoloader
cp .env.example .env   # ou creer manuellement
php artisan key:generate
```

---

## 3. Backend — Base de donnees Master

Creer la base master (partagee entre tous les tenants) :

```sql
CREATE DATABASE master_erp_api CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Utilisateur principal de l'application
CREATE USER 'erp_master'@'localhost' IDENTIFIED BY 'mot_de_passe_fort';
GRANT ALL PRIVILEGES ON master_erp_api.* TO 'erp_master'@'localhost';

-- Droit de creer des bases et des utilisateurs (provisioning automatique)
GRANT CREATE USER ON *.* TO 'erp_master'@'localhost';
GRANT CREATE, ALTER, DROP, INDEX, REFERENCES ON `erp_tenant_%`.* TO 'erp_master'@'localhost' WITH GRANT OPTION;

FLUSH PRIVILEGES;
```

> Important : l'utilisateur MySQL doit pouvoir creer des bases `erp_tenant_*`
> et des utilisateurs `user_tenant_*` pour le provisioning automatique.

---

## 4. Backend — Configuration .env

```env
APP_NAME="ASNEC ERP"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://api.erp.votre-domaine.com
FRONTEND_URL=https://erp.votre-domaine.com

# --- Mode Multi-Tenant ---
TENANT_MODE=multi

# --- Base de donnees Master ---
DB_CONNECTION=master
DB_HOST=127.0.0.1
DB_PORT=3306
DB_MASTER_DATABASE=master_erp_api
DB_DATABASE=master_erp_api
DB_USERNAME=erp_master
DB_PASSWORD=mot_de_passe_fort

# --- Passport sur la DB tenant ---
PASSPORT_CONNECTION=tenant

# --- Prefixes de nommage tenant ---
DB_TENANT_DB_PREFIX=erp_tenant_
DB_TENANT_USER_PREFIX=user_tenant_
# Hotes autorises pour les GRANT MySQL du tenant
# DB_TENANT_GRANT_HOSTS=localhost,127.0.0.1

# --- Queue / Cache (sur la master) ---
DB_QUEUE_CONNECTION=master
QUEUE_CONNECTION=database
CACHE_STORE=database
SESSION_DRIVER=database

# --- Email (inscription, notifications) ---
MAIL_MAILER=smtp
MAIL_HOST=smtp.votre-provider.com
MAIL_PORT=587
MAIL_USERNAME=no-reply@votre-domaine.com
MAIL_PASSWORD=xxx
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=no-reply@votre-domaine.com
MAIL_FROM_NAME="${APP_NAME}"

# Brevo (optionnel, pour les emails transactionnels)
BREVO_ENABLED=true
BREVO_API_KEY=xxx
BREVO_FROM_ADDRESS=no-reply@votre-domaine.com
BREVO_FROM_NAME="ASNEC ERP"
BREVO_REPLY_TO=contact@votre-domaine.com

# --- WebSocket (Reverb) ---
BROADCAST_CONNECTION=reverb
REVERB_APP_ID=xxx
REVERB_APP_KEY=xxx
REVERB_APP_SECRET=xxx
REVERB_HOST=0.0.0.0
REVERB_PORT=8080
REVERB_SCHEME=https

# --- DNS Automation (sous-domaines tenant) ---
# Valeurs : cpanel | cloudflare | none
DNS_PROVIDER=cpanel
DNS_ZONE=erp.votre-domaine.com

# cPanel
DNS_CPANEL_HOST=votre-serveur-cpanel.com
DNS_CPANEL_USERNAME=votre-user-cpanel
DNS_CPANEL_API_TOKEN=xxx

# Cloudflare (alternatif)
# DNS_PROVIDER=cloudflare
# DNS_CLOUDFLARE_API_TOKEN=xxx
# DNS_CLOUDFLARE_ZONE_ID=xxx

# --- Logs ---
LOG_CHANNEL=daily
LOG_LEVEL=warning
LOG_DAILY_DAYS=14
```

---

## 5. Backend — Migrations Master

```bash
php artisan migrate --database=master --force
```

Ceci cree les tables master : `tenants`, `countries`, `jobs`, `failed_jobs`, `cache`, etc.

---

## 6. Backend — Seeders Master

```bash
php artisan db:seed --class="Database\Seeders\MasterSeeder" --database=master --force
```

Ceci peuple :
- Table `countries` (referentiel pays pour l'inscription)
- Table `tenants` (vide ou avec des tenants de demo)

---

## 7. Backend — Super Admin (panel d'administration)

Creer un super admin pour gerer les tenants depuis le panel admin :

```bash
php artisan tinker
```

```php
DB::connection('master')->table('admins')->insert([
    'name' => 'Super Admin',
    'email' => 'admin@votre-domaine.com',
    'password' => bcrypt('mot_de_passe_admin'),
    'created_at' => now(),
    'updated_at' => now(),
]);
```

> Le panel admin est accessible via `POST /api/admin/auth/login`

---

## 8. Backend — Optimisation production

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan storage:link
```

---

## 9. Backend — Queues (Supervisor)

Les queues sont critiques en mode SaaS : elles gerent le provisioning des tenants.

Creer `/etc/supervisor/conf.d/erp-worker.conf` :

```ini
[program:erp-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/erp-api/artisan queue:work database --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
numprocs=3
redirect_stderr=true
stdout_logfile=/var/www/erp-api/storage/logs/worker.log
stopwaitsecs=3600
```

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start erp-worker:*
```

> Sans workers actifs, l'inscription echouera silencieusement :
> le `ProvisionTenantJob` ne sera jamais execute.

---

## 10. Backend — WebSocket Reverb (Supervisor)

Creer `/etc/supervisor/conf.d/erp-reverb.conf` :

```ini
[program:erp-reverb]
command=php /var/www/erp-api/artisan reverb:start --port=8080
autostart=true
autorestart=true
redirect_stderr=true
stdout_logfile=/var/www/erp-api/storage/logs/reverb.log
```

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start erp-reverb
```

---

## 11. Frontend — Installation et build

```bash
cd /var/www/erp-front
npm install
```

Creer `.env` :

```env
NUXT_PUBLIC_BASE_URL=https://api.erp.votre-domaine.com/api/v1/
NUXT_PUBLIC_TENANT_MODE=multi

VITE_REVERB_APP_KEY=xxx
VITE_REVERB_HOST=erp.votre-domaine.com
VITE_REVERB_PORT=8080
VITE_REVERB_SCHEME=https
```

Build :

```bash
npm run build
```

---

## 12. Frontend — Lancer avec PM2

```bash
npm install -g pm2
cd /var/www/erp-front
pm2 start .output/server/index.mjs --name erp-front
pm2 save
pm2 startup
```

---

## 13. Nginx — Configuration

### API (backend)

```nginx
server {
    listen 443 ssl http2;
    server_name api.erp.votre-domaine.com;

    root /var/www/erp-api/public;
    index index.php;

    ssl_certificate     /etc/letsencrypt/live/api.erp.votre-domaine.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/api.erp.votre-domaine.com/privkey.pem;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";
    client_max_body_size 50M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

### Frontend (avec wildcard sous-domaine pour les tenants)

```nginx
server {
    listen 443 ssl http2;
    # Wildcard : tenant1.erp.votre-domaine.com, tenant2.erp.votre-domaine.com, etc.
    server_name erp.votre-domaine.com *.erp.votre-domaine.com;

    ssl_certificate     /etc/letsencrypt/live/erp.votre-domaine.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/erp.votre-domaine.com/privkey.pem;

    location / {
        proxy_pass http://127.0.0.1:3000;
        proxy_http_version 1.1;
        proxy_set_header Upgrade $http_upgrade;
        proxy_set_header Connection 'upgrade';
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
        proxy_cache_bypass $http_upgrade;
    }
}
```

### Reverb WebSocket

```nginx
location /app {
    proxy_pass http://127.0.0.1:8080;
    proxy_http_version 1.1;
    proxy_set_header Upgrade $http_upgrade;
    proxy_set_header Connection "upgrade";
    proxy_set_header Host $host;
}
```

---

## 14. SSL Wildcard (Let's Encrypt + DNS challenge)

Pour le mode SaaS, un certificat wildcard est necessaire :

```bash
sudo certbot certonly --manual --preferred-challenges=dns \
  -d erp.votre-domaine.com -d "*.erp.votre-domaine.com"
```

> Certbot demandera de creer un enregistrement TXT `_acme-challenge.erp.votre-domaine.com`.
> Ajoutez-le dans votre zone DNS, attendez la propagation, puis validez.

---

## 15. Permissions fichiers

```bash
cd /var/www/erp-api
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache
```

---

## 16. Cron Laravel (Scheduler)

```bash
crontab -e
```

Ajouter :

```
* * * * * cd /var/www/erp-api && php artisan schedule:run >> /dev/null 2>&1
```

---

## 17. Flux d'inscription d'un nouveau client

1. Le client accede a `https://erp.votre-domaine.com/register`
2. Il remplit le formulaire (nom entreprise, email, mot de passe, pays)
3. L'API cree un enregistrement dans la table `tenants` (status = `provisioning`)
4. Le `ProvisionTenantJob` est dispatche en queue :
   - Cree la base de donnees `erp_tenant_{slug}`
   - Cree l'utilisateur MySQL `user_tenant_{slug}`
   - Execute toutes les migrations du tenant
   - Installe Passport dans la DB tenant
   - Seed les modules, permissions, roles, referentiels
   - Cree l'utilisateur admin avec le role System
   - Cree le sous-domaine DNS (si `DNS_PROVIDER != none`)
   - Passe le tenant en status `active`
   - Envoie l'email de bienvenue
5. Le client recoit un email avec son lien de connexion : `https://{slug}.erp.votre-domaine.com?tenant={slug}`

---

## 18. Provisionner un tenant manuellement (CLI)

```bash
# Methode 1 : commande complete
php artisan tenant:setup mon-client \
  --name="Mon Client SARL" \
  --email=contact@mon-client.com \
  --seed

# Methode 2 : etape par etape
php artisan tenant:create "Mon Client SARL" mon-client --email=contact@mon-client.com
php artisan tenant:migrate mon-client --seed
```

---

## 19. Verification post-deploiement

```bash
# Backend
cd /var/www/erp-api
php artisan about
php artisan config:show database
php artisan queue:monitor database

# Verifier les workers
sudo supervisorctl status

# Tester l'inscription
curl -s -X POST https://api.erp.votre-domaine.com/api/v1/tenants/register \
  -H "Content-Type: application/json" \
  -d '{
    "company_name": "Test SARL",
    "email": "test@example.com",
    "first_name": "Test",
    "last_name": "User",
    "password": "12345678",
    "password_confirmation": "12345678"
  }'

# Verifier le status du provisioning
curl -s https://api.erp.votre-domaine.com/api/v1/tenants/status/test-sarl

# Tester le login sur un tenant existant
curl -s -X POST https://api.erp.votre-domaine.com/api/v1/authentification/web \
  -H "Content-Type: application/json" \
  -H "X-Tenant: test-sarl" \
  -d '{"username":"test@example.com","password":"12345678"}'
```

---

## 20. Administration des tenants

### Panel Super Admin

- Login : `POST /api/admin/auth/login`
- Liste tenants : `GET /api/admin/tenants`
- Detail tenant : `GET /api/admin/tenants/{slug}`
- Suspendre/activer : `PATCH /api/admin/tenants/{slug}/status`
- Gestion plans : `GET/POST/PATCH/DELETE /api/admin/plans`
- Modules tenant : `GET/PUT /api/admin/tenants/{slug}/modules`

### CLI

```bash
# Lister les tenants
php artisan tinker --execute="DB::connection('master')->table('tenants')->select('slug','name','status')->get()->each(fn(\$t) => print(\"{$t->slug} | {$t->name} | {$t->status}\n\"));"

# Suspendre un tenant
php artisan tinker --execute="DB::connection('master')->table('tenants')->where('slug','xxx')->update(['status' => 'suspended']);"

# Reactiver un tenant
php artisan tinker --execute="DB::connection('master')->table('tenants')->where('slug','xxx')->update(['status' => 'active']);"
```

---

## Mise a jour

```bash
# Backend
cd /var/www/erp-api
git pull origin experimentation
composer install --no-dev --optimize-autoloader
php artisan migrate --database=master --force    # migrations master
php artisan tenant:migrate-all --force           # migrations de tous les tenants
php artisan config:cache
php artisan route:cache
php artisan view:cache
sudo supervisorctl restart erp-worker:*

# Frontend
cd /var/www/erp-front
git pull origin experimentation
npm install
npm run build
pm2 restart erp-front
```

---

## Sauvegardes

En mode SaaS, sauvegarder :

```bash
# Base master
mysqldump -u root master_erp_api > backup_master_$(date +%Y%m%d).sql

# Toutes les bases tenant
for db in $(mysql -u root -e "SHOW DATABASES LIKE 'erp_tenant_%'" -s --skip-column-names); do
    mysqldump -u root "$db" > "backup_${db}_$(date +%Y%m%d).sql"
done

# Fichiers uploades
tar -czf backup_storage_$(date +%Y%m%d).tar.gz /var/www/erp-api/storage/app
```

Automatiser via cron quotidien.
