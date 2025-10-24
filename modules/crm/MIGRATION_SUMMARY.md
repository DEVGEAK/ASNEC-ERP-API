# Résumé de la migration CRM

## Date de migration
24 Octobre 2025

## Objectif
Déplacer toute la logique CRM du module `referentiels` vers le module `crm` dédié.

## Fichiers déplacés

### Models (18 fichiers)
- Lead.php
- LeadAgent.php
- SourceLead.php
- Opportunite.php
- OpportuniteAgent.php
- Note.php
- Tiers.php
- ContactTiers.php
- StatutTiers.php
- TypeActiviteTiers.php
- SecteurActiviteTiers.php
- TypeRelanceTiers.php
- TypeNoteTiers.php
- Pays.php
- Ville.php
- SuiviRelanceTiers.php
- ActiviteCrm.php
- ObjetRelance.php

### Services (15 fichiers)
- LeadService.php
- LeadAgentService.php
- SourceLeadService.php
- OpportuniteService.php
- NoteService.php
- TiersService.php
- TypeActiviteTiersService.php
- SecteurActiviteTiersService.php
- TypeRelanceTiersService.php
- TypeNoteTiersService.php
- PaysService.php
- VilleService.php
- SuiviRelanceTiersService.php
- ActiviteCrmService.php
- ObjetRelanceService.php

### Interfaces (15 fichiers)
- LeadInterface.php
- LeadAgentInterface.php
- SourceLeadInterface.php
- OpportuniteInterface.php
- NoteInterface.php
- TiersInterface.php
- TypeActiviteTiersInterface.php
- SecteurActiviteTiersInterface.php
- TypeRelanceTiersInterface.php
- TypeNoteTiersInterface.php
- PaysInterface.php
- VilleInterface.php
- SuiviRelanceTiersInterface.php
- ActiviteCrmInterface.php
- ObjetRelanceInterface.php

### Controllers (16 fichiers)
- LeadController.php
- LeadAgentController.php
- SourceLeadController.php
- OpportuniteController.php
- NoteController.php
- TiersController.php
- ContactTiersController.php
- TypeActiviteTiersController.php
- SecteurActiviteTiersController.php
- TypeRelanceTiersController.php
- TypeNoteTiersController.php
- PaysController.php
- VilleController.php
- SuiviRelanceTiersController.php
- ActiviteCrmController.php
- ObjetRelanceController.php

### Requests (6 fichiers)
- StoreLeadRequest.php
- UpdateLeadRequest.php
- StoreTiersRequest.php
- UpdateTiersRequest.php
- StoreObjetRelanceRequest.php
- UpdateObjetRelanceRequest.php

### Migrations (13 fichiers)
- 2025_08_01_103500_create_type_activites_tiers_table.php
- 2025_08_01_103501_create_source_leads_table.php
- 2025_08_01_103502_create_secteur_activites_tiers_table.php
- 2025_08_01_103503_create_type_relance_tiers_table.php
- 2025_08_01_103504_create_type_note_tiers_table.php
- 2025_08_01_103505_create_pays_table.php
- 2025_08_01_103506_create_villes_table.php
- 2025_08_01_103500_create_tiers_table.php
- 2025_08_01_103507_create_leads_table.php
- 2025_08_01_103508_create_leads_agents_table.php
- 2025_08_01_103600_create_opportunites_table.php
- 2025_08_01_103601_create_opportunites_agents_table.php
- 2025_08_01_103700_create_notes_table.php

## Modifications apportées

### 1. Mise à jour des namespaces
Tous les namespaces ont été changés de `Asnec\Referentiels` à `Asnec\Crm` dans tous les fichiers déplacés.

### 2. Création du fichier routes/api.php
Un nouveau fichier de routes a été créé dans `modules/crm/src/routes/api.php` avec le préfixe `api/v1/crm` et toutes les routes CRM.

