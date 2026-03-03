# Déploiement WebSocket — Laravel Reverb en production

## Prérequis

- Reverb installé : `composer require laravel/reverb` ✓
- `minishlink/web-push` installé : `composer require minishlink/web-push` ✓
- `laravel-echo` + `pusher-js` installés côté frontend : `pnpm add laravel-echo pusher-js` ✓
- Migration `push_subscriptions` exécutée : `php artisan migrate` ✓
- Clés VAPID générées et ajoutées dans les `.env` → voir section 0 ci-dessous

---

## 0. Générer les clés VAPID (une seule fois par serveur, jamais lors d'une mise à jour)

Les clés VAPID permettent au backend d'envoyer des notifications push navigateur.
Elles sont **propres à chaque serveur** — à ne générer qu'une fois, puis à conserver précieusement.

> ⚠️ **MISE À JOUR : ne jamais régénérer ces clés.**
> Si les clés VAPID changent, toutes les subscriptions push des utilisateurs deviennent invalides.
> Ils devront réautoriser les notifications manuellement dans leur navigateur.
> Lors d'un déploiement de mise à jour, récupérer les valeurs existantes dans le `.env` du serveur
> et les laisser inchangées.

### Pourquoi Node.js et pas PHP ?

La commande `php artisan webpush:vapid` **n'existe pas** avec `minishlink/web-push`
(elle appartient au package `laravel-notification-channels/webpush`, non utilisé ici).
OpenSSL côté PHP peut aussi échouer sur certains environnements Windows/Linux restreints.
**Node.js** est disponible sur tous les serveurs et fiable.

### Générer les clés avec Node.js

```bash
node -e "
const c = require('crypto');
const { publicKey: pub, privateKey: priv } = c.generateKeyPairSync('ec', { namedCurve: 'prime256v1' });
const p = pub.export({ type: 'spki', format: 'der' }).slice(26).toString('base64url');
const s = priv.export({ type: 'pkcs8', format: 'der' }).slice(36, 68).toString('base64url');
console.log('VAPID_PUBLIC_KEY=' + p);
console.log('VAPID_PRIVATE_KEY=' + s);
console.log('VITE_VAPID_PUBLIC_KEY=' + p);
"
```

Exemple de sortie :
```
VAPID_PUBLIC_KEY=BFxK3...longueChaine...xYz
VAPID_PRIVATE_KEY=aB1c2...longueChaine...Mn
VITE_VAPID_PUBLIC_KEY=BFxK3...longueChaine...xYz
```

> `VAPID_PUBLIC_KEY` et `VITE_VAPID_PUBLIC_KEY` ont **la même valeur** —
> la clé publique est partagée entre backend et frontend.

### Où placer les clés

**Backend — `ASNEC-ERP-API/.env`**
```env
VAPID_PUBLIC_KEY=BFxK3...          # clé publique (65 octets encodés base64url)
VAPID_PRIVATE_KEY=aB1c2...         # clé privée (32 octets encodés base64url)
```

**Frontend — `ASNEC-ERP-BACKOFFICE/.env`**
```env
VITE_VAPID_PUBLIC_KEY=BFxK3...     # même valeur que VAPID_PUBLIC_KEY
```

> ⚠️  Ne jamais exposer `VAPID_PRIVATE_KEY` côté frontend.
> La clé privée reste **uniquement** dans le `.env` du backend.

### Vérifier que la config est bien chargée (backend)

```bash
cd ASNEC-ERP-API
php artisan tinker --execute="echo config('webpush.vapid.public_key');"
# doit retourner ta clé publique (65 octets base64url, commence par 'B')
```

> ⚠️ **Piège fréquent :** Laravel met la config en cache (`php artisan config:cache`).
> Si tu modifies le `.env` sans vider le cache, l'ancienne valeur reste active.
> Le symptôme : tinker retourne l'ancienne clé malgré le `.env` modifié.
> **Toujours exécuter `php artisan config:clear` après toute modification du `.env`.**

```bash
# Si la valeur retournée ne correspond pas au .env :
php artisan config:clear
php artisan config:cache
# Puis re-vérifier :
php artisan tinker --execute="echo config('webpush.vapid.public_key');"
```

