# 🌱 Guide de Génération des Données de Test CRM

Ce guide vous explique comment générer rapidement des données de test pour le module CRM de votre application ERP.

---

## 📋 Méthodes disponibles

### 1️⃣ Scripts Batch (Windows - Recommandé)

#### 🔄 Réinitialisation complète (Suppression + Création)
Double-cliquez sur le fichier ou exécutez dans le terminal :
```bash
seed-crm.bat
```
**✨ Ce que fait ce script :**
- ❌ Vide toutes les tables CRM existantes
- ✅ Génère de nouvelles données de test
- 📊 Affiche les statistiques finales
- ⚠️ **ATTENTION** : Toutes les données CRM seront perdues !

#### ➕ Ajout de données (Sans suppression)
Double-cliquez sur le fichier ou exécutez dans le terminal :
```bash
seed-crm-add.bat
```
**✨ Ce que fait ce script :**
- ✅ Ajoute de nouvelles données de test
- 💾 Conserve les données existantes
- ⚠️ Peut causer des doublons si les mêmes données existent déjà

---

### 2️⃣ Commandes Artisan (Multi-plateforme)

#### Windows (PowerShell/CMD)
```bash
# Réinitialisation complète
php artisan crm:seed --fresh

# Ajout de données
php artisan crm:seed
```

#### Linux/Mac
```bash
# Réinitialisation complète
php artisan crm:seed --fresh

# Ajout de données
php artisan crm:seed
```

---

## 📊 Données générées

### Tables de référence (Nomenclatures)
| Table | Nombre | Exemples |
|-------|--------|----------|
| **source_leads** | 10 | Site Web, Réseaux Sociaux, SEO, Google Ads... |
| **secteur_activites_tiers** | 12 | Technologies IT, Santé, Finance, Commerce... |
| **type_activites_tiers** | 8 | Appel téléphonique, Réunion, Email, Visite... |
| **type_relance_tiers** | 4 | Commerciale, Devis, Paiement, Renouvellement |
| **type_note_tiers** | 4 | Générale, Suivi, Importante, Compte-rendu |
| **objet_relances** | 5 | Suivi devis, Prise de nouvelles, Présentation... |
| **pays** | 5 | France, Belgique, Suisse, Canada, Luxembourg |
| **villes** | 9 | Paris, Lyon, Marseille, Bruxelles, Genève... |

### Données CRM principales
| Table | Nombre | Description |
|-------|--------|-------------|
| **leads** | 50 | Prospects avec informations complètes (nom, email, entreprise, score...) |
| **leads_agents** | ~100 | Assignations de 1 à 3 agents par lead |
| **notes** | ~40 | Notes de suivi pour les leads (20 leads ont 1-3 notes chacun) |
| **suivi_relances_tiers** | ~20 | Relances planifiées/réalisées (15 leads ont 1-2 relances) |
| **activite_crm** | ~25 | Activités commerciales (15 leads ont 1-3 activités) |
| **lead_contacts** | ~30 | Contacts associés aux leads (20 leads ont 1-2 contacts) |
| **historique_leads** | ~40 | Historique des actions (10 leads ont 3-5 entrées) |

---

## 🎯 Caractéristiques des données

### Leads générés
- **États variés** : NOUVEAU, QUALIFIE, PROPOSITION, GAGNE, PERDU, STANDBY
- **Niveaux d'intérêt** : FAIBLE, MOYEN, ELEVE
- **Tailles d'entreprise** : TPE, PME, ETI, GE
- **Scores de qualification** : Entre 0 et 100
- **Dates réalistes** : Créés dans les 60 derniers jours
- **Contacts complets** : Email, téléphone, fonction

### Notes et activités
- **Titres variés** : "Premier contact établi", "Intérêt confirmé", etc.
- **Contenus réalistes** : Descriptions de suivi commercial
- **Dates cohérentes** : Dans les 30 derniers jours

