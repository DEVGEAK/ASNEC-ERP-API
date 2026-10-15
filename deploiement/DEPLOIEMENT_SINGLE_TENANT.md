# Deploiement Single-Tenant (Entreprise dediee)

Mode mono-entreprise : une seule base de donnees, pas de provisioning tenant.
Ideal pour un client qui veut son propre serveur dedie.

---

## Pre-requis

- PHP >= 8.2 avec extensions : pdo_mysql, mbstring, openssl, tokenizer, xml, ctype, json, bcmath
- Composer 2.x
- MySQL 8.x ou MariaDB 10.6+
- Node.js >= 18 + npm (pour le frontend)
- Serveur web : Nginx ou Apache
- (Optionnel) Redis, Supervisor (queues), Certbot (SSL)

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

## 3. Backend — Base de donnees

Creer UNE seule base MySQL :

```sql
CREATE DATABASE erp_entreprise CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'erp_user'@'localhost' IDENTIFIED BY 'mot_de_passe_fort';
GRANT ALL PRIVILEGES ON erp_entreprise.* TO 'erp_user'@'localhost';
FLUSH PRIVILEGES;
```

---

## 4. Backend — Configuration .env

```env
APP_NAME="ERP Entreprise"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://api.votre-domaine.com
FRONTEND_URL=https://votre-domaine.com

# --- Mode Single-Tenant ---
TENANT_MODE=single

# --- Base de donnees (une seule) ---
DB_CONNECTION=master
DB_HOST=127.0.0.1
DB_PORT=3306
DB_MASTER_DATABASE=erp_entreprise
DB_DATABASE=erp_entreprise
DB_USERNAME=erp_user
DB_PASSWORD=mot_de_passe_fort

# --- Passport sur la meme DB ---
PASSPORT_CONNECTION=master

# --- Queue / Cache ---
DB_QUEUE_CONNECTION=master
QUEUE_CONNECTION=database
CACHE_STORE=database
SESSION_DRIVER=database

# --- Email ---
MAIL_MAILER=smtp
MAIL_HOST=smtp.votre-provider.com
MAIL_PORT=587
MAIL_USERNAME=no-reply@votre-domaine.com
MAIL_PASSWORD=xxx
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=no-reply@votre-domaine.com
MAIL_FROM_NAME="${APP_NAME}"

# --- WebSocket (Reverb) ---
BROADCAST_CONNECTION=reverb
REVERB_APP_ID=xxx
REVERB_APP_KEY=xxx
REVERB_APP_SECRET=xxx
REVERB_HOST=0.0.0.0
REVERB_PORT=8080
REVERB_SCHEME=https

# --- DNS (desactive en single) ---
DNS_PROVIDER=none

# --- Logs ---
LOG_CHANNEL=daily
LOG_LEVEL=warning
LOG_DAILY_DAYS=14
```

---

## 5. Backend — Initialisation (commande unique)

```bash
php artisan setup:single-tenant
```

Cette commande execute dans l'ordre :
1. Toutes les migrations (tables de tous les modules dans la meme DB)
2. Installation Passport (cles RSA + clients OAuth)
3. Seeders de reference (roles, permissions, comptabilite, referentiels...)
4. Creation utilisateur admin (email + mot de passe demandes interactivement)

Mot de passe par defaut si rien saisi : `12345678`

---

## 6. Backend — Optimisation production

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan storage:link
```

---

## 7. Backend — Queues (Supervisor)

Creer `/etc/supervisor/conf.d/erp-worker.conf` :

```ini
[program:erp-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/erp-api/artisan queue:work database --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/erp-api/storage/logs/worker.log
stopwaitsecs=3600
```

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start erp-worker:*
```

---

## 8. Backend — WebSocket Reverb (Supervisor)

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

## 9. Frontend — Installation et build

```bash
cd /var/www/erp-front
npm install
```

Creer `.env` :

```env
NUXT_PUBLIC_BASE_URL=https://api.votre-domaine.com/api/v1/
NUXT_PUBLIC_TENANT_MODE=single

VITE_REVERB_APP_KEY=xxx
VITE_REVERB_HOST=votre-domaine.com
VITE_REVERB_PORT=8080
VITE_REVERB_SCHEME=https
```

Build :

```bash
npm run build
```

---

## 10. Frontend — Lancer avec PM2

```bash
npm install -g pm2
cd /var/www/erp-front
pm2 start .output/server/index.mjs --name erp-front
pm2 save
pm2 startup
```

---

## 11. Nginx — Configuration

### API (backend)

```nginx
server {
    listen 443 ssl http2;
    server_name api.votre-domaine.com;

    root /var/www/erp-api/public;
    index index.php;

    ssl_certificate     /etc/letsencrypt/live/api.votre-domaine.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/api.votre-domaine.com/privkey.pem;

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

### Frontend

```nginx
server {
    listen 443 ssl http2;
    server_name votre-domaine.com;

    ssl_certificate     /etc/letsencrypt/live/votre-domaine.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/votre-domaine.com/privkey.pem;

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
# Ajouter dans le bloc server du frontend ou dans un bloc dedie
location /app {
    proxy_pass http://127.0.0.1:8080;
    proxy_http_version 1.1;
    proxy_set_header Upgrade $http_upgrade;
    proxy_set_header Connection "upgrade";
    proxy_set_header Host $host;
}
```

---

## 12. SSL (Let's Encrypt)

```bash
sudo apt install certbot python3-certbot-nginx
sudo certbot --nginx -d votre-domaine.com -d api.votre-domaine.com
```

---

## 13. Permissions fichiers

```bash
cd /var/www/erp-api
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache
```

---

## 14. Cron Laravel (Scheduler)

```bash
crontab -e
```

Ajouter :

```
* * * * * cd /var/www/erp-api && php artisan schedule:run >> /dev/null 2>&1
```

---

## 15. Verification post-deploiement

```bash
# Backend
cd /var/www/erp-api
php artisan about
php artisan config:show database   # verifier DB_MASTER_DATABASE
php artisan queue:monitor database  # verifier que les workers tournent

# Frontend
curl -s https://votre-domaine.com | head -20   # page d'auth

# Login test
curl -s -X POST https://api.votre-domaine.com/api/v1/authentification/web \
  -H "Content-Type: application/json" \
  -d '{"username":"admin@erp.local","password":"12345678"}'
```

---

## Mise a jour

```bash
# Backend
cd /var/www/erp-api
git pull origin experimentation
composer install --no-dev --optimize-autoloader
php artisan migrate --force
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

## Rollback

Pour revenir en mode multi-tenant, changer dans `.env` :

```env
TENANT_MODE=multi
PASSPORT_CONNECTION=tenant
```

Puis `php artisan config:cache`.
