# 🏥 Génération de Réceptions

## 🎯 Vue d'ensemble

Le système de génération de réceptions permet de créer rapidement un grand nombre de réceptions de test avec des données réalistes pour les environnements de développement et de test. Chaque réception génère automatiquement une admission associée.

## 🚀 Commande disponible

### Génération de réceptions
```bash
# Générer 300 réceptions avec batch de 100
php artisan receptions:generate --count=300 --batch=100

# Générer 50 réceptions
php artisan receptions:generate --count=50

# Générer avec confirmation automatique
echo "yes" | php artisan receptions:generate --count=100
```

## 📋 Données générées automatiquement

### Informations de réception (Table `receptions`)
- **Date de réception** : Entre -30 jours et maintenant
- **Patient** : Assigné depuis les patients existants
- **Numéro ticket** : Format unique `TK{microtime}{random}`
- **NEP** : Numéro d'entrée du patient `NEP{microtime}{random}`
- **Département** : Service hospitalier assigné aléatoirement

### Personne de contact (30% de chance)
- **Numéro téléphone** : Format `0##########`
- **Nom personne contact** : Nom complet généré
- **Relation** : `Conjoint(e)`, `Ami(e)`, `Frère`, `Soeur`, `Enfant`, `Autre parent`

### Référence (40% de chance)
- **Motif de référence** : `Consultation spécialisée`, `Examens complémentaires`, `Suivi médical`, `Urgence`, `Contrôle post-opératoire`, `Vaccination`, `Bilan de santé`
- **Structure de référence** : Département référent

### Types de réception
- **Type d'arrivée** : `Référence`, `Auto-référe`, `Contre référés`
- **Type de réception** : `Ordinaire` (85%), `Urgences` (15%)
- **Statut** : `AC` (Actif), `NC` (Non conforme)

### Données d'urgence (15% de chance)
Pour les réceptions en urgence :
- **Motif d'urgence** : `Accident de la route`, `Crise cardiaque`, `Accident domestique`, `Complications médicales`, `Traumatisme`, `Brûlure`, `Intoxication`, `Autre urgence`
- **Provenance** : `Domicile`, `Hôpital`, `Autre`, `Accident de la route`
- **État patient** : `Conscient`, `Inconscient`, `Agité`, `Mort`

### Gestion et traçabilité
- **Créé par** : Utilisateur existant assigné aléatoirement
- **Traitement** : Statut traité/non traité avec dates
- **Archivage** : Système d'archivage avec raisons
- **Suivi parent/enfant** : Relations entre réceptions

## 📊 Statistiques générées

La commande affiche un résumé détaillé :

```
📊 Statistiques de génération des réceptions:
   • Total réceptions: 330
   • Réceptions urgence: 64 (19.4%)
   • Réceptions traitées: 97 (29.4%)
   • Réceptions archivées: 19 (5.8%)
   • Réceptions avec contact: 126 (38.2%)
   • Répartition par type de réception:
     - Ordinaire: 225 (68.2%)
     - Urgences: 105 (31.8%)
   • Répartition par statut:
     - Actif: 202 (61.2%)
     - Non conforme: 128 (38.8%)
   • Total admissions créées: 330
   • Total factures existantes: 0
```

## 🔧 Configuration technique

### Pré-requis
- **Patients** : Au moins 1 patient existant
- **Utilisateurs** : Au moins 1 utilisateur existant
- **Départements** : Au moins 1 département existant
- **Base de données** : Connexion active

### Paramètres de commande
- `--count` : Nombre de réceptions à générer (requis)
- `--batch` : Taille des lots de traitement (optionnel, défaut: 100)

### Taille des lots
- **Lot standard** : 100 réceptions par batch
- **Traitement** : Optimisé pour de gros volumes
- **Transactions** : Gestion des rollback en cas d'erreur

### Vérifications préalables
La commande vérifie automatiquement :
- ✅ Présence de patients
- ✅ Présence d'utilisateurs
- ✅ Présence de départements
- ✅ Connexion à la base de données

## 🔄 États et workflow

### États des réceptions
- **AC** (Actif) : Réception active en cours de traitement
- **NC** (Non conforme) : Réception avec problème à corriger

