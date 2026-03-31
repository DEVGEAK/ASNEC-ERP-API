#!/usr/bin/env bash
# =============================================================================
# ASNEC ERP API — Script de déploiement
# Compatible : Ubuntu 22.04 / Debian 12 — Nginx — PHP 8.2+ — MySQL 8.0+
#
# Usage :
#   Première installation  →  bash deploy.sh --install
#   Mise à jour            →  bash deploy.sh --update
#   Nouveau tenant         →  bash deploy.sh --tenant=slug --tenant-name="Nom Client"
# =============================================================================

set -euo pipefail

# -----------------------------------------------------------------------------
# Configuration — adapter à l'environnement cible
# -----------------------------------------------------------------------------
APP_DIR="/var/www/erp-api"          # Répertoire de l'application
APP_USER="www-data"                  # Utilisateur du serveur web
PHP="php8.2"                         # Binaire PHP
COMPOSER="/usr/local/bin/composer"   # Binaire Composer

# Couleurs
RED='\033[0;31m'; GREEN='\033[0;32m'; YELLOW='\033[1;33m'; NC='\033[0m'
info()    { echo -e "${GREEN}[INFO]${NC} $1"; }
warn()    { echo -e "${YELLOW}[WARN]${NC} $1"; }
error()   { echo -e "${RED}[ERROR]${NC} $1"; exit 1; }
section() { echo -e "\n${GREEN}=== $1 ===${NC}"; }

# Analyse des arguments
MODE="update"
TENANT_SLUG=""
TENANT_NAME=""

for arg in "$@"; do
    case $arg in
        --install)        MODE="install" ;;
        --update)         MODE="update"  ;;
        --tenant=*)       TENANT_SLUG="${arg#*=}" ;;
        --tenant-name=*)  TENANT_NAME="${arg#*=}" ;;
    esac
done

if [[ -n "$TENANT_SLUG" && -z "$TENANT_NAME" ]]; then
    error "Option --tenant-name=\"Nom Client\" requise avec --tenant"
fi

# =============================================================================
# VÉRIFICATION DES PRÉREQUIS
# =============================================================================
check_prerequisites() {
    section "Vérification des prérequis"

    # PHP
    if ! command -v "$PHP" &>/dev/null; then
        error "PHP 8.2 non trouvé. Installer : apt install php8.2 php8.2-{fpm,mysql,mbstring,xml,curl,zip,bcmath,intl,gd}"
    fi
    PHP_VERSION=$("$PHP" -r "echo PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION;")
    info "PHP $PHP_VERSION détecté"

    # Extensions PHP requises
    REQUIRED_EXT=("pdo_mysql" "mbstring" "xml" "curl" "zip" "bcmath" "intl" "gd" "pcntl" "sockets")
    for ext in "${REQUIRED_EXT[@]}"; do
        "$PHP" -m | grep -q "^$ext$" || error "Extension PHP manquante : $ext"
    done
    info "Toutes les extensions PHP sont présentes"

    # Composer
    command -v "$COMPOSER" &>/dev/null || error "Composer non trouvé. Installer : https://getcomposer.org"
    info "Composer $(${COMPOSER} --version --no-ansi | head -1) détecté"

    # MySQL
    command -v mysql &>/dev/null || error "Client MySQL non trouvé"

    # Supervisor
    command -v supervisorctl &>/dev/null || warn "Supervisor non trouvé — queue worker et Reverb ne démarreront pas automatiquement"
}

# =============================================================================
# PREMIÈRE INSTALLATION
# =============================================================================
do_install() {
    section "Première installation"

    [[ -d "$APP_DIR" ]] || mkdir -p "$APP_DIR"
    [[ -f "$APP_DIR/.env" ]] || error ".env non trouvé dans $APP_DIR. Copier et configurer .env.production avant de lancer --install"

    cd "$APP_DIR"

    # Dépendances
    section "Installation des dépendances Composer (--no-dev)"
    "$COMPOSER" install --no-dev --optimize-autoloader --no-interaction

    # Clé d'application
    section "Génération de la clé d'application"
    [[ -z $(grep "^APP_KEY=base64:" .env 2>/dev/null || true) ]] && \
        "$PHP" artisan key:generate --force
    info "Clé d'application configurée"

    # Lien storage
    section "Lien symbolique storage"
    "$PHP" artisan storage:link --force

    # Permissions
    section "Permissions"
    chown -R "$APP_USER":"$APP_USER" "$APP_DIR"
    chmod -R 755 "$APP_DIR"
    chmod -R 775 "$APP_DIR/storage" "$APP_DIR/bootstrap/cache"

    # --- Master DB : migrations système ---
    section "Migration master DB (tenants, jobs, cache, sessions...)"
    "$PHP" artisan migrate --database=master --force
    info "Master DB migrée"

    # --- Passport ---
    section "Laravel Passport"
    "$PHP" artisan passport:install --force
    info "Clés Passport générées"

    # Caches de production
    section "Optimisations de production"
    "$PHP" artisan config:cache
    "$PHP" artisan route:cache
    "$PHP" artisan event:cache

    # Supervisor
    install_supervisor_configs
    configure_cron

    info "Installation terminée. Configurer Nginx (voir section NGINX en bas de ce script)."
    info "Provisionner le premier tenant : bash deploy.sh --tenant=clienta --tenant-name=\"Client A SARL\""
}

