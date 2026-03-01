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
