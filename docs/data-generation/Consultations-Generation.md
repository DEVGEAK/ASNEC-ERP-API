# Génération de Consultations

## Vue d'ensemble

Cette documentation décrit la commande de génération massive de consultations avec toutes les données associées, inspirée de la logique du `ConsultationService.php`.

## Commande disponible

```bash
php artisan consultations:generate --count=100 --batch=20 --force
```

### Paramètres

- `--count` : Nombre de consultations à générer (défaut: 100)
- `--batch` : Taille des lots pour l'optimisation (défaut: 20)
- `--force` : Forcer la génération même si des données existent déjà

## Données générées

### Consultation principale
- **Date de consultation** : Aléatoire dans les 30 derniers jours
- **Observations** : Paragraphe aléatoire (80% de chance)
- **Type** : consultation, suivi (selon l'enum de la base)
- **Département** : Aléatoire parmi les départements disponibles
- **Agent** : Médecin aléatoire
- **Patient** : Patient aléatoire
- **Réception** : Réception aléatoire
- **Conclusion** : Paragraphe aléatoire (70% de chance)

### Paramètres vitaux (85% de chance)
- **Température** : 36.0°C - 39.5°C
- **Tension artérielle** : 90.0 - 180.0 mmHg
- **Fréquence cardiaque** : 60.0 - 120.0 bpm
- **Respiration** : 12.0 - 25.0 rpm
- **Poids** : 40.0 - 120.0 kg
- **Taille** : 140.0 - 200.0 cm
- **Périmètres** (30% de chance chacun) :
  - Périmètre crânien : 50.0 - 60.0 cm
  - Périmètre thoracique : 80.0 - 120.0 cm
  - Périmètre brachial : 20.0 - 35.0 cm
  - Périmètre abdominal : 70.0 - 110.0 cm

### Plaintes (1-3 plaintes)
- Liaison avec des plaintes existantes dans la base

### Symptômes (1-4 symptômes)
- Liaison avec des symptômes existants dans la base

### Diagnostiques (1-2 diagnostiques)
- Liaison avec des pathologies existantes

### Hypothèses (1-3 hypothèses)
- Liaison avec des pathologies existantes

### Prescriptions de soins (70% de chance)
- **Code** : PS-{timestamp}-{consultation_id}
- **Instructions** : Paragraphe aléatoire (80% de chance)
- **Niveau de priorité** : NORMAL, URGENT, TRES_URGENT
- **Soins prescrits** (1-3 soins) :
  - Instruction spécifique (60% de chance)
  - Fréquence par jour (70% de chance) : 1-4 fois
  - Durée en jours (80% de chance) : 3-14 jours

### Prescriptions d'examens (60% de chance)
- **Code** : PE-{timestamp}-{consultation_id}
- **Renseignements cliniques** : Paragraphe aléatoire (70% de chance)
- **Diagnostic provisoire** : Phrase aléatoire (60% de chance)
- **Traitement en cours** : Phrase aléatoire (50% de chance)
- **Niveau de priorité** : NORMAL, URGENT, TRES_URGENT
- **Examens prescrits** (1-4 examens) : Liaison avec prestations

### Ordonnances (80% de chance)
- **Code** : ORD-{timestamp}-{consultation_id}
- **Recommandations** : Paragraphe aléatoire (70% de chance)
- **Type d'ordonnance** : STANDARD, RENOUVELABLE, EXCEPTION
- **Durée de validité** : 7-30 jours
- **Médicaments prescrits** (1-5 médicaments) :
  - Posologie : Phrase aléatoire
  - Quantité : 1-10 unités
  - Durée en jours (80% de chance) : 5-21 jours
  - Voie d'administration : ORALE, IV, IM, SC, TOPICALE
  - Instruction particulière (40% de chance)
  - Substitution autorisée (80% de chance)

## Prérequis

### Données obligatoires
- **Utilisateurs** : Au moins 1 utilisateur
- **Agents** : Au moins 1 agent (médecin)
- **Patients** : Au moins 1 patient
- **Réceptions** : Au moins 1 réception
- **Départements** : Au moins 1 département

### Données optionnelles (avec avertissements)
- **Pathologies** : Pour les diagnostiques et hypothèses
- **Symptômes** : Pour les symptômes de consultation
- **Plaintes** : Pour les plaintes de consultation
- **Prestations** : Pour les prescriptions (soins, examens, médicaments)

## Statistiques générées

### Compteurs globaux
- Total consultations
- Consultations avec paramètres vitaux
- Total prescriptions de soins
- Total prescriptions d'examens
- Total ordonnances
- Total médicaments prescrits
- Total soins prescrits
- Total examens prescrits
- Total diagnostiques
- Total hypothèses
- Total plaintes
- Total symptômes

### Répartitions
- **Types de consultation** : Pourcentage par type
- **Niveaux de priorité** : Pourcentage par niveau (soins)
- **Voies d'administration** : Pourcentage par voie (médicaments)

## Exemple d'utilisation

```bash
# Générer 200 consultations par lots de 50
php artisan consultations:generate --count=200 --batch=50

# Générer 50 consultations en forçant (même si des données existent)
php artisan consultations:generate --count=50 --force

# Générer 100 consultations avec les paramètres par défaut
php artisan consultations:generate
```

## Fichiers impliqués

### Commandes
- `app/Console/Commands/GenerateConsultationCommand.php`

### Seeders
- `modules/consultations/src/database/seeders/MassConsultationSeeder.php`

### Modèles utilisés
- `modules/consultations/src/App/Models/Consultation.php`
- `modules/consultations/src/App/Models/ParametreVitaux.php`
- `modules/consultations/src/App/Models/PrescriptionSoin.php`
- `modules/consultations/src/App/Models/PrescriptionExamen.php`
- `modules/consultations/src/App/Models/Ordonnance.php`
- `modules/consultations/src/App/Models/MedicamentPrescrit.php`
- `modules/consultations/src/App/Models/SoinPrescrit.php`
- `modules/consultations/src/App/Models/ExamenPrescrit.php`
- `modules/consultations/src/App/Models/DiagnostiqueConsultation.php`
- `modules/consultations/src/App/Models/HypotheseConsultation.php`
- `modules/consultations/src/App/Models/PlainteConsultation.php`
- `modules/consultations/src/App/Models/SymptomeConsultation.php`

### Modèles référencés
- `App\Models\Agent.php`
- `Asnec\Raa\App\Models\Patient.php`
- `Asnec\Raa\App\Models\Reception.php`
- `Asnec\Referentiels\App\Models\Department.php`
- `Asnec\Referentiels\App\Models\Pathologie.php`
- `Asnec\Referentiels\App\Models\Symptome.php`
- `Asnec\Referentiels\App\Models\Plainte.php`
- `Asnec\Referentiels\App\Models\Prestation.php`
- `Asnec\Users\App\Models\User.php`

## Logique métier

### Structure parent-enfant
La génération suit la logique du `ConsultationService.php` :
- **PrescriptionSoin** → **SoinPrescrit** (1:N)
- **PrescriptionExamen** → **ExamenPrescrit** (1:N)
- **Ordonnance** → **MedicamentPrescrit** (1:N)

### Probabilités réalistes
- Paramètres vitaux : 85% des consultations
- Prescriptions de soins : 70% des consultations
- Prescriptions d'examens : 60% des consultations
- Ordonnances : 80% des consultations

### Codes de prescription
- Soins : `PS-{timestamp}-{consultation_id}`
- Examens : `PE-{timestamp}-{consultation_id}`
- Ordonnances : `ORD-{timestamp}-{consultation_id}`

## Gestion des erreurs

### Vérifications préalables
- Vérification de l'existence des données obligatoires
- Messages d'erreur explicites avec suggestions
- Arrêt du processus si prérequis manquants

### Gestion des transactions
- Transaction globale avec rollback en cas d'erreur
- Logging des erreurs dans le canal `asnec-health`
- Messages d'erreur détaillés pour le débogage

### Optimisation
- Traitement par lots pour éviter les problèmes de mémoire
- Barre de progression pour le suivi
- Logging de progression toutes les 50 consultations