### Processus de traitement
1. **Création** : Réception générée avec statut initial
2. **Traitement** : Marquage comme traitée avec date et utilisateur
3. **Archivage** : Archivage avec raison et date (optionnel)

### Relations parent/enfant
- **Réception parent** : Réception principale
- **Réception enfant** : Suivi ou consultation liée (pas de NEP)

## 🚨 Résolution de problèmes

### Erreur "Column not found: motif_reference"
**Cause** : Noms de colonnes incorrects dans ReceptionFactory

**Solution corrigée** : Utilisation des bons noms de colonnes :
- `reference_motif` (au lieu de `motif_reference`)
- `reference_structure_id` (au lieu de `structure_id_reference`)

### Erreur "Duplicate entry for numero_ticket"
**Cause** : Contrainte d'unicité violée sur `numero_ticket` ou `nep`

**Solution corrigée** : Utilisation de `microtime(true)` pour garantir l'unicité :
```php
'numero_ticket' => 'TK' . microtime(true) * 10000 . $this->faker->randomNumber(2, true),
'nep' => 'NEP' . microtime(true) * 10000 . $this->faker->randomNumber(3, true),
```

### Erreur "No patients found"
**Cause** : Aucun patient dans la base

**Solution** :
```bash
php artisan patients:generate --count=100
```

### Erreur "No departments found"
**Cause** : Aucun département dans la base

**Solution** :
```bash
php artisan db:seed --class=DepartmentSeeder
```

## 📁 Fichiers impliqués

### Commandes
- `modules/raa/src/App/Console/Commands/GenerateReceptionsCommand.php`

### Seeders
- `modules/raa/src/database/seeders/MassReceptionSeeder.php`

### Factories
- `modules/raa/src/database/factories/ReceptionFactory.php`

### Modèles
- `modules/raa/src/App/Models/Reception.php`
- `modules/raa/src/App/Models/Admission.php`

## 💡 Conseils d'utilisation

### Pour les tests
```bash
# Petit volume pour tests rapides
php artisan receptions:generate --count=10
```

### Pour la démo
```bash
# Volume moyen pour démonstration
php artisan receptions:generate --count=100 --batch=50
```

### Pour le développement
```bash
# Gros volume pour tests de performance
php artisan receptions:generate --count=1000 --batch=200
```

### Avec confirmation automatique
```bash
# Éviter la confirmation manuelle
echo "yes" | php artisan receptions:generate --count=500
```

## 🎲 Variantes de réceptions

### States disponibles dans le factory

#### Réception d'urgence
```php
Reception::factory()->urgence()->create()
```

#### Réception avec personne de contact
```php
Reception::factory()->avecPersonneContact()->create()
```

#### Réception archivée
```php
Reception::factory()->archivee()->create()
```

#### Réception du jour
```php
Reception::factory()->aujourdhui()->create()
```

#### Réception enfant (suivi)
```php
Reception::factory()->enfant()->create()
```

## 🔄 Données générées automatiquement

### Unicité garantie
- **Numéro ticket** : Toujours unique via microtime
- **NEP** : Unique par réception (sauf réceptions enfant)
- **Relations** : Cohérence avec patients, départements, utilisateurs existants

### Cohérence des données
- **Dates** : Réceptions dans les 30 derniers jours
- **Urgences** : Champs d'urgence remplis uniquement si urgence = true
- **Relations** : Départements et utilisateurs existants
- **Workflow** : États cohérents (traité/archivé)

### Répartition réaliste
- **Type réception** : 85% ordinaire, 15% urgences
- **Statut** : ~60% actif, ~40% non conforme
- **Contact** : 30% avec personne de contact
- **Référence** : 40% avec motif de référence
- **Urgence** : 15% en urgence

## 🏥 Intégration système

### Admissions automatiques
Chaque réception génère automatiquement :
- **Admission** : Création via AdmissionFactory
- **Statut admission** : Cohérent avec la réception
- **Dates** : Synchronisées avec la réception

### Préparation facturation
- **Structure prête** : Pour génération ultérieure de factures
- **Liens patients** : Relations correctes établies
- **Traçabilité** : Historique complet des actions

### Données de test complètes
- **Workflow complet** : De la réception à l'admission
- **États variés** : Pour tester tous les cas d'usage
- **Volume important** : Support de génération massive