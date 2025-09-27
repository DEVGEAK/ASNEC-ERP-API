# 🚀 Guide Complet des Commandes de Génération de Données

## 📋 Vue d'ensemble

Ce document présente toutes les commandes disponibles pour générer des données de test dans le système ASNEC. Ces commandes permettent de créer rapidement un environnement complet avec des données réalistes.

## 🎯 Commandes disponibles

### 1. 👥 Génération de Patients
```bash
# Commande de base
php artisan patients:generate --count=300

# Avec confirmation automatique
echo "yes" | php artisan patients:generate --count=300

# Avec batch personnalisé
php artisan patients:generate --count=500 --batch=50
```

**Options :**
- `--count=N` : Nombre de patients à générer
- `--batch=N` : Taille des lots de traitement

### 2. 🏥 Génération de Réceptions
```bash
# Commande de base
php artisan receptions:generate --count=300 --batch=100

# Avec confirmation automatique
echo "yes" | php artisan receptions:generate --count=300 --batch=100

# Génération rapide
php artisan receptions:generate --count=50
```

**Options :**
- `--count=N` : Nombre de réceptions à générer
- `--batch=N` : Taille des lots de traitement

### 3. 📅 Génération de Rendez-vous
```bash
# Commande de base (5000 par défaut)
php artisan rendezvous:generate

# Nombre personnalisé
php artisan rendezvous:generate --count=300 --batch=50

# Forcer la génération
php artisan rendezvous:generate --count=100 --force

# Avec confirmation automatique
echo "yes" | php artisan rendezvous:generate --count=1000
```

**Options :**
- `--count=N` : Nombre de rendez-vous à générer (défaut: 5000)
- `--batch=N` : Taille des lots de traitement (défaut: 100)
- `--force` : Forcer même si des données existent

### 4. 🏥 Génération de Départements
```bash
# Commande de base (30 départements)
php artisan departments:generate

# Génération personnalisée
php artisan departments:generate --departments=50

# Forcer la génération
php artisan departments:generate --departments=30 --force

# Avec confirmation automatique
echo "yes" | php artisan departments:generate --departments=40
```

**Options :**
- `--departments=N` : Nombre de départements à générer (défaut: 30)
- `--force` : Forcer même si des données existent

### 5. 🏷️ Génération de Catégories, Prestations et Tarifications
```bash
# Commande de base (20 catégories, 50 catégories-biens, 200 prestations)
php artisan categories-prestations:generate

# Génération personnalisée
php artisan categories-prestations:generate --categories=50 --categories-biens=50 --prestations=800

# Génération avec tarifications complètes (NOUVEAU!)
php artisan categories-prestations:generate --categories=30 --categories-biens=60 --prestations=400 --with-tarifications

# Forcer la génération
php artisan categories-prestations:generate --categories=20 --categories-biens=40 --prestations=200 --force

# Avec confirmation automatique et tarifications
echo "yes" | php artisan categories-prestations:generate --categories=30 --categories-biens=60 --prestations=400 --with-tarifications
```

**Options :**
- `--categories=N` : Nombre de catégories prestations (défaut: 20)
- `--categories-biens=N` : Nombre de catégories biens/services (défaut: 50)
- `--prestations=N` : Nombre de prestations (défaut: 200)
- `--with-tarifications` : **NOUVEAU!** Générer automatiquement les tarifications pour toutes les prestations
- `--force` : Forcer même si des données existent

## 🎛️ Scenarios d'utilisation

### 🧪 Setup de test (rapide)
```bash
echo "yes" | php artisan departments:generate --departments=15
echo "yes" | php artisan patients:generate --count=50
echo "yes" | php artisan categories-prestations:generate --categories=5 --categories-biens=10 --prestations=30 --with-tarifications
echo "yes" | php artisan receptions:generate --count=30
echo "yes" | php artisan rendezvous:generate --count=50
```

### 💻 Setup de développement
```bash
echo "yes" | php artisan departments:generate --departments=25
echo "yes" | php artisan patients:generate --count=200
echo "yes" | php artisan categories-prestations:generate --categories=15 --categories-biens=30 --prestations=100 --with-tarifications
echo "yes" | php artisan receptions:generate --count=100 --batch=50
echo "yes" | php artisan rendezvous:generate --count=300
```