# =============================================================================
# MISE À JOUR
# =============================================================================
do_update() {
    section "Mise à jour de l'application"
    cd "$APP_DIR"

    [[ -f ".env" ]] || error ".env non trouvé dans $APP_DIR"

    # Mode maintenance
    "$PHP" artisan down --retry=60
    info "Mode maintenance activé"

    # Dépendances
    section "Mise à jour des dépendances"
    "$COMPOSER" install --no-dev --optimize-autoloader --no-interaction

    # Migrations master DB
    section "Migrations master DB"
    "$PHP" artisan migrate --database=master --force
    info "Master DB mise à jour"

    # Migrations tous les tenants actifs
    section "Migrations tenants actifs"
    "$PHP" artisan tenant:migrate-all --force
    info "Tenants migrés"

    # Vider les caches avant de les reconstruire
    "$PHP" artisan optimize:clear

    # Reconstruire les caches
    section "Reconstruction des caches de production"
    "$PHP" artisan config:cache
    "$PHP" artisan route:cache
    "$PHP" artisan event:cache

    # Redémarrer les workers
    section "Redémarrage des workers"
    if command -v supervisorctl &>/dev/null; then
        supervisorctl restart erp-worker:*
        supervisorctl restart erp-reverb
        info "Workers redémarrés via Supervisor"
    else
        "$PHP" artisan queue:restart
        warn "Supervisor absent — redémarrer Reverb manuellement"
    fi

    # Quitter le mode maintenance
    "$PHP" artisan up
    info "Mise à jour terminée — application en ligne"
}

# =============================================================================
# PROVISIONING D'UN NOUVEAU TENANT
# =============================================================================
do_tenant() {
    section "Provisioning tenant : $TENANT_SLUG"
    cd "$APP_DIR"

    "$PHP" artisan tenant:setup "$TENANT_SLUG" \
        --name="$TENANT_NAME" \
        --force

    info "Tenant '$TENANT_SLUG' provisionné avec succès"
    info "DB créée : erp_tenant_${TENANT_SLUG}"
    warn "Configurer le wildcard DNS : *.erp.com → ce serveur"
}

# =============================================================================
# SUPERVISOR — Queue workers + Reverb
# =============================================================================
install_supervisor_configs() {
    section "Configuration Supervisor"

    SUPERVISOR_DIR="/etc/supervisor/conf.d"
    [[ -d "$SUPERVISOR_DIR" ]] || { warn "Supervisor absent, configs ignorées"; return; }

    # Queue worker — queues nommées pour les SMS/emails/campagnes
    cat > "$SUPERVISOR_DIR/erp-worker.conf" << EOF
[program:erp-worker]
process_name=%(program_name)s_%(process_num)02d
command=$PHP $APP_DIR/artisan queue:work database --sleep=3 --tries=3 --max-time=3600 --queue=default,sms-urgent,sms-high,sms,sms-low,scheduled,campaigns
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=$APP_USER
numprocs=3
redirect_stderr=true
stdout_logfile=$APP_DIR/storage/logs/worker.log
stdout_logfile_maxbytes=50MB
stdout_logfile_backups=5
stopwaitsecs=3600
EOF

    # Reverb WebSocket server
    cat > "$SUPERVISOR_DIR/erp-reverb.conf" << EOF
[program:erp-reverb]
command=$PHP $APP_DIR/artisan reverb:start --host=0.0.0.0 --port=8080
autostart=true
autorestart=true
user=$APP_USER
redirect_stderr=true
stdout_logfile=$APP_DIR/storage/logs/reverb.log
stdout_logfile_maxbytes=20MB
stdout_logfile_backups=3
EOF

    supervisorctl reread
    supervisorctl update
    supervisorctl start erp-worker:* || true
    supervisorctl start erp-reverb   || true

    info "Supervisor configuré — workers et Reverb démarrés"
}

# =============================================================================
# CRON — Scheduler Laravel
# =============================================================================
configure_cron() {
    section "Configuration du scheduler (cron)"

    CRON_JOB="* * * * * $APP_USER $PHP $APP_DIR/artisan schedule:run >> $APP_DIR/storage/logs/scheduler.log 2>&1"
    CRON_FILE="/etc/cron.d/erp-scheduler"

    echo "$CRON_JOB" > "$CRON_FILE"
    chmod 644 "$CRON_FILE"

    info "Cron configuré : $CRON_FILE"
    info "Commandes planifiées : communication:process-scheduled (toutes les minutes)"
}

# =============================================================================
# POINT D'ENTRÉE
# =============================================================================
check_prerequisites

if [[ -n "$TENANT_SLUG" ]]; then
    do_tenant
elif [[ "$MODE" == "install" ]]; then
    do_install
else
    do_update
fi

echo ""
info "Script terminé avec succès."

# =============================================================================
# CONFIGURATION NGINX (copier dans /etc/nginx/sites-available/erp-api)
# =============================================================================
# server {
#     listen 80;
#     server_name *.erp.com;                     # wildcard DNS
#     root /var/www/erp-api/public;
#     index index.php;
#
#     # Logs par sous-domaine optionnellement
#     access_log /var/log/nginx/erp-api-access.log;
#     error_log  /var/log/nginx/erp-api-error.log;
#
#     location / {
#         try_files $uri $uri/ /index.php?$query_string;
#     }
#
#     location ~ \.php$ {
#         fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
#         fastcgi_index index.php;
#         fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
#         include fastcgi_params;
#         fastcgi_read_timeout 300;
#     }
#
#     # WebSocket Reverb — proxy vers le port 8080
#     location /app/ {
#         proxy_pass http://127.0.0.1:8080;
#         proxy_http_version 1.1;
#         proxy_set_header Upgrade $http_upgrade;
#         proxy_set_header Connection "upgrade";
#         proxy_set_header Host $host;
#         proxy_set_header X-Real-IP $remote_addr;
#         proxy_cache_bypass $http_upgrade;
#     }
#
#     location ~ /\.ht { deny all; }
# }
#
# Pour HTTPS (Let's Encrypt) :
#   certbot --nginx -d "*.erp.com" --server https://acme-v02.api.letsencrypt.org/directory