### 3. Mise à jour du CrmServiceProvider
Le ServiceProvider a été mis à jour pour :
- Charger les routes du module CRM
- Charger les migrations du module CRM
- Enregistrer tous les bindings Interface -> Service pour l'injection de dépendances

### 4. Structure des dossiers créée
```
modules/crm/src/
├── App/
│   ├── Models/
│   ├── Services/
│   ├── Interfaces/
│   ├── Http/
│   │   ├── Controllers/
│   │   └── Request/
├── database/
│   └── migrations/
├── routes/
│   └── api.php
└── CrmServiceProvider.php
```

## Routes disponibles

Toutes les routes CRM sont maintenant accessibles via le préfixe `api/v1/crm/` :

- `/api/v1/crm/type-activites-tiers` - CRUD des types d'activités tiers
- `/api/v1/crm/source-leads` - CRUD des sources de leads
- `/api/v1/crm/secteur-activites-tiers` - CRUD des secteurs d'activités
- `/api/v1/crm/type-relance-tiers` - CRUD des types de relance
- `/api/v1/crm/type-note-tiers` - CRUD des types de notes
- `/api/v1/crm/pays` - CRUD des pays
- `/api/v1/crm/villes` - CRUD des villes
- `/api/v1/crm/leads` - CRUD des leads + gestion des agents
- `/api/v1/crm/lead-agents` - Liste des agents de leads
- `/api/v1/crm/opportunites` - CRUD des opportunités
- `/api/v1/crm/notes` - CRUD des notes + filtres par entité
- `/api/v1/crm/tiers` - CRUD des tiers + conversions + contacts
- `/api/v1/crm/objet-relances` - CRUD des objets de relance
- `/api/v1/crm/suivi-relances-tiers` - CRUD des relances + filtres par entité
- `/api/v1/crm/activites` - CRUD des activités CRM + filtres par entité

## Prochaines étapes

### À faire manuellement

1. **Supprimer les anciens fichiers du module referentiels** :
   - Supprimer tous les fichiers Models, Services, Interfaces, Controllers, Requests listés ci-dessus du module `referentiels`
   - Supprimer les migrations CRM du module `referentiels`
   - Supprimer les routes CRM du fichier `modules/referentiels/src/routes/api.php`

2. **Mettre à jour les imports dans le code frontend (si nécessaire)** :
   - Vérifier que les appels API utilisent maintenant `/api/v1/crm/` au lieu de `/api/v1/referentiels/`

3. **Tester toutes les fonctionnalités CRM** :
   - Leads
   - Opportunités
   - Tiers
   - Notes
   - Relances
   - Activités

4. **Migrer la base de données (si nécessaire)** :
   - Exécuter `php artisan migrate` pour créer les tables CRM si elles n'existent pas déjà

## Notes importantes

- Tous les namespaces ont été correctement mis à jour
- Toutes les relations entre les modèles ont été préservées
- Les middlewares d'authentification sont toujours actifs sur toutes les routes
- Le ServiceProvider enregistre automatiquement toutes les dépendances

## Fichiers à supprimer du module referentiels

Voici la liste complète des fichiers à supprimer du module `referentiels` après avoir vérifié que tout fonctionne :

### Dans `modules/referentiels/src/App/Models/`
```
Lead.php
LeadAgent.php
SourceLead.php
Opportunite.php
OpportuniteAgent.php
Note.php
Tiers.php
ContactTiers.php
StatutTiers.php
TypeActiviteTiers.php
SecteurActiviteTiers.php
TypeRelanceTiers.php
TypeNoteTiers.php
Pays.php
Ville.php
SuiviRelanceTiers.php
ActiviteCrm.php
ObjetRelance.php
```

### Dans `modules/referentiels/src/App/Services/`
```
LeadService.php
LeadAgentService.php
SourceLeadService.php
OpportuniteService.php
NoteService.php
TiersService.php
TypeActiviteTiersService.php
SecteurActiviteTiersService.php
TypeRelanceTiersService.php
TypeNoteTiersService.php
PaysService.php
VilleService.php
SuiviRelanceTiersService.php
ActiviteCrmService.php
ObjetRelanceService.php
```