---

## 1. Variables .env à adapter pour la prod

### Backend — `ASNEC-ERP-API/.env`
```env
# Reverb — écoute sur toutes les interfaces en prod
REVERB_HOST=0.0.0.0
REVERB_PORT=8080
REVERB_SCHEME=http        # passer à https si certificat SSL

# VAPID — générer avec Node.js (voir section 0)
VAPID_PUBLIC_KEY=<généré via section 0>
VAPID_PRIVATE_KEY=<généré via section 0>
```

### Frontend — `ASNEC-ERP-BACKOFFICE/.env`
```env
# En prod : remplacer localhost par le vrai domaine ou IP du serveur
VITE_REVERB_HOST=ton-domaine.com     # ou IP publique du serveur
VITE_REVERB_PORT=8080
VITE_REVERB_SCHEME=http              # https si SSL

VITE_VAPID_PUBLIC_KEY=<même clé que VAPID_PUBLIC_KEY du backend>
```

> ⚠️  En dev, `VITE_REVERB_HOST=localhost`. En prod, mettre le vrai domaine/IP.

---

## 2. Lancer Reverb avec screen

```bash
# Se placer dans le dossier de l'API
cd /chemin/vers/ASNEC-ERP-API

# Créer une session screen dédiée à Reverb
screen -S reverb

# Démarrer Reverb
php artisan reverb:start --host=0.0.0.0 --port=8080

# Détacher la session sans la tuer : Ctrl+A puis D
```

### Commandes screen utiles

| Action | Commande |
|---|---|
| Lister les sessions actives | `screen -ls` |
| Se rattacher à Reverb | `screen -r reverb` |
| Tuer la session Reverb | `screen -S reverb -X quit` |
| Redémarrer manuellement | `screen -S reverb -X quit && screen -dmS reverb bash -c 'cd /chemin/vers/ASNEC-ERP-API && php artisan reverb:start --host=0.0.0.0 --port=8080'` |

---

## 3. Crontab — démarrage automatique et watchdog

```bash
crontab -e
```

Ajouter ces deux lignes (adapter le chemin) :

```cron
# Démarrer Reverb automatiquement au reboot du serveur
@reboot screen -dmS reverb bash -c 'cd /chemin/vers/ASNEC-ERP-API && php artisan reverb:start --host=0.0.0.0 --port=8080'

# Watchdog — vérifier toutes les minutes que Reverb tourne, redémarre si mort
* * * * * pgrep -f "reverb:start" > /dev/null || screen -dmS reverb bash -c 'cd /chemin/vers/ASNEC-ERP-API && php artisan reverb:start --host=0.0.0.0 --port=8080'
```

> Le watchdog utilise `pgrep -f "reverb:start"` pour détecter si le process est vivant.
> Si Reverb plante, il sera relancé dans la minute suivante.

---

## 4. Ouvrir le port firewall

```bash
# UFW (Ubuntu / Debian)
ufw allow 8080/tcp
ufw reload

# Firewalld (CentOS / RHEL / AlmaLinux)
firewall-cmd --permanent --add-port=8080/tcp
firewall-cmd --reload
```

Vérifier que le port est ouvert :
```bash
ss -tlnp | grep 8080
```

---

## 5. Reverse proxy Nginx (optionnel mais recommandé)

Faire passer Reverb sous le même domaine via Nginx évite d'exposer le port 8080
et permet d'utiliser HTTPS sans configuration supplémentaire dans Reverb.

### Ajouter dans le vhost Nginx de l'API

```nginx
server {
    listen 443 ssl;
    server_name ton-domaine.com;

    # ... ta config SSL et PHP-FPM existante ...

    # Reverse proxy Reverb — WebSocket
    location /app/ {
        proxy_pass          http://127.0.0.1:8080;
        proxy_http_version  1.1;
        proxy_set_header    Upgrade    $http_upgrade;
        proxy_set_header    Connection "Upgrade";
        proxy_set_header    Host       $host;
        proxy_read_timeout  60s;
    }
}
```

### Variables .env frontend si reverse proxy actif

```env
VITE_REVERB_HOST=ton-domaine.com
VITE_REVERB_PORT=443          # ou 80 si HTTP
VITE_REVERB_SCHEME=https      # ou http
```

