# Messagerie temps réel — Laravel Reverb + WebSockets

## Vue d'ensemble

Ce document décrit l'implémentation complète du système de messagerie temps réel de l'ERP ASNEC, basée sur **Laravel Reverb** (WebSocket) côté backend et **Laravel Echo + pusher-js** côté frontend Nuxt 3.

---

## Canaux WebSocket

| Canal | Type | Rôle |
|---|---|---|
| `private-user.{userId}` | Private | Canal personnel : reçoit les nouveaux messages, réponses, confirmations de lecture |
| `private-thread.{messageId}` | Private | Canal par fil : reçoit l'indicateur de frappe d'un fil spécifique |
| `presence-messagerie` | Presence | Canal de présence : liste qui est connecté sur la page messagerie |

---

## Events broadcastés (Backend → Frontend)

| Event | Classe | Déclenché par | Canal cible | Payload |
|---|---|---|---|---|
| Nouveau message | `MessageRecu` | `MessageService::sendMessage()` | `private-user.{destId}` × destinataire | id, sujet, expéditeur, priorité, created_at |
| Nouvelle réponse | `MessageReponseRecue` | `MessageService::reply()` | `private-user.{userId}` × participants | corps, expéditeur, message_id, created_at |
| Message lu | `MessageLu` | `MessageService::markAsRead()` | `private-user.{expediteurId}` | message_id, lu_par_id |
| Indicateur de frappe | `UtilisateurFrappe` | `MessageController::frappe()` | `private-thread.{messageId}` | user_id, nom (éphémère) |

> Tous les events implémentent `ShouldBroadcastNow` (pas de queue, diffusion immédiate).

---

## Architecture Backend

```
modules/messagerie/src/
├── Events/
│   ├── MessageRecu.php
│   ├── MessageReponseRecue.php
│   ├── MessageLu.php
│   └── UtilisateurFrappe.php
├── App/
│   ├── Controllers/
│   │   ├── MessageController.php       ← +frappe()
│   │   └── PushSubscriptionController.php  ← NOUVEAU
│   └── Services/
│       ├── MessageService.php          ← +broadcast dans sendMessage/reply/markAsRead
│       └── PushNotificationService.php ← NOUVEAU
└── database/migrations/
    └── ..._create_push_subscriptions_table.php  ← NOUVEAU
```

### Routes ajoutées
```
# Dans routes/channels.php
Broadcast::channel('user.{userId}', ...)       → private, auth par user ID
Broadcast::channel('thread.{messageId}', ...)  → private, auth si participant
Broadcast::channel('presence-messagerie', ...)  → presence, retourne infos user

# Dans routes/api.php (racine)
POST /broadcasting/auth    → middleware: auth:api + check.token.expiration

# Dans modules/messagerie/routes/api.php
POST /api/v1/messages/{id}/frappe    → MessageController@frappe

# Nouveaux (push)
POST   /api/v1/push/subscribe   → PushSubscriptionController@store
DELETE /api/v1/push/subscribe   → PushSubscriptionController@destroy
```

### Table `push_subscriptions`
```
id
user_id        (FK → users)
endpoint       (URL du service push)
p256dh_key     (clé publique du client)
auth_key       (secret HMAC)
created_at
updated_at
```

### Variables .env (Backend)
```env
BROADCAST_CONNECTION=reverb          # déjà configuré
REVERB_APP_ID=...                    # déjà configuré
REVERB_APP_KEY=...                   # déjà configuré
REVERB_APP_SECRET=...                # déjà configuré
REVERB_HOST=localhost                # déjà configuré
REVERB_PORT=8080                     # déjà configuré
REVERB_SCHEME=http                   # déjà configuré

# À ajouter
VAPID_PUBLIC_KEY=...
VAPID_PRIVATE_KEY=...
```

> Générer les clés VAPID : `php artisan webpush:vapid`

---

## Architecture Frontend

```
ASNEC-ERP-BACKOFFICE/
├── app/
│   ├── base/
│   │   └── plugins/
│   │       └── echo.client.ts                    ← NOUVEAU
│   └── messagerie/
│       ├── composables/
│       │   └── useMessagerieSocket.ts             ← NOUVEAU
│       ├── plugins/
│       │   └── push-notifications.client.ts       ← NOUVEAU
│       ├── stores/
│       │   └── messagerie.ts                      ← MODIFIÉ (+onlineUserIds, +typingByMessage, +handlers)
│       └── pages/messages/
│           └── index.vue                          ← MODIFIÉ (connect/disconnect/pastilles/frappe)
├── public/
│   └── sw-push.js                                 ← NOUVEAU (service worker push)
└── nuxt.config.ts                                  ← MODIFIÉ (+runtimeConfig Reverb + VAPID)
```

### Dépendances à installer
```bash
pnpm add laravel-echo pusher-js
```