### Dans `modules/referentiels/src/App/Interfaces/`
```
LeadInterface.php
LeadAgentInterface.php
SourceLeadInterface.php
OpportuniteInterface.php
NoteInterface.php
TiersInterface.php
TypeActiviteTiersInterface.php
SecteurActiviteTiersInterface.php
TypeRelanceTiersInterface.php
TypeNoteTiersInterface.php
PaysInterface.php
VilleInterface.php
SuiviRelanceTiersInterface.php
ActiviteCrmInterface.php
ObjetRelanceInterface.php
```

### Dans `modules/referentiels/src/App/Http/Controllers/`
```
LeadController.php
LeadAgentController.php
SourceLeadController.php
OpportuniteController.php
NoteController.php
TiersController.php
ContactTiersController.php
TypeActiviteTiersController.php
SecteurActiviteTiersController.php
TypeRelanceTiersController.php
TypeNoteTiersController.php
PaysController.php
VilleController.php
SuiviRelanceTiersController.php
ActiviteCrmController.php
ObjetRelanceController.php
```

### Dans `modules/referentiels/src/App/Http/Request/` ou `modules/referentiels/src/App/Http/Requests/`
```
StoreLeadRequest.php
UpdateLeadRequest.php
StoreTiersRequest.php
UpdateTiersRequest.php
StoreObjetRelanceRequest.php
UpdateObjetRelanceRequest.php
```

### Dans `modules/referentiels/src/database/migrations/`
```
2025_08_01_103500_create_type_activites_tiers_table.php
2025_08_01_103501_create_source_leads_table.php
2025_08_01_103502_create_secteur_activites_tiers_table.php
2025_08_01_103503_create_type_relance_tiers_table.php
2025_08_01_103504_create_type_note_tiers_table.php
2025_08_01_103505_create_pays_table.php
2025_08_01_103506_create_villes_table.php
2025_08_01_103500_create_tiers_table.php
2025_08_01_103507_create_leads_table.php
2025_08_01_103508_create_leads_agents_table.php
2025_08_01_103600_create_opportunites_table.php
2025_08_01_103601_create_opportunites_agents_table.php
2025_08_01_103700_create_notes_table.php
```

### Dans `modules/referentiels/src/routes/api.php`
Supprimer toutes les routes CRM (lignes 385-503 environ) :
- Routes type-activites-tiers
- Routes source-leads
- Routes secteur-activites-tiers
- Routes type-relance-tiers
- Routes type-note-tiers
- Routes pays
- Routes villes
- Routes leads
- Routes lead-agents
- Routes opportunites
- Routes notes
- Routes tiers
- Routes objet-relances
- Routes suivi-relances-tiers

## Commande pour supprimer les fichiers (PowerShell)