### Modifier le plugin Echo (si reverse proxy)

Dans `ASNEC-ERP-BACKOFFICE/app/base/plugins/echo.client.ts`,
ajouter `wsPath: '/app'` dans la config Echo :

```ts
return new Echo({
    broadcaster:       'reverb',
    key:               config.public.reverbKey,
    wsHost:            config.public.reverbHost,
    wsPort:            Number(config.public.reverbPort),
    wssPort:           Number(config.public.reverbPort),
    wsPath:            '/app',    // ← ajouter cette ligne
    forceTLS:          config.public.reverbScheme === 'https',
    enabledTransports: ['ws', 'wss'],
    // ...
})
```

> Si tu n'utilises pas de reverse proxy, ne pas ajouter `wsPath`.

---

## 6. Build et déploiement frontend

```bash
cd ASNEC-ERP-BACKOFFICE

# S'assurer que le .env de prod est bien renseigné avant le build
pnpm build

# Les fichiers générés sont dans dist/ — à servir via Nginx
```

Exemple de vhost Nginx pour le frontend (SPA) :

```nginx
server {
    listen 443 ssl;
    server_name app.ton-domaine.com;

    root /chemin/vers/ASNEC-ERP-BACKOFFICE/dist;
    index index.html;

    # Toutes les routes redirigées vers index.html (SPA)
    location / {
        try_files $uri $uri/ /index.html;
    }
}
```

---

## 7. Checklist de déploiement

### Premier déploiement (une seule fois)

```
[ ] Clés VAPID générées via Node.js (section 0)
[ ] VAPID_PUBLIC_KEY + VAPID_PRIVATE_KEY ajoutées dans le .env backend
[ ] VITE_VAPID_PUBLIC_KEY ajoutée dans le .env frontend (= même valeur que VAPID_PUBLIC_KEY)
[ ] Extension GMP activée dans php.ini (extension=gmp)
[ ] pnpm install exécuté sur le serveur (installe laravel-echo + pusher-js)
[ ] Variables .env backend : REVERB_HOST=0.0.0.0, REVERB_PORT=8080
[ ] Variables .env frontend : VITE_REVERB_HOST=domaine/IP réel, VITE_REVERB_APP_KEY=<même que backend>
[ ] php artisan migrate (table push_subscriptions)
[ ] php artisan config:cache && php artisan route:cache
[ ] Port 8080 ouvert dans le firewall (ou reverse proxy Nginx configuré)
[ ] Reverb lancé dans screen : screen -S reverb
[ ] @reboot crontab ajouté
[ ] Watchdog crontab (toutes les minutes) ajouté
[ ] pnpm build exécuté
```

### Mise à jour (chaque déploiement)

> ⚠️ **Ne pas toucher aux clés VAPID ni aux clés Reverb** — les laisser telles quelles dans le `.env`.

```
[ ] php artisan migrate
[ ] php artisan config:clear  ← obligatoire si .env modifié
[ ] php artisan config:cache && php artisan route:cache
[ ] Vérifier que les clés VAPID sont toujours les bonnes :
    php artisan tinker --execute="echo config('webpush.vapid.public_key');"
[ ] Redémarrer Reverb : screen -r reverb → Ctrl+C → php artisan reverb:start --host=0.0.0.0 --port=8080
[ ] Redémarrer le queue worker : php artisan queue:restart (puis relancer dans screen)
[ ] pnpm build (frontend)
```

---

## 8. Vérifications post-déploiement

```bash
# Reverb tourne ?
screen -ls | grep reverb
pgrep -f "reverb:start"

# Port accessible ?
ss -tlnp | grep 8080

# Logs Reverb en direct
screen -r reverb
```

| Test navigateur | Attendu |
|---|---|
| Ouvrir la page `/messages` | Connexion WebSocket établie (onglet Réseau > WS) |
| 2 comptes connectés | Pastilles vertes visibles |
| Envoyer un message | Apparaît instantanément chez le destinataire |
| Taper dans la réponse | "X est en train d'écrire..." visible |
| Autoriser les notifications | Push reçu quand onglet en arrière-plan |
