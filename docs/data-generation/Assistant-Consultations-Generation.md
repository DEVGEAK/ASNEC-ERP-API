# 🤖 Génération d'Assistant Consultations

## 🎯 Vue d'ensemble

Le système de génération d'assistant consultations permet de créer rapidement un grand nombre d'assistant consultations avec toutes leurs données associées (propositions hypothèses, protocoles, examens, soins, prescriptions) pour les environnements de développement et de test.

## 🚀 Commande disponible

### Génération d'assistant consultations
```bash
# Générer 50 assistant consultations
php artisan assistant-consultations:generate --count=50

# Générer 20 assistant consultations
php artisan assistant-consultations:generate --count=20

# Générer avec confirmation automatique
echo "yes" | php artisan assistant-consultations:generate --count=100

# Générer avec taille de lot personnalisée
php artisan assistant-consultations:generate --count=100 --batch=20
```

## 📋 Données générées automatiquement

### Assistant Consultations (Table `assistant_consultations`)
- **Nom** : Généré avec préfixes réalistes (Assistant Diagnostic, Guide Consultation, etc.)
- **Description** : Paragraphe descriptif optionnel (80% de chance)
- **Statut actif** : 90% des assistants sont actifs
- **Créateur** : Assigné depuis les utilisateurs existants

### Propositions Hypothèses (Table `proposition_hypotheses`)
- **Nom** : Identique à l'assistant consultation
- **Pathologie** : Assignée depuis les pathologies existantes
- **Type de présomption** : `FAIBLE`, `MOYENNE`, `FORTE`, `CONFIRMEE`
- **Score seuil** : Entre 1.5 et 3.5
- **Statut actif** : Toujours actif

### Liaisons Symptômes (Table `proposition_hypothese_symptome`)
- **Symptômes** : Entre 3 et 8 symptômes par proposition
- **Poids** : Entre 0.5 et 2.0
- **Présence obligatoire** : 20% des symptômes sont obligatoires
- **Ordre d'importance** : Numérotation séquentielle
- **Commentaires** : Phrases optionnelles (30% de chance)

### Protocoles (Table `protocoles`)
- **Nom** : Identique à l'assistant consultation
- **Source** : Assignée depuis les sources de protocole (OMS, HAS, CNAM, CNPS)
- **Version** : Assignée depuis les versions de protocole (V1.0, V2.0, V3.0, BETA)
- **Pathologie** : Identique à la proposition hypothèse
- **Statut actif** : Toujours actif

### Examens (Table `examen_protocole`)
- **Prestations** : Entre 1 et 3 examens par protocole
- **Renseignements cliniques** : Paragraphes descriptifs (70% de chance)
- **Indications** : Phrases explicatives (80% de chance)
- **Niveau de priorité** : `NORMAL`, `URGENT`, `TRES_URGENT`
- **Ordre** : Numérotation séquentielle

### Soins (Table `soin_protocole`)
- **Prestations** : Entre 1 et 3 soins par protocole
- **Instructions spécifiques** : Paragraphes descriptifs (60% de chance)
- **Fréquence par jour** : Entre 1 et 4 fois (70% de chance)
- **Durée en jours** : Entre 3 et 14 jours (80% de chance)
- **Niveau de priorité** : `NORMAL`, `URGENT`, `TRES_URGENT`
- **Ordre** : Numérotation séquentielle

### Prescriptions (Table `prescriptions_protocole`)
- **Prestations** : Entre 1 et 4 prescriptions par protocole
- **Posologie** : Phrases descriptives (80% de chance)
- **Durée en jours** : Entre 5 et 21 jours (70% de chance)
- **Voie d'administration** : `ORALE`, `IV`, `IM`, `SC`, `TOPICALE`
- **Conditions de prescription** : Phrases explicatives (50% de chance)

### Médicaments Alternatifs (Table `alternatif_medicament_protocoles`)
- **Prestations** : Entre 0 et 2 médicaments alternatifs par protocole
- **Liaisons** : Relations many-to-many avec les prestations

## 📊 Statistiques générées

La commande affiche un résumé détaillé :

```
📊 Statistiques de génération:
   • Total assistant consultations: 50
   • Assistant consultations actifs: 45
   • Total propositions hypothèses: 50
   • Total protocoles: 50
   • Total examens: 125
   • Total soins: 98
   • Total prescriptions: 156
   • Répartition par type de présomption:
     - MOYENNE: 18 (36%)
     - FORTE: 15 (30%)
     - FAIBLE: 12 (24%)
     - CONFIRMEE: 5 (10%)
   • Répartition par niveau de priorité (examens):
     - NORMAL: 78 (62.4%)
     - URGENT: 32 (25.6%)
     - TRES_URGENT: 15 (12%)
   • Répartition par voie d'administration:
     - ORALE: 89 (57.1%)
     - IV: 34 (21.8%)
     - IM: 18 (11.5%)
     - SC: 10 (6.4%)
     - TOPICALE: 5 (3.2%)
```