### 🎯 Setup de démonstration
```bash
echo "yes" | php artisan departments:generate --departments=40
echo "yes" | php artisan patients:generate --count=300
echo "yes" | php artisan categories-prestations:generate --categories=20 --categories-biens=50 --prestations=200 --with-tarifications
echo "yes" | php artisan receptions:generate --count=200 --batch=50
echo "yes" | php artisan rendezvous:generate --count=500
```

### ⚡ Setup de performance (gros volume)
```bash
echo "yes" | php artisan departments:generate --departments=60
echo "yes" | php artisan patients:generate --count=1000
echo "yes" | php artisan categories-prestations:generate --categories=50 --categories-biens=100 --prestations=800 --with-tarifications
echo "yes" | php artisan receptions:generate --count=500 --batch=100
echo "yes" | php artisan rendezvous:generate --count=2000 --batch=200
```

## 🔄 Ordre de génération recommandé

### 1️⃣ Prérequis (données de base)
```bash
# S'assurer que les utilisateurs et départements existent
php artisan db:seed --class=UserSeeder
php artisan db:seed --class=DepartmentSeeder
```

### 2️⃣ Patients (obligatoire en premier)
```bash
echo "yes" | php artisan patients:generate --count=300
```

### 3️⃣ Catégories, prestations et tarifications
```bash
echo "yes" | php artisan categories-prestations:generate --categories=20 --categories-biens=50 --prestations=200 --with-tarifications
```

### 4️⃣ Réceptions (crée automatiquement des admissions)
```bash
echo "yes" | php artisan receptions:generate --count=200 --batch=50
```

### 5️⃣ Rendez-vous (peut être lié aux consultations)
```bash
echo "yes" | php artisan rendezvous:generate --count=500
```

## 📊 Données générées par commande

### Patients
- **Personnes** : Noms, dates de naissance, états civils, groupes sanguins
- **Patients** : NIP, religion, niveau d'études, contacts, professions
- **Types** : Standard, assuré, abonné, indigent
- **Assurances** : Taux de couverture, dates de validité

### Réceptions
- **Réceptions** : Dates, statuts, types d'arrivée, NEP
- **Urgences** : Motifs, provenance, état patient
- **Contacts** : Personnes de contact avec relations
- **Admissions** : Créées automatiquement pour chaque réception

### Rendez-vous
- **Planification** : Dates, heures, motifs, statuts
- **Relations** : Patients, agents, départements
- **États** : Normal/urgent, prévu/effectué/annulé/reporté
- **Rappels** : Dates de rappel pour SMS automatiques

### Départements
- **Types de départements** : DIRECTION, SERVICE, UNITE, ENTREPOT, PARTENAIRE_PRESCRIPTEUR
- **Services médicaux** : Cardiologie, Neurologie, Pédiatrie, Gynécologie, Chirurgie, etc.
- **Unités spécialisées** : Soins Intensifs, Néonatologie, Hémodialyse, Urgences, etc.
- **Services administratifs** : Direction, Admissions, Facturation, Informatique, etc.
- **Entrepôts** : Pharmacie Centrale, Matériel Médical, avec types CENTRALE/RELAIS
- **Hiérarchie** : 70% départements principaux, 30% sous-départements
- **Localisation** : Coordonnées GPS, adresses, téléphones
- **État** : Actifs/inactifs, visibles à l'accueil, en travaux

### Catégories, Prestations et Tarifications
- **Catégories prestations** : 8 types prédéfinis (consultations, examens, soins, médicaments, chirurgie, hospitalisation, rééducation, prévention)
- **Catégories biens/services** : Hiérarchie avec parent/enfant (70% principales, 30% sous-catégories)
- **Prestations** : Articles (40%) et services (60%) avec prix réalistes
- **Articles** : Médicaments, matériel médical, consommables avec gestion des stocks
- **Services** : Consultations, examens, soins, chirurgie, urgences
- **🆕 Versions de tarification** : 3 versions automatiques (STANDARD, VIP, URGENCE)
- **🆕 Tarifications** : Prix différenciés selon les versions
  - Standard : 500-15,000 FCFA
  - VIP : 10,000-50,000 FCFA
  - Urgence : 2,000-25,000 FCFA
- **🆕 Liaisons prestation-tarification** : Chaque prestation liée à ses 3 tarifications

## 🚨 Gestion des erreurs communes

### "No users found"
```bash
php artisan db:seed --class=UserSeeder
```

