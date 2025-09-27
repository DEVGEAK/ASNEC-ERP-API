# 📅 Génération de Rendez-vous

## 🎯 Vue d'ensemble

Le système de génération de rendez-vous permet de créer rapidement un grand nombre de rendez-vous médicaux avec des données réalistes pour les environnements de développement et de test. Cette commande génère des rendez-vous complets avec patients, agents, départements, horaires et statuts variés.

## 🚀 Commande disponible

### Génération de rendez-vous
```bash
# Générer 5000 rendez-vous (par défaut) avec batch de 100
php artisan rendezvous:generate

# Générer 300 rendez-vous avec batch personnalisé
php artisan rendezvous:generate --count=300 --batch=50

# Forcer la génération même si des rendez-vous existent
php artisan rendezvous:generate --count=100 --force

# Générer avec confirmation automatique
echo "yes" | php artisan rendezvous:generate --count=1000
```

## 📋 Paramètres de la commande

### Options disponibles
- `--count=N` : Nombre de rendez-vous à générer (défaut: 5000)
- `--batch=N` : Taille des lots pour l'optimisation (défaut: 100)
- `--force` : Forcer la génération même si des rendez-vous existent déjà

### Exemples d'utilisation
```bash
# Génération rapide pour tests
php artisan rendezvous:generate --count=50 --batch=25

# Génération massive pour performance
php artisan rendezvous:generate --count=10000 --batch=500

# Regénération complète
php artisan rendezvous:generate --count=2000 --force
```

## 📋 Données générées automatiquement

### Informations principales (Table `rendez_vous`)
- **Référence** : Générée automatiquement format `RDV-YYYY-MM-DD-NNNN`
- **Patient** : Assigné depuis les patients existants
- **Agent** : Médecin/professionnel de santé assigné
- **Département** : Service hospitalier concerné
- **Dates** : Programmation entre -3 mois et +3 mois

### Horaires et planification
- **Date programmée** : Répartition équilibrée sur 6 mois
- **Heure début** : Horaires réalistes de consultation
- **Heure fin** : 80% des rendez-vous ont une heure de fin
- **Date rappel** : 40% des rendez-vous ont une date de rappel (+1 jour à +1 mois)

### Motifs et contenus
- **Motif principal** : `Consultation` (48.5%), `Suivi` (21.6%), `Examen` (18.6%), `Contrôle` (6.6%), `Autre` (4.8%)
- **Contenu** : Description détaillée (60% des rendez-vous)
- **Motif autre** : Texte libre pour motif personnalisé
- **Contenu traité** : Rempli pour les rendez-vous effectués/annulés/reportés

### États et statuts
- **État** : `normal` (81.1%), `urgent` (18.9%)
- **Statut** : `Prévu` (39.5%), `Effectué` (29%), `Annulé` (17.4%), `Reporté` (14.1%)
- **Traçabilité** : Créateur, modificateur, traitant

### Relations et hiérarchie
- **Rendez-vous parent** : Rendez-vous principal
- **Sous-rendez-vous** : Rendez-vous enfants liés
- **Consultation liée** : Lien avec consultation médicale (optionnel)

## 📊 Statistiques générées

La commande affiche un résumé détaillé :

```
📊 Statistiques de génération:
   • Total rendez-vous: 334
   • Rendez-vous urgents: 63 (18.9%)
   • Rendez-vous avec rappel: 187 (56%)
   • Rendez-vous liés à consultation: 0
   • Sous-rendez-vous: 24 (7.2%)
   • Répartition par statut:
     - Prévu: 132 (39.5%)
     - Effectué: 97 (29%)
     - Annulé: 58 (17.4%)
     - Reporté: 47 (14.1%)
   • Répartition par motif:
     - Consultation: 162 (48.5%)
     - Suivi: 72 (21.6%)
     - Examen: 62 (18.6%)
     - Contrôle: 22 (6.6%)
     - Autre: 16 (4.8%)
   • Répartition par état:
     - normal: 271 (81.1%)
     - urgent: 63 (18.9%)
   • Répartition temporelle:
     - Aujourd'hui: 23
     - Cette semaine: 45
     - Ce mois: 146
```

## 🔧 Configuration technique

### Pré-requis
- **Patients** : Au moins 1 patient existant
- **Agents** : Au moins 1 agent (médecin/professionnel) existant
- **Départements** : Au moins 1 département existant
- **Utilisateurs** : Au moins 1 utilisateur existant
- **Base de données** : Connexion active

### Optimisation des performances
- **Traitement par lots** : Évite la surcharge mémoire
- **Transactions** : Gestion des rollback en cas d'erreur
- **Barre de progression** : Suivi visuel du processus
- **Génération intelligente** : Répartition équilibrée des données

### Vérifications préalables
La commande vérifie automatiquement :
- ✅ Présence de patients
- ✅ Présence d'agents
- ✅ Présence de départements
- ✅ Présence d'utilisateurs
- ✅ Connexion à la base de données

## 🔄 Types de rendez-vous générés

### Selon le statut
1. **Prévu** (39.5%) : Rendez-vous à venir
   - Date future (maintenant à +2 mois)
   - Pas de contenu traité
   - Pas de traitant

2. **Effectué** (29%) : Rendez-vous réalisés
   - Date passée (-1 mois à maintenant)
   - Contenu traité rempli
   - Traitant assigné

3. **Annulé** (17.4%) : Rendez-vous annulés
   - Raisons d'annulation : Patient absent, Médecin indisponible, Urgence médicale, etc.
   - Traitant assigné

4. **Reporté** (14.1%) : Rendez-vous reportés
   - Raisons de report : Demande patient, Indisponibilité médecin, Problème d'agenda, etc.
   - Traitant assigné