## 🔧 Configuration technique

### Pré-requis
- **Utilisateurs** : Au moins 1 utilisateur existant
- **Pathologies** : Au moins 1 pathologie existante
- **Symptômes** : Au moins 1 symptôme existant
- **Prestations** : Optionnel - pour générer les protocoles complets
- **Base de données** : Connexion active

### Taille des lots
- **Lot standard** : 10 assistant consultations par batch
- **Traitement** : Optimisé pour de gros volumes

### Vérifications préalables
La commande vérifie automatiquement :
- ✅ Présence d'utilisateurs
- ✅ Présence de pathologies
- ✅ Présence de symptômes
- ⚠️ Présence de prestations (optionnel - pour les protocoles)

## 🚨 Résolution de problèmes

### Erreur "No users found"
**Cause** : Aucun utilisateur dans la base

**Solution** :
```bash
php artisan db:seed --class=UserSeeder
```

### Erreur "No pathologies found"
**Cause** : Aucune pathologie dans la base

**Solution** :
```bash
php artisan medical:generate --categories-pathologies=50
```

### Erreur "No symptomes found"
**Cause** : Aucun symptôme dans la base

**Solution** :
```bash
php artisan medical:generate --categories-symptomes=50
```

### Protocoles vides
**Cause** : Aucune prestation dans la base de données

**Solution** :
```bash
# Générer des prestations pour avoir des protocoles complets
php artisan categories-prestations:generate --prestations=100

# Ou continuer sans prestations (protocoles basiques)
```

## 📁 Fichiers impliqués

### Commandes
- `app/Console/Commands/GenerateAssistantConsultationCommand.php`

### Seeders
- `modules/referentiels/src/database/seeders/MassAssistantConsultationSeeder.php`

### Modèles
- `modules/referentiels/src/App/Models/AssistantConsultation.php`
- `modules/referentiels/src/App/Models/PropositionHypothese.php`
- `modules/referentiels/src/App/Models/Protocole.php`
- `modules/referentiels/src/App/Models/PrescriptionProtocole.php`
- `modules/referentiels/src/App/Models/ExamenProtocole.php`
- `modules/referentiels/src/App/Models/SoinProtocole.php`
- `modules/referentiels/src/App/Models/SourceProtocole.php`
- `modules/referentiels/src/App/Models/VersionProtocole.php`
- `modules/referentiels/src/App/Models/PropositionHypotheseSymptome.php`

### Services
- `modules/referentiels/src/App/Services/AssistantConsultationService.php`

## 💡 Conseils d'utilisation

### Pour les tests
```bash
# Petit volume pour tests rapides
php artisan assistant-consultations:generate --count=10
```

### Pour la démo
```bash
# Volume moyen pour démonstration
php artisan assistant-consultations:generate --count=25
```

### Pour le développement
```bash
# Gros volume pour tests de performance
php artisan assistant-consultations:generate --count=100 --batch=20
```

### Avec confirmation automatique
```bash
# Éviter la confirmation manuelle
echo "yes" | php artisan assistant-consultations:generate --count=50
```

## 🔄 Données générées

### Unicité garantie
- **Noms** : Générés avec préfixes et suffixes variés
- **Relations** : Pathologies, symptômes et prestations existants
- **Cohérence** : Liaisons logiques entre toutes les tables

### Cohérence des données
- **Relations** : Toutes les clés étrangères respectées
- **Statuts** : Cohérence entre actif/inactif
- **Ordres** : Numérotation séquentielle pour examens et soins

### Répartition équilibrée
- **Types de présomption** : Distribution réaliste
- **Niveaux de priorité** : Majoritairement NORMAL
- **Voies d'administration** : Majoritairement ORALE
- **Statuts actifs** : 90% des assistants actifs

## 🎯 Cas d'usage

### Développement d'IA médicale
- Génération de données d'entraînement
- Tests de logique de diagnostic
- Validation d'algorithmes de scoring

### Tests d'intégration
- Vérification des relations complexes
- Tests de performance avec gros volumes
- Validation des contraintes de base de données

### Démonstrations
- Données réalistes pour présentations
- Scénarios cliniques variés
- Protocoles de traitement complets
