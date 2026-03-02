# Documentation Base ERP — Index

**Projet :** ASNEC ERP API
**Dossier :** `documentation_base_erp/`

Ce fichier recense chaque document, son rôle dans le projet et les fonctionnalités qui s'appuient dessus.
Commencer ici avant de plonger dans un fichier spécifique.

---

## Vue d'ensemble

```
documentation_base_erp/
├── INDEX.md                   ← ce fichier
├── SystemeNotifications.md    ← socle commun de notification multi-canal
├── GuideRappelsModule.md      ← guide pour ajouter des rappels dans un nouveau module
├── TachesPlannifieesCRM.md    ← implémentation concrète CRM (activités + relances)
├── ErpConfigurations.md       ← table de paramétrage du scheduler (settings_erp)
└── DocumentUploadService.md   ← service d'upload de fichiers réutilisable
```

---

## Fichiers

### SystemeNotifications.md
**Importance : Fondamentale — socle partagé par toute l'application**

Documente le système de notifications multi-canal (in-app, email, SMS) disponible pour tous les modules.
C'est la brique de base sur laquelle s'appuient les rappels automatiques.

Fonctionnalités qui l'utilisent :
- Rappels CRM (activités, relances) → `crm:envoyer-rappels`
- Rappels RDV → `rdv:send-reminders`, `rdv:send-day-reminders`
- Tout futur module qui appelle `NotificationService::envoyer()`
- Endpoint SSE temps réel de la cloche de notification dans le backoffice

---

### GuideRappelsModule.md
**Importance : Référence technique — à lire avant d'implémenter des rappels dans un nouveau module**

Guide pas-à-pas pour ajouter un système de rappels automatiques (J et J-N) dans n'importe quel module.
Couvre la migration, le service, la commande Artisan et l'enregistrement dans le ServiceProvider.

Fonctionnalités qui l'utilisent :
- Sert de modèle pour tout nouveau module nécessitant un scheduler de rappels
- Référencé par `TachesPlannifieesCRM.md` comme exemple concret d'implémentation

---

### TachesPlannifieesCRM.md
**Importance : Opérationnelle — documentation de la tâche planifiée CRM en production**

Documente le scheduler CRM complet : flux d'exécution, modèles concernés, configuration dynamique,
flags anti-doublon, destinataires et commandes de monitoring.

Fonctionnalités qui l'utilisent :
- `crm:envoyer-rappels` — rappels automatiques activités (`activite_crm`) et relances (`suivi_relances_tiers`)
- `CrmServiceProvider` — scheduling dynamique piloté par `settings_emails_configurations`
- `RappelCrmService` — logique de filtrage (`statut = 'PLANIFIE'` uniquement) et envoi
- Contacts externes : `contact_tiers` (email + téléphone) et `lead_contacts` (email + téléphone)

---

### ErpConfigurations.md
**Importance : Transversale — pilote le comportement des schedulers sans modifier le code**

Documente la table `settings_emails_configurations` (module `settings_erp`) : structure, lecture depuis un
ServiceProvider ou un Service, ajout de nouveaux tags, tableau des tags existants.

Fonctionnalités qui l'utilisent :
- `CrmServiceProvider` — lit `valeur` (heure d'envoi) pour planifier `crm:envoyer-rappels` dynamiquement
- `RappelCrmService` — lit `jour_rappel` pour calculer la date cible des rappels (J-1, J-2…)
- Tout futur scheduler qui veut une heure ou un délai configurable sans déploiement

---

### DocumentUploadService.md
**Importance : Utilitaire — service réutilisable d'upload de fichiers**

Documente `DocumentUploadService` : formats acceptés (PDF, Word, images…), stockage, méthodes
`upload()`, `uploadMultiple()` et `delete()`, gestion des erreurs.

Fonctionnalités qui l'utilisent :
- Module CRM — upload de documents liés aux leads, tiers, opportunités
- Tout contrôleur qui accepte des pièces jointes (`lead_id`, `tiers_id`, `opportunite_id` en contexte)

---

## Dépendances entre documents

```
ErpConfigurations
      │
      ▼ configure l'heure et le délai de
TachesPlannifieesCRM
      │
      ▼ s'appuie sur
SystemeNotifications
      │
      ▼ documenté par
GuideRappelsModule  ← modèle à suivre pour tout nouveau module
```

`DocumentUploadService` est indépendant des autres.
