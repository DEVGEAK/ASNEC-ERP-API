# Implementation des Contacts pour Leads et Opportunités

## Vue d'ensemble

Ce document décrit l'implémentation complète du système de gestion des contacts pour les leads et opportunités dans le module CRM.

## Backend (Laravel)

### 1. Migrations de Base de Données

Deux nouvelles tables ont été créées :

#### `lead_contacts`
- `id` : Identifiant unique
- `lead_id` : Référence au lead
- `nom` : Nom du contact
- `prenom` : Prénom du contact
- `email` : Email du contact (requis)
- `telephone` : Numéro de téléphone (optionnel)
- `fonction` : Fonction du contact (optionnel)
- `principal` : Indicateur de contact principal (boolean)
- `created_by`, `updated_by` : Audit
- `created_at`, `updated_at` : Timestamps

#### `opportunite_contacts`
- Structure identique à `lead_contacts` mais liée aux opportunités
- `opportunite_id` : Référence à l'opportunité

**Fichiers :**
- `2025_10_24_100001_create_lead_contacts_table.php`
- `2025_10_24_100002_create_opportunite_contacts_table.php`

### 2. Modèles Eloquent

#### LeadContact
- Relation avec `Lead` (belongsTo)
- Relation avec `User` (creator, updater)
- Méthode `setPrincipal()` pour définir un contact comme principal
- Scope `principal()` pour filtrer les contacts principaux

#### OpportuniteContact
- Structure identique à `LeadContact`
- Relation avec `Opportunite` (belongsTo)

**Fichiers :**
- `App/Models/LeadContact.php`
- `App/Models/OpportuniteContact.php`

### 3. Relations ajoutées aux modèles existants

#### Lead
```php
public function contacts()
{
    return $this->hasMany(LeadContact::class, 'lead_id');
}
```

#### Opportunite
```php
public function contacts()
{
    return $this->hasMany(OpportuniteContact::class, 'opportunite_id');
}
```

### 4. Contrôleurs

Deux contrôleurs avec les méthodes CRUD complètes :

#### LeadContactController & OpportuniteContactController

**Méthodes disponibles :**
- `index($entityId)` : Récupérer tous les contacts d'une entité
- `show($entityId, $contactId)` : Récupérer un contact spécifique
- `store(Request $request, $entityId)` : Créer un nouveau contact
- `update(Request $request, $entityId, $contactId)` : Mettre à jour un contact
- `destroy($entityId, $contactId)` : Supprimer un contact
- `setPrincipal($entityId, $contactId)` : Définir un contact comme principal
- `getPrincipal($entityId)` : Récupérer le contact principal

**Validation :**
- `nom` : requis, max 100 caractères
- `prenom` : requis, max 100 caractères
- `email` : requis, format email valide
- `telephone` : optionnel, max 20 caractères
- `fonction` : optionnel, max 100 caractères
- `principal` : optionnel, boolean

**Fichiers :**
- `App/Http/Controllers/LeadContactController.php`
- `App/Http/Controllers/OpportuniteContactController.php`

### 5. Routes API

Les routes ont été ajoutées au fichier `routes/api.php` :

#### Pour les Leads
```
GET    /api/v1/crm/leads/{leadId}/contacts
POST   /api/v1/crm/leads/{leadId}/contacts
GET    /api/v1/crm/leads/{leadId}/contacts/principal
GET    /api/v1/crm/leads/{leadId}/contacts/{contactId}
PUT    /api/v1/crm/leads/{leadId}/contacts/{contactId}
DELETE /api/v1/crm/leads/{leadId}/contacts/{contactId}
POST   /api/v1/crm/leads/{leadId}/contacts/{contactId}/set-principal
```

#### Pour les Opportunités
```
GET    /api/v1/crm/opportunites/{opportuniteId}/contacts
POST   /api/v1/crm/opportunites/{opportuniteId}/contacts
GET    /api/v1/crm/opportunites/{opportuniteId}/contacts/principal
GET    /api/v1/crm/opportunites/{opportuniteId}/contacts/{contactId}
PUT    /api/v1/crm/opportunites/{opportuniteId}/contacts/{contactId}
DELETE /api/v1/crm/opportunites/{opportuniteId}/contacts/{contactId}
POST   /api/v1/crm/opportunites/{opportuniteId}/contacts/{contactId}/set-principal
```

