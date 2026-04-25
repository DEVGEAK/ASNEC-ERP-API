# Guide de Déploiement — ASNEC ERP

> Pour les détails techniques (architecture, DNS, erreurs fréquentes) → voir `README_DEPLOIEMENT.md`

---

## PARTIE 1 — Première installation

### Étape 1 — Prérequis serveur

```bash
# Vérifier PHP 8.2+ et les extensions requises
php -v
php -r "echo extension_loaded('gmp') ? 'GMP OK' : 'GMP MANQUANT';"

# Vérifier MySQL 8.0+
mysql --version

# Vérifier Node.js
node --version
```

---

### Étape 2 — Créer la base de données master

```sql
CREATE DATABASE master_demo_bdd CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Puis créer l'utilisateur MySQL et lui accorder les droits :

```sql
CREATE USER 'user_demo_erp'@'localhost' IDENTIFIED BY 'pwd_demo_erp';
GRANT CREATE ON *.* TO 'user_demo_erp'@'localhost';
GRANT CREATE USER ON *.* TO 'user_demo_erp'@'localhost';
GRANT ALL PRIVILEGES ON `master_demo_bdd`.* TO 'user_demo_erp'@'localhost';
GRANT ALL PRIVILEGES ON `erp_tenant_demo%`.* TO 'user_demo_erp'@'localhost';
GRANT GRANT OPTION ON `erp_tenant_demo%`.* TO 'user_demo_erp'@'localhost';
FLUSH PRIVILEGES;
```

---

### Étape 3 — Configurer le DNS wildcard

Dans ton panneau DNS, créer un enregistrement A wildcard :

```
*.asnecit.com  →  A  →  IP du serveur
```

---

### Étape 4 — Préparer le `.env`

```bash
cp .env.production .env
```

Remplir obligatoirement :

```env
APP_KEY=                    # généré à l'étape 5
DB_USERNAME=                # utilisateur MySQL
DB_PASSWORD=                # mot de passe MySQL
REVERB_APP_ID=              # généré à l'étape 5
REVERB_APP_KEY=             # généré à l'étape 5
REVERB_APP_SECRET=          # généré à l'étape 5
DNS_CPANEL_HOST=            # ex: srv123.hostinger.com
DNS_CPANEL_USERNAME=        # identifiant cPanel
```

---

### Étape 5 — Générer les clés

```bash
# Clé Laravel
php artisan key:generate

# Clés Reverb
echo "REVERB_APP_ID=$(openssl rand -hex 8)"
echo "REVERB_APP_KEY=$(openssl rand -hex 16)"
echo "REVERB_APP_SECRET=$(openssl rand -hex 16)"
```

Copier les valeurs Reverb dans le `.env`.

> ⚠️ Les clés VAPID sont déjà dans `.env.production` — ne pas les régénérer.

---

### Étape 6 — Installer les dépendances

```bash
composer install --no-dev --optimize-autoloader
php artisan storage:link
```

---

### Étape 7 — Migrations et seeders

```bash
php artisan migrate --database=master --force
php artisan db:seed --class="Database\Seeders\MasterSeeder" --database=master --force
php artisan db:seed --class="Asnec\SettingsErp\Database\Seeders\EmailConfigurationSeeder"
php artisan passport:install
```

---

### Étape 8 — Mettre en cache la config

```bash
php artisan config:cache
php artisan route:cache
php artisan event:cache
```

---

### Étape 9 — Lancer le Queue Worker

```bash
screen -S erp-worker
cd /chemin/vers/ASNEC-ERP-API
php artisan queue:work database \
  --queue=sms-urgent,sms-high,sms,sms-low,email-urgent,email-high,email,email-low,default \
  --tries=3 --timeout=60 --sleep=3
```

Détacher : **`Ctrl+A` puis `D`**

---

### Étape 10 — Lancer Reverb (WebSocket)

```bash
screen -S reverb
php artisan reverb:start --host=0.0.0.0 --port=8080
```

Détacher : **`Ctrl+A` puis `D`**

```bash
# Ouvrir le port firewall
ufw allow 8080/tcp && ufw reload
```

---

### Étape 11 — Configurer le Scheduler (crontab)

```bash
crontab -e
```

Ajouter ces deux lignes :

```cron
* * * * * cd /chemin/vers/ASNEC-ERP-API && php artisan schedule:run >> /dev/null 2>&1
@reboot screen -dmS reverb bash -c 'cd /chemin/vers/ASNEC-ERP-API && php artisan reverb:start --host=0.0.0.0 --port=8080'
* * * * * pgrep -f "reverb:start" > /dev/null || screen -dmS reverb bash -c 'cd /chemin/vers/ASNEC-ERP-API && php artisan reverb:start --host=0.0.0.0 --port=8080'
```

---

### Étape 12 — Vérification finale

```bash
# Worker actif ?
screen -ls | grep erp-worker

# Reverb actif ?
screen -ls | grep reverb

# Tâches scheduler OK ?
php artisan schedule:list

# Test complet : s'inscrire sur /register → vérifier email reçu → se connecter
```

---

## PARTIE 2 — Mise à jour

> ⚠️ Ne jamais régénérer les clés VAPID ni Reverb lors d'une mise à jour.

### Étape 1 — Passer en maintenance

```bash
php artisan down --retry=60
```

### Étape 2 — Mettre à jour le code

```bash
composer install --no-dev --optimize-autoloader
```

### Étape 3 — Vider et reconstruire le cache

```bash
php artisan config:clear
php artisan config:cache
php artisan route:cache
```

### Étape 4 — Migrations et setup

```bash
php artisan migrate --database=master --force
php artisan tenant:migrate-all --force
php artisan setup:entreprise --all --force
```

### Étape 5 — Redémarrer les processus

```bash
php artisan queue:restart
screen -S reverb -X quit
screen -dmS reverb bash -c 'cd /chemin/vers/ASNEC-ERP-API && php artisan reverb:start --host=0.0.0.0 --port=8080'
```

### Étape 6 — Remettre en ligne

```bash
php artisan up
```

### Étape 7 — Vérification

```bash
screen -ls
php artisan schedule:list
php artisan queue:failed
```
