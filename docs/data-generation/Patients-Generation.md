# 🧑‍⚕️ Génération de Patients

## 🎯 Vue d'ensemble

Le système de génération de patients permet de créer rapidement un grand nombre de patients de test avec des données réalistes pour les environnements de développement et de test.

## 🚀 Commande disponible

### Génération de patients
```bash
# Générer 300 patients
php artisan patients:generate --count=300

# Générer 50 patients
php artisan patients:generate --count=50

# Générer avec confirmation automatique
echo "yes" | php artisan patients:generate --count=100
```

## 📋 Données générées automatiquement

### Informations personnelles (Table `personnes`)
- **Nom et prénom** : Générés selon le sexe (M/F)
- **Date de naissance** : Entre 18 et 80 ans
- **Lieu de naissance** : Ville aléatoire
- **État civil** : `Célibataire`, `Concubinage`, `Marié`, `Veuf(ve)`
- **Groupe sanguin** : `A+`, `A-`, `B+`, `B-`, `AB+`, `AB-`, `O+`, `O-`
- **Statut de vie** : `en vie` (par défaut)
- **Parents** : Noms et prénoms des parents
- **Pièce d'identité** : Type (`CNI`, `Passeport`, etc.) et numéro unique
- **Nationalité** : Pays aléatoire
- **Dates de validité** : Délivrance et expiration des pièces

### Informations patient (Table `patients`)
- **NIP** : Généré automatiquement avec préfixe `BZV`
- **Religion** : 8 options disponibles (Christianisme, Islam, etc.)
- **Niveau d'études** : `Primaire`, `Secondaire`, `Universitaire`, `Néant`
- **Adresse** : Adresse complète
- **Téléphone** : Format `0##########` (11 chiffres)
- **Téléphone 2** : 30% de chance d'avoir un second numéro
- **Email** : 70% de chance d'avoir un email
- **Profession** : Assignée depuis les professions existantes
- **Créateur** : Assigné depuis les utilisateurs existants

### Types de patients
- **Standard** : Patient payant classique
- **Assuré** : Patient avec assurance (22%)
- **Abonné** : Patient abonné (22%)
- **Indigent** : Patient indigent (5%)

### Données d'assurance
Pour les patients assurés :
- **Assurance active** : Statut déterminé par probabilité (85% actives)
- **Taux de couverture** : Global (60% des cas) ou par prestation (40% des cas)
- **Liaisons patient-assurance** : Table `patient_assurances` remplie
- **Taux par prestation** : Table `assurance_prestations` avec taux variables selon le type :
  - Consultations : 70-90%
  - Hospitalisation : 85-100%
  - Chirurgie : 80-95%
  - Examens/Laboratoire : 60-85%
  - Médicaments : 40-80%
  - Urgences : 90-100%
  - Prévention : 50-70%

## 📊 Statistiques générées

La commande affiche un résumé détaillé :

```
📊 Statistiques de génération:
   • Total patients: 308
   • Patients en urgence: 0
   • Patients avec email: 218 (70%)
   • Patients avec téléphone 2: 80 (26%)
   • Répartition par type de patient:
     - standard: 161 (52.3%)
     - assuré: 68 (22.1%)
     - abonné: 68 (22.1%)
     - indigene: 16 (5.2%)
   • Données d'assurance:
     - Total assurances: 68
     - Assurances actives: 65
     - Assurances inactives: 3
     - Assurances à taux global: 41
     - Assurances à taux par prestation: 27
     - Total liaisons patient-assurance: 68
     - Total taux par prestation: 324
   • Répartition par religion:
     - Christianisme: 51 (16.6%)
     - Islam: 40 (13%)
     - Autres: ...
   • Répartition par niveau d'études:
     - Universitaire: 81 (26.3%)
     - Secondaire: 79 (25.6%)
     - Primaire: 75 (24.4%)
     - Néant: 71 (23.1%)
```

## 🔧 Configuration technique

### Pré-requis
- **Utilisateurs** : Au moins 1 utilisateur existant
- **Professions** : Au moins 1 profession existante
- **Prestations** : Optionnel - pour générer les taux par prestation
- **Base de données** : Connexion active

### Taille des lots
- **Lot standard** : 100 patients par batch
- **Traitement** : Optimisé pour de gros volumes

### Vérifications préalables
La commande vérifie automatiquement :
- ✅ Présence d'utilisateurs
- ✅ Présence de professions
- ✅ Connexion à la base de données
- ⚠️ Présence de prestations (optionnel - pour les taux par prestation)

## 🚨 Résolution de problèmes

### Erreur "Data truncated for column 'etat_civil'"
**Cause** : Valeurs enum non conformes dans PersonneFactory

**Solution** : Vérifier que les valeurs dans `PersonneFactory.php` correspondent aux valeurs enum de la base :
```php
'etat_civil' => $this->faker->randomElement([
    'Célibataire', 'Concubinage', 'Marié', 'Veuf(ve)'
]),
```

### Erreur "No users found"
**Cause** : Aucun utilisateur dans la base

**Solution** :
```bash
php artisan db:seed --class=UserSeeder
```

### Erreur "No professions found"
**Cause** : Aucune profession dans la base

**Solution** :
```bash
php artisan db:seed --class=ProfessionSeeder
```

### Table `assurance_prestations` vide
**Cause** : Aucune prestation dans la base de données

**Solution** :
```bash
# Générer des prestations pour avoir des taux par prestation
php artisan categories-prestations:generate --prestations=100

# Ou utiliser seulement des taux globaux (pas de prestations nécessaires)
```

## 📁 Fichiers impliqués

### Commandes
- `modules/raa/src/App/Console/Commands/GeneratePatientsCommand.php`

### Seeders
- `modules/raa/src/database/seeders/MassPatientSeeder.php`

### Factories
- `database/factories/PersonneFactory.php`
- `modules/raa/src/database/factories/PatientFactory.php`

### Modèles
- `app/Models/Personne.php`
- `modules/raa/src/App/Models/Patient.php`

## 💡 Conseils d'utilisation

### Pour les tests
```bash
# Petit volume pour tests rapides
php artisan patients:generate --count=10
```

### Pour la démo
```bash
# Volume moyen pour démonstration
php artisan patients:generate --count=100
```

### Pour le développement
```bash
# Gros volume pour tests de performance
php artisan patients:generate --count=1000
```

### Avec confirmation automatique
```bash
# Éviter la confirmation manuelle
echo "yes" | php artisan patients:generate --count=500
```

## 🔄 Données générées

### Unicité garantie
- **NIP** : Toujours unique
- **Numéro de pièce d'identité** : Unique par personne
- **Combinaison personne** : Nom + prénom + sexe + date de naissance

### Cohérence des données
- **Âge** : Toujours majeur (18+ ans)
- **Dates** : Cohérentes (délivrance < expiration)
- **Relations** : Professions et utilisateurs existants

### Répartition équilibrée
- **Sexe** : ~50% hommes, ~50% femmes
- **Religion** : Répartition aléatoire équitable
- **Éducation** : Distribution réaliste
- **Types de patients** : Répartition pondérée