## Frontend (Nuxt 3)

### 1. Composable useContacts

Un composable réutilisable pour gérer les contacts des leads et opportunités.

**Fichier :** `app/crm/composables/useContacts.ts`

**Interface Contact :**
```typescript
interface Contact {
  id: number
  nom: string
  prenom: string
  email: string
  telephone?: string
  fonction?: string
  principal: boolean
  created_at?: string
  updated_at?: string
}
```

**Interface ContactPayload :**
```typescript
interface ContactPayload {
  nom: string
  prenom: string
  email: string
  telephone?: string
  fonction?: string
  principal?: boolean
}
```

**Méthodes disponibles :**
- `loadContacts(entityType, entityId)` : Charger les contacts
- `createContact(entityType, entityId, payload)` : Créer un contact
- `updateContact(entityType, entityId, contactId, payload)` : Mettre à jour
- `deleteContact(entityType, entityId, contactId)` : Supprimer
- `setPrincipal(entityType, entityId, contactId)` : Définir comme principal

**Variables réactives :**
- `contacts` : Liste des contacts
- `isLoading` : État de chargement

### 2. Composant ContactsTab

Le composant `ContactsTab.vue` a été mis à jour pour utiliser le nouveau composable.

**Props :**
```typescript
{
  entityType: 'lead' | 'opportunite'
  entityId: number
}
```

**Fonctionnalités :**
- Affichage de la liste des contacts avec badge "Principal"
- Modal de création/édition avec formulaire complet
- Validation côté client (champs requis : nom, prénom, email)
- Actions : Modifier, Supprimer
- Design compact style Odoo
- Gestion automatique du contact principal

## Migration

Pour mettre en place cette fonctionnalité :

1. **Backend :**
   ```bash
   cd ASNEC-ERP-API
   php artisan migrate
   ```

2. **Frontend :**
   - Les fichiers sont déjà en place
   - Le composable est auto-importé par Nuxt
   - Le composant `ContactsTab` peut être utilisé immédiatement

## Utilisation

### Dans une page Lead ou Opportunité

```vue
<template>
  <div>
    <!-- Autres onglets -->
    <ContactsTab 
      :entity-type="'lead'" 
      :entity-id="leadId" 
    />
  </div>
</template>
```

### Utilisation directe du composable

```typescript
import { useContacts } from '~/crm/composables/useContacts'

const { contacts, isLoading, loadContacts, createContact } = useContacts()

// Charger les contacts d'un lead
await loadContacts('lead', 123)

// Créer un nouveau contact
await createContact('lead', 123, {
  nom: 'Dupont',
  prenom: 'Jean',
  email: 'jean.dupont@example.com',
  telephone: '+242 XX XXX XXXX',
  fonction: 'Directeur',
  principal: true
})
```

## Fonctionnalités Clés

1. **Gestion du contact principal :**
   - Un seul contact peut être principal par entité
   - Lors de la définition d'un nouveau contact principal, l'ancien est automatiquement désactivé
   - Si le contact principal est supprimé, le contact le plus récent devient automatiquement principal

2. **Validation :**
   - Backend : Validation Laravel avec règles strictes
   - Frontend : Validation au niveau du formulaire (champs requis)

3. **Notifications :**
   - Toasts informatifs pour toutes les actions (succès/erreur)
   - Messages d'erreur détaillés

4. **Audit :**
   - Traçabilité avec `created_by` et `updated_by`
   - Timestamps automatiques

## Tests Recommandés

1. Créer un lead/opportunité
2. Ajouter plusieurs contacts
3. Définir un contact comme principal
4. Modifier un contact
5. Changer le contact principal
6. Supprimer un contact non-principal
7. Supprimer le contact principal (vérifier la promotion automatique)
8. Vérifier les validations (email invalide, champs requis)

## Notes Techniques

- **Architecture :** Pattern Repository/Service via composable
- **État :** Gestion réactive avec Vue 3 Composition API
- **API :** RESTful avec réponses standardisées
- **Sécurité :** Middleware d'authentification Laravel Passport
- **Performance :** Chargement à la demande, pas de cache côté client

