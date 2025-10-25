# Module Agenda - Documentation

## Vue d'ensemble

Le module Agenda est un système complet de gestion d'événements, d'activités et de rappels, intégré au système ERP ASNEC. Il permet la synchronisation automatique des activités et relances CRM avec un calendrier centralisé.

## Architecture Backend

### Structure des fichiers

```
modules/agenda/
├── src/
│   ├── App/
│   │   ├── Models/
│   │   │   ├── EvenementAgenda.php         # Modèle principal des événements
│   │   │   └── Rappel.php                  # Modèle des rappels
│   │   ├── Traits/
│   │   │   └── HasEvenementsAgenda.php     # Trait pour relations polymorphiques
│   │   ├── Interfaces/
│   │   │   ├── IEvenementAgendaService.php # Interface service événements
│   │   │   └── IRappelService.php          # Interface service rappels
│   │   ├── Services/
│   │   │   ├── EvenementAgendaService.php  # Logique métier événements
│   │   │   └── RappelService.php           # Logique métier rappels
│   │   └── Http/
│   │       └── Controllers/
│   │           ├── EvenementAgendaController.php
│   │           └── RappelController.php
│   ├── database/
│   │   └── migrations/
│   │       ├── 2025_01_20_000001_create_evenements_agenda_table.php
│   │       └── 2025_01_20_000002_create_rappels_table.php
│   ├── routes/
│   │   └── api.php                         # Routes API du module
│   └── AgendaServiceProvider.php           # Service Provider
```

### Base de données

#### Table `evenements_agenda`

Stocke tous les événements de l'agenda avec support polymorphique pour lier à différentes sources.

**Colonnes principales :**
- `id` : Identifiant unique
- `titre` : Titre de l'événement
- `description` : Description détaillée
- `date_debut`, `date_fin` : Dates de l'événement
- `source_type`, `source_id` : Relation polymorphique vers la source
- `module_source` : Module d'origine (crm, rh, etc.)
- `type` : Type d'événement (activite, relance, reunion, rdv, etc.)
- `statut` : Statut (planifie, en_cours, termine, annule, reporte)
- `priorite` : Priorité (basse, normale, haute, urgente)
- `user_id` : Utilisateur créateur
- `participants` : Liste des participants (JSON)
- `couleur`, `icone` : Personnalisation visuelle

#### Table `rappels`

Stocke les rappels liés aux événements.

**Colonnes principales :**
- `id` : Identifiant unique
- `evenement_agenda_id` : Lien vers l'événement
- `type` : Type de rappel (email, notification, sms)
- `minutes_avant` : Délai avant l'événement
- `date_envoi_prevue` : Date d'envoi calculée
- `envoye` : Statut d'envoi
- `destinataires` : Liste des destinataires (JSON)

### API Endpoints

Base URL : `/api/v1/agenda`

#### Événements
- `GET /evenements` - Liste tous les événements (avec filtres)
- `GET /evenements/{id}` - Détails d'un événement
- `POST /evenements` - Créer un événement
- `PUT /evenements/{id}` - Mettre à jour un événement
- `DELETE /evenements/{id}` - Supprimer un événement
- `GET /evenements/month/{year}/{month}` - Événements du mois
- `GET /evenements/week/{date}` - Événements de la semaine
- `GET /evenements/day/{date}` - Événements du jour
- `PUT /evenements/{id}/move` - Déplacer un événement
- `GET /stats` - Statistiques de l'agenda

#### Rappels
- `GET /evenements/{evenementId}/rappels` - Liste des rappels d'un événement
- `POST /evenements/{evenementId}/rappels` - Créer un rappel
- `PUT /rappels/{id}` - Mettre à jour un rappel
- `DELETE /rappels/{id}` - Supprimer un rappel

## Intégration avec le module CRM

### Synchronisation automatique

Le module Agenda est automatiquement synchronisé avec les activités et relances CRM grâce aux **Observers**.

#### Observers créés
- `ActiviteCrmAgendaObserver` : Synchronise les activités CRM
- `SuiviRelanceTiersAgendaObserver` : Synchronise les relances CRM

#### Modèles intégrés
- `ActiviteCrm` : Utilise le trait `HasEvenementsAgenda`
- `SuiviRelanceTiers` : Utilise le trait `HasEvenementsAgenda`

### Fonctionnement

1. **Création** : Quand une activité ou relance CRM est créée, un événement agenda correspondant est automatiquement créé.
2. **Mise à jour** : Les modifications sont synchronisées avec l'événement agenda.
3. **Suppression** : La suppression d'une activité/relance supprime aussi l'événement agenda.

## Architecture Frontend