### Variables .env (Frontend)
```env
# Déjà présentes
VITE_REVERB_APP_KEY=...
VITE_REVERB_HOST=...
VITE_REVERB_PORT=...
VITE_REVERB_SCHEME=...

# À ajouter
VITE_VAPID_PUBLIC_KEY=...
```

### Plugin Echo (`app/base/plugins/echo.client.ts`)
- Initialise `Echo` en mode `reverb` (protocole Pusher)
- Configure `authEndpoint: '/broadcasting/auth'` avec header `Authorization: Bearer {token}`
- Expose `$echo` globalement via `nuxtApp.provide('echo', echo)`
- Suit le pattern de `app-notifications.client.ts` (watch token, connect/disconnect)

### Composable `useMessagerieSocket`
```
connect(userId)       → rejoindre private-user.{userId} + presence-messagerie
disconnect()          → quitter tous les canaux
joinThread(msgId)     → rejoindre private-thread.{msgId}
leaveThread(msgId)    → quitter private-thread.{msgId}
sendTyping(msgId)     → POST /messages/{id}/frappe (debounced 500ms)
```
Callbacks exposés : `onMessageRecu`, `onReponseRecue`, `onMessageLu`, `onFrappe`, `onUserOnline`, `onUserOffline`

### State ajouté au store messagerie
```typescript
onlineUserIds:   ref<Set<number>>(new Set())
typingByMessage: ref<Record<number, { userId: number, nom: string }[]>>({})
```

### Comportement page `messages/index.vue`
- `onMounted` → `connect(authStore.user.id)`
- `onUnmounted` → `disconnect()`
- Watch `selectedMessage` → `joinThread` / `leaveThread`
- Pastille verte sur avatar si `onlineUserIds.has(msg.senderId)`
- Bandeau "X est en train d'écrire..." si `typingByMessage[selectedMessage.id]?.length > 0`
- Zone réponse → `sendTyping()` à chaque frappe (debounced)

---

## Notifications Push (PWA)

### Flux complet
```
1. Utilisateur autorise les notifications navigateur
2. Frontend subscribe via pushManager.subscribe() avec VAPID public key
3. Frontend envoie la subscription au backend (POST /push/subscribe)
4. Backend stocke dans push_subscriptions
5. Quand un message est envoyé → PushNotificationService::sendToUser()
6. Service worker (sw-push.js) reçoit l'événement `push`
7. Affiche la notification système (même onglet fermé)
8. Clic sur la notification → ouvre l'app sur le bon fil
```

### Comportement en ligne vs hors ligne
| Situation | Ce qui se passe |
|---|---|
| Utilisateur sur la page messagerie | WebSocket → message apparaît instantanément |
| Utilisateur ailleurs dans l'app | WebSocket + badge mis à jour + notification push système |
| Onglet en arrière-plan | Notification push système |
| Navigateur/onglet fermé | Notification push système (si SW actif) |

---

## Ordre d'implémentation

```
1.  Backend  → routes/channels.php + route broadcasting/auth
2.  Backend  → 4 Events (MessageRecu, MessageReponseRecue, MessageLu, UtilisateurFrappe)
3.  Backend  → MessageService (brancher les broadcasts)
4.  Backend  → Endpoint frappe + PushSubscriptionController + PushNotificationService + migration
5.  Frontend → pnpm add laravel-echo pusher-js
6.  Frontend → nuxt.config.ts (runtimeConfig)
7.  Frontend → Plugin Echo (app/base/plugins/echo.client.ts)
8.  Frontend → Composable useMessagerieSocket
9.  Frontend → Store messagerie (state + handlers)
10. Frontend → Plugin push notifications + sw-push.js
11. Frontend → Page messages/index.vue
```

---

## Mise en service (à faire une seule fois)

```bash
# 1. Installer le package Web Push (backend)
cd ASNEC-ERP-API
composer require minishlink/web-push

# 2. Générer les clés VAPID
php artisan webpush:vapid
# → copier VAPID_PUBLIC_KEY et VAPID_PRIVATE_KEY dans .env (backend)
# → copier VITE_VAPID_PUBLIC_KEY dans .env (frontend)

# 3. Migrer la base de données
php artisan migrate

# 4. Installer les dépendances frontend
cd ../ASNEC-ERP-BACKOFFICE
pnpm add laravel-echo pusher-js
```

---

## Vérification end-to-end

```bash
# Démarrer le serveur Reverb
php artisan reverb:start

# Démarrer l'API Laravel
php artisan serve

# Démarrer le frontend Nuxt
pnpm dev
```

| Test | Attendu |
|---|---|
| 2 comptes connectés sur /messages | Pastilles vertes visibles |
| Envoyer un message | Apparaît instantanément + badge incrémenté |
| Répondre dans un fil | Réponse ajoutée en temps réel |
| Marquer comme lu | Statut mis à jour côté expéditeur |
| Taper dans la réponse | "X est en train d'écrire..." visible |
| Onglet en arrière-plan | Notification push système reçue |
| Onglet fermé | Notification push système reçue (SW actif) |
