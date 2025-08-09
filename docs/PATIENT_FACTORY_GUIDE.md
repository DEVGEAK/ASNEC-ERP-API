# Guide d'utilisation des Factories et Seeders pour Patients

Ce guide explique comment utiliser les factories et seeders créés pour générer des données de patients réalistes dans le système ASNEC Health.

## 📁 Fichiers créés

### 1. PersonneFactory
**Localisation :** `database/factories/PersonneFactory.php`

Factory pour générer des données de personnes avec des informations réalistes :
- Noms et prénoms selon le genre
- Dates de naissance réalistes
- Informations d'identité complètes
- États civils et groupes sanguins

### 2. PatientFactory
**Localisation :** `modules/raa/src/database/factories/PatientFactory.php`

Factory pour générer des patients avec :
- Relations automatiques avec les personnes
- NIP générés automatiquement
- Données médicales et personnelles
- Relations avec les professions et utilisateurs

### 3. MassPatientSeeder
**Localisation :** `modules/raa/src/database/seeders/MassPatientSeeder.php`

Seeder optimisé pour générer de grandes quantités de patients :
- Traitement par lots pour optimiser les performances
- Création automatique des données associées (TypePatient, InformationSanitaire)
- Statistiques détaillées après génération

### 4. GeneratePatientsCommand
**Localisation :** `app/Console/Commands/GeneratePatientsCommand.php`

Commande Artisan pour faciliter la génération :
- Options configurables (nombre, taille des lots)
- Vérifications préalables automatiques
- Interface utilisateur conviviale

## 🚀 Utilisation

### Méthode 1 : Commande Artisan (Recommandée)

```bash
# Générer 10 000 patients (par défaut)
php artisan patients:generate

# Générer un nombre spécifique de patients
php artisan patients:generate --count=5000

# Générer avec une taille de lot personnalisée
php artisan patients:generate --count=10000 --batch=200

# Forcer la génération même si des patients existent déjà
php artisan patients:generate --force
```

### Méthode 2 : Utilisation directe des factories

```php
// Générer un seul patient
$patient = \Asnec\Raa\App\Models\Patient::factory()->create();

// Générer plusieurs patients
$patients = \Asnec\Raa\App\Models\Patient::factory(100)->create();

// Générer un patient avec des états spécifiques
$patientUrgence = \Asnec\Raa\App\Models\Patient::factory()
    ->urgence()
    ->universitaire()
    ->chretien()
    ->avecEmail()
    ->create();

// Générer une personne avec des états spécifiques
$personne = \App\Models\Personne::factory()
    ->majeur()
    ->create();
```

### Méthode 3 : Utilisation du seeder

```php
// Dans un autre seeder ou commande
$seeder = new \Asnec\Raa\database\seeders\MassPatientSeeder();
$seeder->run();
```

## 🎯 États disponibles

### PersonneFactory
- `decede()` : Personne décédée
- `mineur()` : Personne mineure (moins de 18 ans)
- `majeur()` : Personne majeure (18 ans et plus)

### PatientFactory
- `urgence()` : Patient en urgence
- `universitaire()` : Niveau d'études universitaire
- `primaire()` : Niveau d'études primaire
- `secondaire()` : Niveau d'études secondaire
- `sansEtudes()` : Aucun niveau d'études
- `chretien()` : Religion chrétienne
- `musulman()` : Religion musulmane
- `avecAdresseComplete()` : Adresse complète
- `avecEmail()` : Avec email
- `avecTelephone2()` : Avec deuxième téléphone

## 📊 Statistiques générées

Après la génération, le système affiche automatiquement :
- Nombre total de patients
- Nombre de patients en urgence
- Nombre de patients avec email
- Nombre de patients avec téléphone 2
- Répartition par religion
- Répartition par niveau d'études

## ⚠️ Prérequis

Avant d'utiliser les factories, assurez-vous d'avoir :

1. **Des utilisateurs** dans la base de données
   ```bash
   php artisan db:seed --class=UserSeeder
   ```

2. **Des professions** dans la base de données
   ```bash
   php artisan db:seed --class=Asnec\Referentiels\database\seeders\ProfessionSeeder
   ```

3. **Les migrations exécutées**
   ```bash
   php artisan migrate
   ```

## 🔧 Optimisations

### Performance
- **Traitement par lots** : Les patients sont générés par lots de 100 par défaut
- **Transactions** : Utilisation de transactions pour garantir l'intégrité des données
- **Logging** : Logs de progression pour suivre l'avancement

### Mémoire
- **Garbage collection** : Appel automatique du garbage collector entre les lots
- **Variables temporaires** : Libération des variables après chaque lot

## 🐛 Dépannage

### Erreur : "Aucun utilisateur trouvé"
```bash
# Créer des utilisateurs d'abord
php artisan db:seed --class=UserSeeder
```

### Erreur : "Aucune profession trouvée"
```bash
# Créer des professions d'abord
php artisan db:seed --class=Asnec\Referentiels\database\seeders\ProfessionSeeder
```

### Erreur de mémoire
```bash
# Réduire la taille des lots
php artisan patients:generate --batch=50
```

### Erreur de timeout
```bash
# Augmenter le timeout PHP dans php.ini
max_execution_time = 300
```

## 📈 Exemples d'utilisation avancée

### Génération avec distribution personnalisée
```php
// Dans un seeder personnalisé
$patients = collect();
for ($i = 0; $i < 1000; $i++) {
    $patient = \Asnec\Raa\App\Models\Patient::factory()
        ->state(function (array $attributes) {
            // Logique personnalisée pour la distribution
            if (rand(1, 100) <= 20) {
                return ['urgence' => true];
            }
            return [];
        })
        ->create();
    $patients->push($patient);
}
```

### Génération avec relations spécifiques
```php
// Créer un patient avec une personne spécifique
$personne = \App\Models\Personne::factory()->create();
$patient = \Asnec\Raa\App\Models\Patient::factory()
    ->state(['personne_id' => $personne->id])
    ->create();
```

## 📝 Notes importantes

1. **NIP uniques** : Chaque patient reçoit un NIP unique généré automatiquement
2. **Relations automatiques** : Les relations avec TypePatient et InformationSanitaire sont créées automatiquement
3. **Données réalistes** : Toutes les données générées sont réalistes et cohérentes
4. **Performance** : Optimisé pour générer de grandes quantités de données
5. **Sécurité** : Vérifications préalables pour éviter les erreurs

## 🤝 Contribution

Pour améliorer les factories :
1. Ajoutez de nouveaux états dans les factories
2. Améliorez la distribution des données
3. Optimisez les performances
4. Ajoutez de nouvelles vérifications

N'oubliez pas de mettre à jour ce guide en conséquence ! 