### "No departments found"
```bash
php artisan db:seed --class=DepartmentSeeder
```

### "Duplicate entry"
Utilisez l'option `--force` ou supprimez les données existantes :
```bash
php artisan migrate:fresh --seed
```

### "Data truncated"
Les factories ont été optimisés pour respecter les contraintes de longueur.

## 🎨 Script complet de génération

### Bash Script (Linux/Mac)
```bash
#!/bin/bash
echo "🚀 Génération complète des données ASNEC..."

echo "👥 Génération des patients..."
echo "yes" | php artisan patients:generate --count=300

echo "🏷️ Génération des catégories, prestations et tarifications..."
echo "yes" | php artisan categories-prestations:generate --categories=20 --categories-biens=50 --prestations=200 --with-tarifications

echo "🏥 Génération des réceptions..."
echo "yes" | php artisan receptions:generate --count=200 --batch=50

echo "📅 Génération des rendez-vous..."
echo "yes" | php artisan rendezvous:generate --count=500

echo "✅ Génération terminée ! Données prêtes pour utilisation."
```

### Batch Script (Windows)
```batch
@echo off
echo 🚀 Génération complète des données ASNEC...

echo 👥 Génération des patients...
echo yes | php artisan patients:generate --count=300

echo 🏷️ Génération des catégories, prestations et tarifications...
echo yes | php artisan categories-prestations:generate --categories=20 --categories-biens=50 --prestations=200 --with-tarifications

echo 🏥 Génération des réceptions...
echo yes | php artisan receptions:generate --count=200 --batch=50

echo 📅 Génération des rendez-vous...
echo yes | php artisan rendezvous:generate --count=500

echo ✅ Génération terminée ! Données prêtes pour utilisation.
pause
```

### Commandes séquentielles (une ligne)
```bash
echo "yes" | php artisan patients:generate --count=300 && echo "yes" | php artisan categories-prestations:generate --categories=20 --categories-biens=50 --prestations=200 --with-tarifications && echo "yes" | php artisan receptions:generate --count=200 --batch=50 && echo "yes" | php artisan rendezvous:generate --count=500
```

## 🔧 Optimisation des performances

### Ajustement des batchs selon la RAM
- **RAM < 4GB** : `--batch=25`
- **RAM 4-8GB** : `--batch=50`
- **RAM 8-16GB** : `--batch=100`
- **RAM > 16GB** : `--batch=200`

### Génération en arrière-plan
```bash
# Lancer en arrière-plan
nohup bash generate-all-data.sh > generation.log 2>&1 &

# Suivre les logs
tail -f generation.log
```

## 📈 Volumes recommandés par environnement

### Environnement LOCAL
```bash
# Développement quotidien
Patients: 100-300
Catégories: 10 + 20 + 100
Réceptions: 50-150
Rendez-vous: 200-500
```

### Environnement STAGING
```bash
# Tests d'intégration
Patients: 300-500
Catégories: 20 + 50 + 200
Réceptions: 200-400
Rendez-vous: 500-1000
```

### Environnement DEMO
```bash
# Présentation client
Patients: 500-800
Catégories: 30 + 60 + 300
Réceptions: 400-600
Rendez-vous: 1000-1500
```

### Tests de PERFORMANCE
```bash
# Charge élevée
Patients: 1000+
Catégories: 50 + 100 + 500+
Réceptions: 800+
Rendez-vous: 2000+
```

## 📞 Support et dépannage

### Vérification post-génération
```bash
# Compter les données générées
php artisan tinker --execute="
echo 'Patients: ' . \Asnec\Raa\App\Models\Patient::count() . PHP_EOL;
echo 'Réceptions: ' . \Asnec\Raa\App\Models\Reception::count() . PHP_EOL;
echo 'Rendez-vous: ' . \Asnec\Raa\App\Models\RendezVous::count() . PHP_EOL;
echo 'Prestations: ' . \Asnec\Referentiels\App\Models\Prestation::count() . PHP_EOL;
echo 'Articles: ' . \Asnec\Referentiels\App\Models\Article::count() . PHP_EOL;
echo 'Services: ' . \Asnec\Referentiels\App\Models\Service::count() . PHP_EOL;
echo 'Versions tarification: ' . \Asnec\Referentiels\App\Models\VersionTarification::count() . PHP_EOL;
echo 'Tarifications: ' . \Asnec\Referentiels\App\Models\Tarification::count() . PHP_EOL;
echo 'Liaisons prestation-tarification: ' . \Asnec\Raa\App\Models\PrestationTarification::count() . PHP_EOL;
"
```

