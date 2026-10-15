# Module Tickets

## Description
Description du module Tickets.

## Structure
```
tickets/
└── src/
    ├── App/
    │   ├── Http/
    │   │   ├── Controllers/
    │   │   ├── Request/
    │   │   └── Resources/
    │   ├── Interfaces/
    │   ├── Models/
    │   └── Services/
    ├── database/
    │   ├── factories/
    │   ├── migrations/
    │   └── seeders/
    │       └── TicketsSeeder.php  ← agrégateur
    ├── routes/
    │   └── api.php
    └── TicketsServiceProvider.php
```

## Routes
Préfixe : `/api/v1/tickets/`
Middleware : `cors`, `auth:api`, `check.token.expiration`

## Développement
1. Créer le modèle dans `src/App/Models/`
2. Créer l'interface dans `src/App/Interfaces/`
3. Créer le service dans `src/App/Services/` (implémente l'interface)
4. Créer les FormRequests dans `src/App/Http/Request/`
5. Créer le controller dans `src/App/Http/Controllers/`
6. Créer les resources dans `src/App/Http/Resources/`
7. Déclarer le binding Interface→Service dans le ServiceProvider
8. Définir les routes dans `src/routes/api.php`
9. Créer les migrations dans `src/database/migrations/`

## Seeders
Appeler `TicketsSeeder` depuis `DatabaseSeeder`.
Ajouter les seeders individuels dans `TicketsSeeder::run()` uniquement.