### Structure des fichiers

```
app/agenda/
├── types/
│   └── evenement.ts              # Types TypeScript
├── stores/
│   └── evenement.ts              # Store Pinia
├── composables/
│   └── useAgenda.ts              # Composable agenda
├── components/
│   └── CalendrierAgenda.vue      # Composant calendrier
└── pages/
    └── index.vue                 # Page principale agenda
```

### Composants

#### `CalendrierAgenda.vue`
Composant principal de visualisation du calendrier avec :
- Navigation mensuelle
- Grille calendrier 7 jours × 6 semaines
- Affichage des événements sur chaque jour
- Interactions (clic sur jour, clic sur événement)
- Indicateur d'événements supplémentaires

#### `index.vue`
Page principale de l'agenda avec :
- Statistiques (aujourd'hui, cette semaine, ce mois, planifiés)
- Filtres (type, statut, priorité)
- Calendrier interactif
- Navigation vers création/édition d'événements

### Store Pinia

Le store `evenement` fournit :
- État : `evenements`, `stats`, `loading`, `error`
- Actions : `fetchEvenements`, `createEvenement`, `updateEvenement`, `deleteEvenement`, etc.
- Support des filtres et vues temporelles (mois, semaine, jour)

### Composable

Le composable `useAgenda` fournit :
- Helpers pour couleurs et icônes par type
- Actions simplifiées avec gestion des toasts
- Formatters de dates

## Utilisation

### Backend - Créer un événement depuis un module

```php
use Asnec\Agenda\App\Models\EvenementAgenda;

// Création directe
$evenement = EvenementAgenda::create([
    'titre' => 'Réunion client',
    'date_debut' => '2025-01-25 10:00:00',
    'type' => 'reunion',
    'statut' => 'planifie',
    'priorite' => 'haute',
    'module_source' => 'crm',
    'user_id' => auth()->id(),
]);

// Via un modèle qui utilise HasEvenementsAgenda
$activite->createEvenementAgenda([
    'titre' => $activite->titre,
    'date_debut' => $activite->date_debut,
    'type' => 'activite',
    // ...
]);
```

### Frontend - Utilisation du composable

```typescript
import { useAgenda } from '~/agenda/composables/useAgenda'

const { loadEvenements, createEvenement, getCouleurType } = useAgenda()

// Charger les événements
await loadEvenements()

// Créer un événement
await createEvenement({
  titre: 'Nouvel événement',
  date_debut: '2025-01-25 10:00:00',
  type: 'reunion',
  statut: 'planifie',
  priorite: 'normale',
  module_source: 'crm',
  user_id: 1,
})

// Obtenir la couleur d'un type
const couleur = getCouleurType('activite') // #3B82F6
```

## Configuration

Le module est automatiquement chargé via le `AgendaServiceProvider` enregistré dans `bootstrap/providers.php`.

Aucune configuration supplémentaire n'est nécessaire.

## Extensibilité

### Ajouter un nouveau type d'événement

1. Ajouter le type dans les enums de la migration (optionnel)
2. Définir une couleur dans `useAgenda.ts` composable
3. Créer un observer si synchronisation automatique nécessaire

### Ajouter une nouvelle source

1. Ajouter le trait `HasEvenementsAgenda` au modèle
2. Implémenter `getModuleSource()` dans le modèle
3. Créer un observer pour la synchronisation
4. Enregistrer l'observer dans le ServiceProvider

## Tests

Pour tester le module :

```bash
# Backend
php artisan test

# Frontend
npm run test
```

## Migration et déploiement

```bash
# Exécuter les migrations
php artisan migrate

# Rollback (si nécessaire)
php artisan migrate:rollback --step=2
```

## Notes importantes

- Les événements sont soft-deleted (suppression logique)
- Les rappels sont supprimés en cascade avec leur événement
- La synchronisation CRM est automatique via les observers
- Les participants sont stockés en JSON pour flexibilité
- Support prévu pour récurrence (non implémenté)

## Prochaines évolutions possibles

1. **Récurrence** : Gestion des événements récurrents
2. **Notifications** : Système d'envoi de notifications/emails pour rappels
3. **Drag & Drop** : Déplacement visuel des événements dans le calendrier
4. **Vues multiples** : Jour, semaine, mois, agenda
5. **Partage** : Partage d'événements entre utilisateurs
6. **Intégration calendriers externes** : Google Calendar, Outlook, etc.
7. **Conflits** : Détection de conflits d'horaires
8. **Ressources** : Gestion de salles, équipements, etc.

---

**Version** : 1.0.0  
**Date** : Janvier 2025  
**Auteur** : ASNEC Development Team
