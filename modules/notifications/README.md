# Module Notifications

## Description
Description du module Notifications.

## Installation
Le module est automatiquement chargé via le ServiceProvider.

## Structure
```
notifications/
├── src/
│   ├── App/
│   │   ├── Http/
│   │   │   ├── Controllers/
│   │   │   ├── Interfaces/
│   │   │   ├── Middleware/
│   │   │   ├── Request/
│   │   │   └── Services/
│   │   └── Models/
│   ├── database/
│   │   ├── factories/
│   │   ├── migrations/
│   │   └── seeders/
│   ├── routes/
│   │   └── api.php
│   └── NotificationsServiceProvider.php
└── vendor/
```

## Routes
Les routes sont définies dans `src/routes/api.php` avec le préfixe `/api/v1/notificationss`.

## Développement
1. Créez vos contrôleurs dans `src/App/Http/Controllers/`
2. Créez vos modèles dans `src/App/Models/`
3. Définissez vos routes dans `src/routes/api.php`
4. Créez vos migrations dans `src/database/migrations/`

---

## Pourquoi il n’y a plus de route SSE `/notifications/stream`

L’endpoint **GET /api/v1/notifications/stream** (Server-Sent Events) a été retiré car il **bloquait** les autres requêtes API.

### Cause du blocage

1. **Un worker PHP = une requête à la fois**  
   Avec PHP-FPM (ou Apache), chaque requête HTTP utilise un worker jusqu’à ce qu’elle se termine. La route SSE :
   - renvoyait un flux ouvert **5 minutes** ;
   - exécutait une boucle `while` avec `sleep(30)` donc le script restait actif tout ce temps ;
   - tant que la connexion était ouverte, **le worker restait occupé** et ne pouvait pas traiter d’autres requêtes.

2. **Saturation des workers**  
   Avec peu de workers (ex. `pm.max_children = 5`), un ou deux onglets avec le stream ouvert = un ou deux workers bloqués 5 min. Les autres appels (POST proposition, GET lead, etc.) attendent un worker libre → timeouts ou réponses très lentes.

3. **Coût au démarrage**  
   Au début du stream on appelait `generateDailyNotifications()` (CRM, activités, relances, DB). Si c’est lent, la première réponse SSE tarde et le navigateur peut timeout.

### Conséquences observées

- « La requête a expiré » sur Enregistrer comme brouillon / proposition.
- Affichage des leads ou d’autres pages très lent.
- Workbox / front qui voient des requêtes sans réponse car le serveur était saturé.

### Si vous voulez réintroduire du temps réel plus tard

- Ne pas garder une connexion HTTP ouverte 5 min dans un worker PHP.
- Privilégier : **polling** (GET `/notifications/count` toutes les X secondes), ou **WebSockets** (Pusher, Laravel Reverb, etc.) avec un processus dédié, ou un **worker asynchrone** (queue) qui pousse les événements sans bloquer les workers web.
