# Tâches Planifiées CRM — Activités & Relances

**Module :** `modules/crm`
**Implémenté le :** 2026-02-26
**Référence config :** `documentation_base_erp/ErpConfigurations.md`
**Référence notifications :** `documentation_base_erp/SystemeNotifications.md`

---

## Vue d'ensemble

Le module CRM dispose d'un scheduler automatique qui envoie des rappels aux utilisateurs internes
pour leurs **activités planifiées** et leurs **relances planifiées** à venir.

Les rappels sont envoyés en deux temps :
- **J** — le jour même de l'échéance
- **J-N** — N jours avant l'échéance (configurable via `settings_emails_configurations`)

> Seuls les enregistrements avec `statut = 'PLANIFIE'` sont traités.
> Les statuts `EN_COURS`, `TERMINE`, `ANNULE` sont ignorés.

---

## Modèles concernés

### ActiviteCrm
**Table :** `activite_crm`
**Fichier :** `modules/crm/src/App/Models/ActiviteCrm.php`

Champs clés pour le scheduler :

| Champ | Type | Rôle |
|---|---|---|
| `statut` | enum | Filtré sur `PLANIFIE` |
| `date_echeance` | datetime | Date cible du rappel |
| `created_by` | FK users | Notifié en priorité |
| `participants` | JSON array | IDs utilisateurs également notifiés |
| `rappel_j_envoye` | boolean | Flag anti-doublon rappel J |
| `rappel_j_moins_1_envoye` | boolean | Flag anti-doublon rappel J-N |
| `tiers_id` / `lead_id` / `opportunite_id` | FK nullable | Détermine l'URL de redirection |

### SuiviRelanceTiers
**Table :** `suivi_relances_tiers`
**Fichier :** `modules/crm/src/App/Models/SuiviRelanceTiers.php`

Champs clés pour le scheduler :

| Champ | Type | Rôle |
|---|---|---|
| `statut` | enum | Filtré sur `PLANIFIE` |
| `date_prevue` | datetime | Date cible du rappel |
| `created_by` | FK users | Seul utilisateur notifié |
| `rappel_j_envoye` | boolean | Flag anti-doublon rappel J |
| `rappel_j_moins_1_envoye` | boolean | Flag anti-doublon rappel J-N |
| `tiers_id` / `lead_id` / `opportunite_id` | FK nullable | Détermine l'URL de redirection |

---

## Contacts liés (Tiers & Lead)

Les contacts liés aux Tiers et aux Leads sont accessibles pour les futures extensions du scheduler :

### ContactTiers
**Table :** `contact_tiers`
**Champs disponibles :** `telephone`, `email` (ajouté le 2026-02-26), `contact_principal`

### LeadContact
**Table :** `lead_contacts`
**Champs disponibles :** `email` (requis), `telephone` (nullable), `principal`

---

## Flux d'exécution

```
[Crontab toutes les 1min]
        │
        ▼
php artisan schedule:run
        │
        ▼
CrmServiceProvider::boot()
  └─ lit valeur depuis settings_emails_configurations (tag: RAPPEL_EMAIL_EVENTS)
  └─ planifie crm:envoyer-rappels à {valeur}:00
        │
        ▼
EnvoyerRappelsCrmCommand::handle()
        │
        ▼
RappelCrmService::traiterTousLesRappels()
  ├─ envoyerRappelsActivites('J')           → activités échéant aujourd'hui
  ├─ envoyerRappelsActivites('J_AVANT', N)  → activités échéant dans N jours
  ├─ envoyerRappelsRelances('J')            → relances prévues aujourd'hui
  └─ envoyerRappelsRelances('J_AVANT', N)   → relances prévues dans N jours
        │
        ▼ (pour chaque enregistrement)
NotificationService::envoyer()
  ├─ Crée notification in-app (table app_notifications)
  ├─ Dispatch SendEmailJob → email à l'utilisateur
  └─ Dispatch SendSmsJob   → SMS à l'utilisateur
        │
        ▼
Flag anti-doublon posé à true (rappel_j_envoye ou rappel_j_moins_1_envoye)
```

---

## Configuration dynamique

Le comportement du scheduler est piloté par la table `settings_emails_configurations` (tag : `RAPPEL_EMAIL_EVENTS`) :

