# Documentation du fichier `.env` — ASNEC ERP API

> Référence complète de toutes les variables d'environnement du projet.
> Copier `.env.example` et compléter les valeurs sensibles avant de démarrer.

---

## Table des matières

1. [Application](#1-application)
2. [Logs](#2-logs)
3. [Base de données (multi-tenant)](#3-base-de-données--architecture-multi-tenant)
4. [Session](#4-session)
5. [Queue & Cache](#5-queue--cache)
6. [Redis](#6-redis)
7. [Email](#7-email)
8. [SMS — Wirepick](#8-sms--wirepick)
9. [WebSocket — Reverb](#9-websocket--reverb)
10. [Notifications Push — VAPID](#10-notifications-push--vapid)
11. [Intelligence artificielle — OpenAI](#11-intelligence-artificielle--openai)
12. [DNS Automation](#12-dns-automation)
13. [Divers](#13-divers)
14. [Différences Local / Production](#14-différences-local--production)

---

## 1. Application

| Variable | Valeur locale | Description |
|---|---|---|
| `APP_NAME` | `"ASNEC ERP"` | Nom de l'application, réutilisé dans les emails (`MAIL_FROM_NAME`) |
| `APP_ENV` | `local` | Environnement : `local`, `staging`, `production` |
| `APP_KEY` | `base64:...` | Clé de chiffrement Laravel. **Génération** : `php artisan key:generate`. Ne jamais la partager ni la versionner. |
| `APP_DEBUG` | `true` | Affiche les stack traces dans les réponses. **Toujours `false` en production.** |
| `APP_TIMEZONE` | `UTC` | Fuseau horaire PHP. Garder `UTC` ; la conversion d'affichage est gérée côté frontend. |
| `APP_URL` | `http://localhost` | URL de base de l'API. En prod : `https://api.asnecit.com` |
| `FRONTEND_URL` | `http://localhost:3000` | URL du backoffice Nuxt. Utilisée pour les liens dans les emails et la politique CORS. |
| `APP_LOCALE` | `en` | Langue par défaut des messages de validation Laravel |
| `APP_FALLBACK_LOCALE` | `en` | Langue de repli |
| `APP_FAKER_LOCALE` | `en_US` | Locale utilisée par les seeders Faker |
| `APP_MAINTENANCE_DRIVER` | `file` | Stockage du mode maintenance : `file` ou `cache` |
| `BCRYPT_ROUNDS` | `12` | Coût du hachage bcrypt. 12 est le minimum recommandé en production. |

---

## 2. Logs

| Variable | Valeur locale | Description |
|---|---|---|
| `LOG_CHANNEL` | `daily` | Canal principal : `daily` (rotation par jour), `stack`, `single`, `stderr` |
| `LOG_STACK` | `daily` | Canaux empilés quand `LOG_CHANNEL=stack` |
| `LOG_DEPRECATIONS_CHANNEL` | `null` | Canal pour les alertes de deprecation PHP/Laravel (désactivé) |
| `LOG_LEVEL` | `debug` | Niveau minimum loggué : `debug` en local, `warning` ou `error` en prod |
| `LOG_DAILY_DAYS` | `14` | Nombre de fichiers journaliers conservés avant rotation |

> **Convention projet** : zéro `Log::info()/debug()` dans les controllers/services. Seuls `Log::error()` (catch blocks) et `Log::warning()` (validation) sont autorisés. Voir `MEMORY.md`.

---

## 3. Base de données — Architecture multi-tenant

L'API utilise une connexion `master` (DB centrale) et crée dynamiquement des connexions par tenant.

| Variable | Valeur locale | Description |
|---|---|---|
| `DB_CONNECTION` | `master` | Connexion par défaut. **Ne pas changer.** Définie dans `config/database.php`. |
| `DB_HOST` | `127.0.0.1` | Hôte MySQL |
| `DB_PORT` | `3306` | Port MySQL |
| `DB_MASTER_DATABASE` | `erp_api` | Base de données centrale : tables `tenants`, `jobs`, `failed_jobs`, `cache` |
| `DB_DATABASE` | `erp_api` | Identique à `DB_MASTER_DATABASE` en général. Peut différer lors d'une migration depuis une DB existante. |
| `DB_USERNAME` | `root` | Utilisateur MySQL master |
| `DB_PASSWORD` | *(vide)* | Mot de passe MySQL master. **Obligatoire en production.** |
| `DB_QUEUE_CONNECTION` | `master` | Ancre la queue sur la DB master. **Obligatoire**, sinon les jobs partent sur la DB tenant courante. |
| `PASSPORT_CONNECTION` | `tenant` | Laravel Passport stocke ses tokens dans la DB tenant active |
| `DB_TENANT_DB_PREFIX` | `erp_tenant_` | Préfixe des bases de données tenant : `erp_tenant_{slug}` |
| `DB_TENANT_USER_PREFIX` | `user_tenant_` | Préfixe des utilisateurs MySQL tenant : `user_tenant_{slug}` |

**Exemple de nommage pour le tenant `clienta` :**
- DB : `erp_tenant_clienta`
- User MySQL : `user_tenant_clienta`

---

## 4. Session

| Variable | Valeur locale | Description |
|---|---|---|
| `SESSION_DRIVER` | `database` | Stockage des sessions : `database`, `file`, `redis`, `cookie` |
| `SESSION_LIFETIME` | `120` | Durée de vie de la session en minutes |
| `SESSION_ENCRYPT` | `false` | Chiffrement du contenu de session. Activer en prod si données sensibles. |
| `SESSION_PATH` | `/` | Chemin du cookie de session |
| `SESSION_DOMAIN` | `null` | Domaine du cookie. En prod : `.asnecit.com` pour partage sous-domaines. |

---

## 5. Queue & Cache

| Variable | Valeur locale | Description |
|---|---|---|
| `QUEUE_CONNECTION` | `database` | Driver de file d'attente : `database`, `redis`, `sync` (tests) |
| `CACHE_STORE` | `database` | Driver de cache : `database`, `redis`, `file`, `array` |
| `CACHE_PREFIX` | *(vide)* | Préfixe des clés de cache (utile si plusieurs apps partagent la même DB) |
| `FILESYSTEM_DISK` | `local` | Disque de stockage par défaut : `local`, `public`, `s3` |

> En production, passer `QUEUE_CONNECTION` et `CACHE_STORE` à `redis` pour les performances.

---

## 6. Redis

Redis est optionnel en local (non utilisé par défaut).

| Variable | Valeur locale | Description |
|---|---|---|
| `REDIS_CLIENT` | `phpredis` | Client PHP : `phpredis` (extension C, plus rapide) ou `predis` (pure PHP) |
| `REDIS_HOST` | `127.0.0.1` | Hôte Redis |
| `REDIS_PASSWORD` | `null` | Mot de passe Redis |
| `REDIS_PORT` | `6379` | Port Redis |

---

## 7. Email

### 7.1 Mailer Laravel (fallback)

| Variable | Valeur locale | Description |
|---|---|---|
| `MAIL_MAILER` | `log` | Driver email : `log` (dev, écrit dans `storage/logs`), `smtp`, `brevo` |
| `MAIL_HOST` | `127.0.0.1` | Hôte SMTP (inutilisé si `MAIL_MAILER=log`) |
| `MAIL_PORT` | `2525` | Port SMTP |
| `MAIL_USERNAME` | `null` | Identifiant SMTP |
| `MAIL_PASSWORD` | `null` | Mot de passe SMTP |
| `MAIL_ENCRYPTION` | `null` | Chiffrement : `tls`, `ssl`, ou `null` |
| `MAIL_FROM_ADDRESS` | `no-reply@asnecit.com` | Adresse expéditeur par défaut |
| `MAIL_FROM_NAME` | `${APP_NAME}` | Nom expéditeur (interpolation automatique) |

### 7.2 Brevo (Sendinblue) — emails transactionnels

| Variable | Valeur locale | Description |
|---|---|---|
| `BREVO_ENABLED` | `true` | Active/désactive Brevo. Mettre `false` en local pour écrire dans les logs. |
| `BREVO_API_KEY` | `xkeysib-...` | Clé API Brevo. **Sensible — ne pas versionner.** |
| `BREVO_FROM_ADDRESS` | `no-reply@asnecit.com` | Adresse expéditeur Brevo |
| `BREVO_FROM_NAME` | `"ASNEC ERP"` | Nom expéditeur Brevo |
| `BREVO_REPLY_TO` | `contact@asnecit.com` | Adresse de réponse |

---

## 8. SMS — Wirepick

| Variable | Valeur locale | Description |
|---|---|---|
| `SMS_DEFAULT_PROVIDER` | `wirepick` | Provider SMS actif |
| `WIREPICK_CLIENT` | `Prosper` | Identifiant client Wirepick. **Sensible.** |
| `WIREPICK_PASSWORD` | `...` | Mot de passe Wirepick. **Sensible — ne pas versionner.** |
| `WIREPICK_SENDER_ID` | `ASNEC-IT` | Nom affiché comme expéditeur SMS (max 11 caractères) |
| `SMS_QUEUE_CONNECTION` | `database` | Queue utilisée pour les SMS |
| `SMS_URGENT_WORKERS` | `3` | Nombre de workers pour les SMS urgents |
| `SMS_NORMAL_WORKERS` | `2` | Nombre de workers pour les SMS normaux |
| `SMS_LOW_WORKERS` | `1` | Nombre de workers pour les SMS basse priorité |

---

## 9. WebSocket — Reverb

Laravel Reverb est le serveur WebSocket natif. Il alimente le broadcasting temps réel (Pinia stores, notifications).

| Variable | Valeur locale | Description |
|---|---|---|
| `BROADCAST_CONNECTION` | `reverb` | Driver de broadcast : `reverb`, `pusher`, `null` |
| `REVERB_APP_ID` | `946207` | Identifiant de l'application Reverb. **Sensible.** |
| `REVERB_APP_KEY` | `srcusu1g...` | Clé publique Reverb. **Sensible.** |
| `REVERB_APP_SECRET` | `nfk9pxpr...` | Secret Reverb. **Ne jamais exposer.** |
| `REVERB_HOST` | `localhost` | Hôte du serveur Reverb. En prod : `ws.asnecit.com` |
| `REVERB_PORT` | `8080` | Port d'écoute Reverb |
| `REVERB_SCHEME` | `http` | Protocole : `http` en local, `https` en prod |

### Variables VITE (injectées dans le frontend Nuxt via l'API)

| Variable | Description |
|---|---|
| `VITE_REVERB_APP_KEY` | Reprend `${REVERB_APP_KEY}` — exposée au client |
| `VITE_REVERB_HOST` | Reprend `${REVERB_HOST}` |
| `VITE_REVERB_PORT` | Reprend `${REVERB_PORT}` |
| `VITE_REVERB_SCHEME` | Reprend `${REVERB_SCHEME}` |

> **Génération des clés** : `openssl rand -hex 8` (ID) / `openssl rand -hex 16` (key/secret)

---

## 10. Notifications Push — VAPID

Les clés VAPID (Voluntary Application Server Identification) sont nécessaires pour les notifications push navigateur (Web Push API).

| Variable | Description |
|---|---|
| `VAPID_PUBLIC_KEY` | Clé publique VAPID. Partagée avec le frontend. |
| `VAPID_PRIVATE_KEY` | Clé privée VAPID. **Ne jamais exposer ni regenerer apres le deploiement initial.** |
| `VITE_VAPID_PUBLIC_KEY` | Reprend `VAPID_PUBLIC_KEY` pour injection Nuxt |

> **CRITIQUE** : Regenerer les cles VAPID invalide toutes les souscriptions push existantes. Generer une seule fois, stocker de maniere securisee.

---

## 11. Intelligence artificielle — OpenAI

| Variable | Valeur locale | Description |
|---|---|---|
| `OPENAI_API_KEY` | `sk-svcacct-...` | Clé API OpenAI. **Très sensible — facturation à l'usage. Ne jamais versionner.** |

---

## 12. DNS Automation

Le système provisionne automatiquement les sous-domaines tenant lors de l'inscription (`ProvisionTenantJob`).

| Variable | Valeur locale | Description |
|---|---|---|
| `DNS_PROVIDER` | `none` | Provider actif : `none` (local/dev), `cpanel`, `cloudflare` |
| `DNS_ZONE` | `asnecit.com` | Zone DNS racine |

### cPanel

| Variable | Description |
|---|---|
| `DNS_CPANEL_HOST` | Hôte de l'API cPanel (ex: `ngpr0839.odns.fr`) |
| `DNS_CPANEL_USERNAME` | Identifiant cPanel |
| `DNS_CPANEL_API_TOKEN` | Token API cPanel. **Sensible.** |

### Cloudflare

| Variable | Description |
|---|---|
| `DNS_CLOUDFLARE_API_TOKEN` | Token API Cloudflare (scope : Zone / DNS / Edit) |
| `DNS_CLOUDFLARE_ZONE_ID` | ID de la zone Cloudflare pour `asnecit.com` |

> **En local** : toujours `DNS_PROVIDER=none`. La creation DNS est ignoree, le tenant est accessible via le header `X-Tenant`.

---

## 13. Divers

| Variable | Valeur locale | Description |
|---|---|---|
| `QRCODE_FORMAT` | `png` | Format de sortie des QR codes generés : `png`, `svg` |
| `VITE_APP_NAME` | `${APP_NAME}` | Nom de l'app injecté pour Vite |
| `AWS_ACCESS_KEY_ID` | *(vide)* | Credentials AWS S3 (non utilisé actuellement) |
| `AWS_SECRET_ACCESS_KEY` | *(vide)* | Secret AWS |
| `AWS_DEFAULT_REGION` | `us-east-1` | Region AWS |
| `AWS_BUCKET` | *(vide)* | Nom du bucket S3 |
| `AWS_USE_PATH_STYLE_ENDPOINT` | `false` | Style d'URL S3 : `true` pour MinIO/S3-compatible |

---

## 14. Différences Local / Production

| Parametre | Local | Production |
|---|---|---|
| `APP_ENV` | `local` | `production` |
| `APP_DEBUG` | `true` | `false` |
| `APP_URL` | `http://localhost` | `https://api.asnecit.com` |
| `FRONTEND_URL` | `http://localhost:3000` | `https://erp.asnecit.com` |
| `LOG_LEVEL` | `debug` | `warning` |
| `DB_USERNAME` | `root` | `user_demo_erp` (demo) |
| `DB_MASTER_DATABASE` | `erp_api` | `master_demo_bdd` (demo) |
| `MAIL_MAILER` | `log` | `brevo` (ou `smtp`) |
| `BREVO_ENABLED` | `true` | `true` |
| `DNS_PROVIDER` | `none` | `cpanel` ou `cloudflare` |
| `REVERB_HOST` | `localhost` | domaine public WS |
| `REVERB_SCHEME` | `http` | `https` |
| `QUEUE_CONNECTION` | `database` | `redis` (recommande) |
| `CACHE_STORE` | `database` | `redis` (recommande) |
| `SESSION_DOMAIN` | `null` | `.asnecit.com` |

---

## Bonnes pratiques

- **Ne jamais commiter `.env`** — il est dans `.gitignore`. Seul `.env.example` est versionné (sans valeurs sensibles).
- **Rotation des secrets** : `APP_KEY`, `REVERB_APP_SECRET`, `VAPID_PRIVATE_KEY` ne doivent pas changer apres le deploiement initial (invalidation des sessions/souscriptions).
- **`APP_KEY`** : generer avec `php artisan key:generate`. Une seule cle par environnement.
- **Variables AWS** : laisser vides si le stockage S3 n'est pas active (`FILESYSTEM_DISK=local`).
- **`PASSPORT_CONNECTION=tenant`** : obligatoire pour que les tokens OAuth soient stockes dans la DB du bon tenant.