### Nettoyage complet
```bash
# Supprimer toutes les données générées
php artisan migrate:fresh --seed
```

### Logs de débogage
```bash
# Voir les logs Laravel
tail -f storage/logs/laravel.log

# Voir les erreurs MySQL
tail -f /var/log/mysql/error.log
```

## 💰 NOUVEAU : Système de Tarifications Complètes

### 🎯 Vue d'ensemble des tarifications

Le système de génération inclut maintenant un module de tarifications complet qui génère automatiquement :

#### 📋 Versions de tarification (3 types fixes)
- **STANDARD** : Tarification de base pour les patients normaux
- **VIP** : Tarification premium pour les patients VIP
- **URGENCE** : Tarification spéciale pour les cas d'urgence

#### 💵 Tarifications par version
- **Standard** : 500-15,000 FCFA (prix accessibles)
- **VIP** : 10,000-50,000 FCFA (prix premium)
- **Urgence** : 2,000-25,000 FCFA (prix urgence)

#### 🔗 Liaisons automatiques
Chaque prestation créée obtient automatiquement 3 tarifications actives :
- 1 tarification STANDARD
- 1 tarification VIP
- 1 tarification URGENCE

### 📊 Statistiques avec tarifications

Avec `--with-tarifications`, vous obtenez automatiquement :

```bash
# Exemple pour 200 prestations
- 3 versions de tarification (fixes)
- 600 tarifications (200 × 3 versions)
- 600 liaisons prestation-tarification
- 100% des prestations ont leurs tarifications complètes
```

### 🚀 Commandes recommandées avec tarifications

#### Setup complet pour production
```bash
echo "yes" | php artisan categories-prestations:generate \
  --categories=50 \
  --categories-biens=100 \
  --prestations=500 \
  --with-tarifications
```

#### Setup développement avec tarifications
```bash
echo "yes" | php artisan categories-prestations:generate \
  --categories=20 \
  --categories-biens=40 \
  --prestations=150 \
  --with-tarifications
```

#### Setup test rapide avec tarifications
```bash
echo "yes" | php artisan categories-prestations:generate \
  --categories=10 \
  --categories-biens=20 \
  --prestations=50 \
  --with-tarifications
```

### 🎨 Architecture des tarifications

```
VersionTarification (3 fixes)
    ├── 2024.STANDARD
    ├── 2024.VIP
    └── 2024.URGENCE

Tarification (N × 3)
    ├── Prix par version
    └── Liée à une version

PrestationTarification (N × 3)
    ├── Lie prestation + tarification
    ├── Status : active/expirée/prochaine
    └── Type : standard/vip
```

### 💡 Avantages du système complet

1. **🔄 Modèles complets** : Tous les modèles ont leurs données liées
2. **💰 Prix réalistes** : Tarifications différenciées par type de patient
3. **🎯 Prêt pour production** : Structure complète pour facturation
4. **📊 Statistiques détaillées** : Visibilité complète sur les données générées
5. **⚡ Performance optimisée** : Génération en batch avec transactions

### 🔍 Vérification des tarifications

```bash
# Vérifier les tarifications générées
php artisan tinker --execute="
echo 'Versions: ' . \Asnec\Referentiels\App\Models\VersionTarification::count() . PHP_EOL;
echo 'Tarifications: ' . \Asnec\Referentiels\App\Models\Tarification::count() . PHP_EOL;
echo 'Liaisons: ' . \Asnec\Raa\App\Models\PrestationTarification::count() . PHP_EOL;
echo 'Prix moyen: ' . round(\Asnec\Referentiels\App\Models\Tarification::avg('price')) . ' FCFA' . PHP_EOL;
"
```

### 🎯 Utilisation en production

Le système de tarifications permet d'avoir immédiatement :
- ✅ Structure complète pour facturation
- ✅ Différents niveaux tarifaires
- ✅ Gestion des tarifs d'urgence
- ✅ Historique des versions
- ✅ Relations prestations-tarifications

Ce guide complet vous permet de générer efficacement toutes les données nécessaires pour votre environnement ASNEC, incluant maintenant un système de tarifications complet ! 🎯💰