| Paramètre | Champ DB | Valeur par défaut | Effet |
|---|---|---|---|
| Heure d'envoi | `valeur` | `10` | Le job tourne à 10h00 |
| Délai avant événement | `jour_rappel` | `1` | Rappel 1 jour avant |

**Modifier l'heure d'envoi :**
```sql
UPDATE settings_emails_configurations SET valeur = 8 WHERE tag = 'RAPPEL_EMAIL_EVENTS';
-- Prochain redémarrage du scheduler → job planifié à 08h00
```

**Modifier le délai de rappel :**
```sql
UPDATE settings_emails_configurations SET jour_rappel = 2 WHERE tag = 'RAPPEL_EMAIL_EVENTS';
-- Le service cherchera les événements 2 jours à l'avance
```

> Après un changement en base, redémarrer le scheduler pour que le nouveau `dailyAt()` soit pris en compte :
> ```bash
> php artisan schedule:list  # vérifier la nouvelle heure
> ```

---

## Destinataires des notifications

### Activités
- `created_by` (créateur de l'activité)
- Tous les IDs dans le champ JSON `participants`
- Les doublons sont éliminés automatiquement

### Relances
- `created_by` uniquement (commercial responsable de la relance)

---

## Flags anti-doublon

Chaque enregistrement traité reçoit un flag `true` après envoi.
Cela garantit qu'une relance ou activité ne génère **jamais deux rappels le même jour**,
même si la commande est relancée manuellement.

Les flags sont : `rappel_j_envoye` et `rappel_j_moins_1_envoye`.

> Ces flags ne se réinitialisent **pas** automatiquement.
> Ils sont conçus pour ne jamais re-notifier le même événement pour le même délai.

---

## URL de redirection dans la notification

La priorité de résolution de l'URL est la même pour activités et relances :

```
lead_id présent    → /crm/leads/{id}/show
opportunite_id     → /crm/opportunites/{id}/show
tiers_id           → /crm/tiers/{id}/show
aucun              → /crm
```

---

## Fichiers concernés

```
modules/crm/src/
├── CrmServiceProvider.php                          ← scheduling dynamique
├── App/
│   ├── Services/
│   │   └── RappelCrmService.php                   ← logique de rappel
│   └── Console/Commands/
│       └── EnvoyerRappelsCrmCommand.php           ← commande Artisan
```

---

## Commandes utiles

```bash
# Vérifier que la commande est enregistrée
php artisan list | grep crm

# Vérifier l'heure planifiée (lit la DB au démarrage)
php artisan schedule:list

# Simuler sans envoi
php artisan crm:envoyer-rappels --dry-run

# Lancer manuellement
php artisan crm:envoyer-rappels

# Voir les jobs en attente
php artisan queue:monitor default

# Voir les jobs échoués
php artisan queue:failed

# Relancer tous les jobs échoués
php artisan queue:retry all
```

---

## Requêtes SQL de monitoring

```sql
-- Activités planifiées avec rappel J non encore envoyé
SELECT id, titre, date_echeance, statut, rappel_j_envoye
FROM activite_crm
WHERE statut = 'PLANIFIE'
  AND rappel_j_envoye = 0
  AND DATE(date_echeance) >= CURDATE()
ORDER BY date_echeance;

-- Relances planifiées avec rappel J-1 non encore envoyé
SELECT id, date_prevue, statut, rappel_j_moins_1_envoye
FROM suivi_relances_tiers
WHERE statut = 'PLANIFIE'
  AND rappel_j_moins_1_envoye = 0
  AND DATE(date_prevue) >= CURDATE()
ORDER BY date_prevue;

-- Notifications CRM envoyées aujourd'hui
SELECT type, COUNT(*) as total, SUM(lu = 0) as non_lues
FROM app_notifications
WHERE module = 'crm'
  AND DATE(created_at) = CURDATE()
GROUP BY type;
```

---

## Checklist de mise en production

- [ ] Migration `settings_emails_configurations` exécutée
- [ ] Seeder `EmailConfigurationSeeder` exécuté (donnée `RAPPEL_EMAIL_EVENTS` présente)
- [ ] Commande visible : `php artisan list | grep crm`
- [ ] Heure correcte : `php artisan schedule:list` affiche `crm:envoyer-rappels` à `10:00`
- [ ] Test dry-run sans erreur : `php artisan crm:envoyer-rappels --dry-run`
- [ ] Crontab actif : `crontab -l` contient `php artisan schedule:run`
- [ ] Queue worker actif : `php artisan queue:work`