### Selon l'urgence
1. **Normal** (81.1%) : Rendez-vous standard
   - Planification normale
   - Pas de contrainte temporelle

2. **Urgent** (18.9%) : Rendez-vous prioritaires
   - Programmés dans les 3 prochains jours
   - Motifs limités à Consultation/Examen

### Selon le motif médical
1. **Consultation** (48.5%) : Consultation générale, Bilan de santé, Première consultation
2. **Suivi** (21.6%) : Suivi post-opératoire, Suivi de traitement, Contrôle d'évolution
3. **Examen** (18.6%) : Examen cardiologique, neurologique, Bilan sanguin, Radiographie
4. **Contrôle** (6.6%) : Contrôle tension, glycémie, post-traitement
5. **Autre** (4.8%) : Motifs personnalisés

## 🎲 States du Factory

### States temporels
```php
// Rendez-vous aujourd'hui
RendezVous::factory()->aujourdhui()->create()

// Rendez-vous cette semaine
RendezVous::factory()->cetteSemaine()->create()

// Rendez-vous ce mois
RendezVous::factory()->ceMois()->create()
```

### States par statut
```php
// Rendez-vous prévu
RendezVous::factory()->prevu()->create()

// Rendez-vous effectué
RendezVous::factory()->effectue()->create()

// Rendez-vous annulé
RendezVous::factory()->annule()->create()

// Rendez-vous reporté
RendezVous::factory()->reporte()->create()
```

### States par urgence
```php
// Rendez-vous urgent
RendezVous::factory()->urgent()->create()

// Rendez-vous normal
RendezVous::factory()->normal()->create()
```

### States par motif
```php
// Consultation médicale
RendezVous::factory()->consultation()->create()

// Suivi médical
RendezVous::factory()->suivi()->create()

// Examen médical
RendezVous::factory()->examen()->create()

// Contrôle médical
RendezVous::factory()->controle()->create()

// Motif personnalisé
RendezVous::factory()->motifAutre('Vaccination')->create()
```

### States fonctionnels
```php
// Avec rappel SMS
RendezVous::factory()->avecRappel()->create()

// Sans rappel
RendezVous::factory()->sansRappel()->create()

// Horaires précis
RendezVous::factory()->avecHoraires('09:00', '09:30')->create()

// Heures d'ouverture standard (8h-16h)
RendezVous::factory()->heuresOuverture()->create()

// Lié à une consultation
RendezVous::factory()->avecConsultation()->create()
```

### States relationnels
```php
// Pour un patient spécifique
RendezVous::factory()->pourPatient($patient)->create()

// Avec un agent spécifique
RendezVous::factory()->avecAgent($agent)->create()

// Dans un département spécifique
RendezVous::factory()->dansDepartement($department)->create()

// Sous-rendez-vous
RendezVous::factory()->enfantDe($parentRendezVous)->create()
```

## 🚨 Résolution de problèmes

### Erreur "No patients found"
**Cause** : Aucun patient dans la base

**Solution** :
```bash
php artisan patients:generate --count=100
```

### Erreur "No agents found"
**Cause** : Aucun agent dans la base

**Solution** :
```bash
php artisan db:seed --class=AgentSeeder
```

### Erreur "No departments found"
**Cause** : Aucun département dans la base

**Solution** :
```bash
php artisan db:seed --class=DepartmentSeeder
```

### Erreur "Duplicate entry for ref"
**Cause** : Problème de génération de référence unique

**Solution** : Le système utilise un générateur incrémental automatique qui résout ce problème

### Performance lente
**Cause** : Taille de lot trop importante

**Solution** :
```bash
# Réduire la taille des lots
php artisan rendezvous:generate --count=1000 --batch=50
```

## 📁 Fichiers impliqués

### Commandes
- `app/Console/Commands/GenerateRendezVousCommand.php`

### Seeders
- `modules/raa/src/database/seeders/MassRendezVousSeeder.php`

### Factories
- `modules/raa/src/database/factories/RendezVousFactory.php`

### Modèles
- `modules/raa/src/App/Models/RendezVous.php`
- `modules/raa/src/App/Services/RendezVousService.php`

## 💡 Conseils d'utilisation

### Pour les tests unitaires
```bash
# Génération minimale
php artisan rendezvous:generate --count=20 --batch=10
```

### Pour les tests d'intégration
```bash
# Volume moyen
php artisan rendezvous:generate --count=200 --batch=50
```

### Pour les tests de performance
```bash
# Gros volume
php artisan rendezvous:generate --count=5000 --batch=200
```

### Pour la démonstration
```bash
# Données réalistes équilibrées
php artisan rendezvous:generate --count=500 --batch=100
```

### Génération ciblée par période
```bash
# Focus sur le mois courant
php artisan rendezvous:generate --count=300 --batch=50
# Puis utiliser les states pour ajuster
```

## 🔄 Intégration système

### Système de rappels SMS
Les rendez-vous générés sont compatibles avec le système de rappels :
- **Date de rappel** : 40% des rendez-vous ont une date de rappel
- **Commande rappel** : `php artisan rdv:send-reminders`
- **Commande jour J** : `php artisan rdv:send-day-reminders`

### Gestion des consultations
- **Liens consultations** : Possibilité de lier à des consultations existantes
- **Workflow médical** : Statuts cohérents avec le processus médical
- **Traçabilité** : Historique complet des modifications

### Référencement unique
- **Référence auto** : Format `RDV-YYYY-MM-DD-NNNN`
- **Incrémentation** : Système anti-doublon intégré
- **Recherche** : Références facilement identifiables

### Données cohérentes
- **Relations valides** : Tous les liens vers patients/agents/départements existants
- **Dates logiques** : Cohérence temporelle respectée
- **États réalistes** : Distribution proche de la réalité médicale