### Relances
- **Priorités** : BASSE, NORMALE, HAUTE, URGENTE
- **Statuts** : PLANIFIE, REALISE, REPORTE, ANNULE
- **Canaux** : TEL, EMAIL, SMS, COURRIER, VISITE
- **Dates planifiées** : Entre -10 et +20 jours

---

## ⚙️ Prérequis

### 1. Migrations à jour
Avant de lancer le seeder, assurez-vous que toutes les migrations sont appliquées :
```bash
php artisan migrate
```

### 2. Utilisateurs agents
Le seeder utilise les utilisateurs qui ont un `agent_id` pour les assignations.
Si aucun agent n'existe, les assignations seront ignorées.

---

## 🛠️ Dépannage

### ❌ Erreur "Duplicate entry"
**Cause** : Les données existent déjà.
**Solution** : Utilisez `seed-crm.bat` (réinitialisation complète) au lieu de `seed-crm-add.bat`

### ⚠️ "Aucun agent trouvé"
**Cause** : Aucun utilisateur avec `agent_id` dans la base.
**Solution** : 
1. Créez des utilisateurs agents via l'interface
2. Ou modifiez le seeder pour utiliser d'autres utilisateurs

### 🔴 Erreurs de clé étrangère
**Cause** : Ordre d'exécution des migrations incorrect.
**Solution** :
```bash
php artisan migrate:fresh
php artisan migrate
php artisan crm:seed --fresh
```

### 💾 Données incomplètes
**Cause** : Problème dans l'exécution du seeder.
**Solution** :
1. Vérifiez les logs Laravel : `storage/logs/laravel.log`
2. Relancez avec réinitialisation : `seed-crm.bat`

---

## 📂 Structure des fichiers

```
ASNEC-ERP-API/
├── seed-crm.bat                              # Script réinitialisation (Windows)
├── seed-crm-add.bat                          # Script ajout (Windows)
├── CRM-SEEDING-GUIDE.md                      # Ce fichier
└── modules/crm/src/
    ├── App/Console/Commands/
    │   └── SeedCrmCommand.php                # Commande Artisan
    └── database/seeders/
        ├── CrmSeeder.php                     # Seeder principal
        └── README.md                         # Documentation technique
```

---

## 🎓 Exemples d'utilisation

### Première installation
```bash
# 1. Appliquer les migrations
php artisan migrate

# 2. Générer les données
.\seed-crm.bat
```

### Développement quotidien
```bash
# Réinitialisation rapide
.\seed-crm.bat
```

### Test avec données existantes
```bash
# Ajouter plus de données
.\seed-crm-add.bat
```

### Production (⚠️ Ne jamais faire !)
```bash
# ❌ NE JAMAIS utiliser ces seeders en production !
# Ils sont uniquement pour le développement et les tests
```

---

## 💡 Personnalisation

Pour modifier les données générées, éditez le fichier :
`modules/crm/src/database/seeders/CrmSeeder.php`

Vous pouvez personnaliser :
- Les noms et entreprises
- Les quantités générées
- Les plages de dates
- Les valeurs par défaut

---

## 📞 Support

Pour toute question ou problème :
1. Consultez les logs : `storage/logs/laravel.log`
2. Vérifiez la documentation : `modules/crm/src/database/seeders/README.md`
3. Contactez l'équipe de développement

---

## ✅ Checklist de vérification

Après avoir exécuté le seeder, vérifiez :
- [ ] 50 leads dans la liste des leads
- [ ] Les leads ont des sources et secteurs d'activité
- [ ] Certains leads ont des notes
- [ ] Certains leads ont des relances
- [ ] Certains leads ont des activités
- [ ] Certains leads ont des contacts
- [ ] L'historique s'affiche correctement
- [ ] Les statistiques se mettent à jour
- [ ] Les graphiques affichent des données

---

**✨ Bon développement avec vos données de test CRM ! 🚀**