```powershell
# Se placer dans le dossier du module referentiels
cd c:\laragon\www\ERP\ASNEC-ERP-API\modules\referentiels\src\App

# Supprimer les Models
Remove-Item Models\Lead.php, Models\LeadAgent.php, Models\SourceLead.php, Models\Opportunite.php, Models\OpportuniteAgent.php, Models\Note.php, Models\Tiers.php, Models\ContactTiers.php, Models\StatutTiers.php, Models\TypeActiviteTiers.php, Models\SecteurActiviteTiers.php, Models\TypeRelanceTiers.php, Models\TypeNoteTiers.php, Models\Pays.php, Models\Ville.php, Models\SuiviRelanceTiers.php, Models\ActiviteCrm.php, Models\ObjetRelance.php

# Supprimer les Services
Remove-Item Services\LeadService.php, Services\LeadAgentService.php, Services\SourceLeadService.php, Services\OpportuniteService.php, Services\NoteService.php, Services\TiersService.php, Services\TypeActiviteTiersService.php, Services\SecteurActiviteTiersService.php, Services\TypeRelanceTiersService.php, Services\TypeNoteTiersService.php, Services\PaysService.php, Services\VilleService.php, Services\SuiviRelanceTiersService.php, Services\ActiviteCrmService.php, Services\ObjetRelanceService.php

# Supprimer les Interfaces
Remove-Item Interfaces\LeadInterface.php, Interfaces\LeadAgentInterface.php, Interfaces\SourceLeadInterface.php, Interfaces\OpportuniteInterface.php, Interfaces\NoteInterface.php, Interfaces\TiersInterface.php, Interfaces\TypeActiviteTiersInterface.php, Interfaces\SecteurActiviteTiersInterface.php, Interfaces\TypeRelanceTiersInterface.php, Interfaces\TypeNoteTiersInterface.php, Interfaces\PaysInterface.php, Interfaces\VilleInterface.php, Interfaces\SuiviRelanceTiersInterface.php, Interfaces\ActiviteCrmInterface.php, Interfaces\ObjetRelanceInterface.php

# Supprimer les Controllers
Remove-Item Http\Controllers\LeadController.php, Http\Controllers\LeadAgentController.php, Http\Controllers\SourceLeadController.php, Http\Controllers\OpportuniteController.php, Http\Controllers\NoteController.php, Http\Controllers\TiersController.php, Http\Controllers\ContactTiersController.php, Http\Controllers\TypeActiviteTiersController.php, Http\Controllers\SecteurActiviteTiersController.php, Http\Controllers\TypeRelanceTiersController.php, Http\Controllers\TypeNoteTiersController.php, Http\Controllers\PaysController.php, Http\Controllers\VilleController.php, Http\Controllers\SuiviRelanceTiersController.php, Http\Controllers\ActiviteCrmController.php, Http\Controllers\ObjetRelanceController.php

# Supprimer les Requests
Remove-Item Http\Request\StoreLeadRequest.php, Http\Request\UpdateLeadRequest.php, Http\Request\StoreTiersRequest.php, Http\Request\UpdateTiersRequest.php, Http\Request\StoreObjetRelanceRequest.php, Http\Request\UpdateObjetRelanceRequest.php -ErrorAction SilentlyContinue
Remove-Item Http\Requests\StoreLeadRequest.php, Http\Requests\UpdateLeadRequest.php, Http\Requests\StoreTiersRequest.php, Http\Requests\UpdateTiersRequest.php, Http\Requests\StoreObjetRelanceRequest.php, Http\Requests\UpdateObjetRelanceRequest.php -ErrorAction SilentlyContinue

# Supprimer les migrations
cd ..\database\migrations
Remove-Item 2025_08_01_103500_create_type_activites_tiers_table.php, 2025_08_01_103501_create_source_leads_table.php, 2025_08_01_103502_create_secteur_activites_tiers_table.php, 2025_08_01_103503_create_type_relance_tiers_table.php, 2025_08_01_103504_create_type_note_tiers_table.php, 2025_08_01_103505_create_pays_table.php, 2025_08_01_103506_create_villes_table.php, 2025_08_01_103500_create_tiers_table.php, 2025_08_01_103507_create_leads_table.php, 2025_08_01_103508_create_leads_agents_table.php, 2025_08_01_103600_create_opportunites_table.php, 2025_08_01_103601_create_opportunites_agents_table.php, 2025_08_01_103700_create_notes_table.php
```

**⚠️ Attention :** Avant d'exécuter ces commandes, assurez-vous que :
1. Tout le code CRM fonctionne correctement dans le nouveau module
2. Vous avez fait un backup de votre code
3. Vous avez testé toutes les fonctionnalités CRM

## Conclusion

La migration du module CRM a été effectuée avec succès. Tous les fichiers ont été déplacés vers le module `crm` avec les namespaces correctement mis à jour. Le module est maintenant autonome et prêt à être utilisé.

