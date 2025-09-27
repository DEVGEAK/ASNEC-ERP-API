# 🏥 Génération de Catégories et Prestations

## 🎯 Vue d'ensemble

Le système de génération de catégories et prestations permet de créer rapidement des données de test complètes pour le système de gestion médicale, incluant les catégories de prestations, les catégories de biens/services et les prestations avec des données réalistes.

## 🚀 Commande disponible

### Génération complète
```bash
# Génération avec valeurs par défaut
php artisan categories-prestations:generate

# Génération personnalisée
php artisan categories-prestations:generate --categories=20 --categories-biens=50 --prestations=200

# Forcer la génération même si des données existent
php artisan categories-prestations:generate --force

# Génération avec confirmation automatique
echo "yes" | php artisan categories-prestations:generate --categories=10 --categories-biens=30 --prestations=100
```

## 📋 Paramètres de la commande

### Options disponibles
- `--categories=N` : Nombre de catégories prestations à générer (défaut: 20)
- `--categories-biens=N` : Nombre de catégories biens/services à générer (défaut: 50)
- `--prestations=N` : Nombre de prestations à générer (défaut: 200)
- `--force` : Forcer la génération même si des données existent déjà

### Exemples d'utilisation
```bash
# Génération minimale pour tests
php artisan categories-prestations:generate --categories=5 --categories-biens=10 --prestations=30

# Génération massive pour développement
php artisan categories-prestations:generate --categories=50 --categories-biens=100 --prestations=500

# Génération spécialisée (beaucoup de prestations, peu de catégories)
php artisan categories-prestations:generate --categories=10 --categories-biens=20 --prestations=300
```

## 📊 Données générées

### 1. Catégories Prestations (Table `categorie_prestations`)

#### Informations générées
- **Code système** : Généré automatiquement format `CAT_PREST000001`
- **Code catégorie** : Code unique format `CAT###`
- **Nom** : Nom descriptif de la catégorie
- **Slug** : Généré automatiquement depuis le nom
- **Créateur** : Utilisateur existant assigné

#### Types de catégories prédéfinies
1. **Consultations** : Consultations généralistes, spécialisées, pédiatriques, gynécologiques
2. **Examens** : Examens biologiques, imagerie médicale, cardiologiques, neurologiques
3. **Soins** : Soins infirmiers, pansements, injections, soins post-opératoires
4. **Médicaments** : Médicaments génériques, spécialisés, vaccins, matériel médical
5. **Chirurgie** : Chirurgie générale, spécialisée, actes mineurs, blocs opératoires
6. **Hospitalisation** : Hospitalisation complète, de jour, soins intensifs, maternité
7. **Rééducation** : Kinésithérapie, rééducation fonctionnelle, orthophonie, ergothérapie
8. **Prévention** : Médecine préventive, dépistage, vaccinations, éducation sanitaire

### 2. Catégories Biens/Services (Table `categories_bien_services`)

#### Informations générées
- **Code système** : Généré automatiquement format `CBS000001`
- **Code catégorie** : Code unique format `CBS###`
- **Libellé** : Nom descriptif avec numéro unique
- **Type** : `BIEN` (35%) ou `SERVICE` (65%)
- **Tag** : `MEDICAL`, `PHARMACIE`, `TECHNIQUE`, `ADMINISTRATIF`
- **Description** : Description courte optionnelle
- **Statut** : Actif (85%) ou inactif (15%)
- **Hiérarchie** : 70% catégories principales, 30% sous-catégories

#### Types par tag
1. **MEDICAL** : Cardiologie, Neurologie, Pédiatrie, Gynécologie, Orthopédie, Dermatologie
2. **PHARMACIE** : Antibiotiques, Antalgiques, Anti-inflammatoires, Vitamines, Matériel de soins
3. **TECHNIQUE** : Maintenance équipements, Services informatiques, Nettoyage, Sécurité, Transport
4. **ADMINISTRATIF** : Admission patients, Gestion dossiers, Facturation, Assurance, Services sociaux

#### Types par nature
1. **BIEN** : Médicaments génériques, Matériel médical, Dispositifs médicaux, Consommables, Équipements
2. **SERVICE** : Consultations médicales, Examens laboratoire, Imagerie, Soins infirmiers, Actes chirurgicaux

### 3. Prestations (Table `prestations`)

#### Informations générées
- **Code système** : Généré automatiquement format `PREST000001`
- **Nom** : Nom réaliste selon le type (articles médicaux ou services)
- **Désignation commerciale** : Nom commercial optionnel
- **Description** : Description courte (6 mots maximum)
- **Prix** : Adapté au type (articles: 500-15000 FCFA, services: 2000-75000 FCFA)
- **Type** : `ARTICLE` (40%) ou `SERVICE` (60%)
- **Tag** : Adapté au type (MEDICAMENT/MATERIEL pour articles, EXAMEN/SOIN/CONSULTATION pour services)
- **Module** : `HEALTH` ou `ENTREPRISE`
- **Statut** : Active (80%) ou inactive (20%)
- **Vente** : Destinée vente (70%) ou usage interne (30%)
- **Acompte** : Autorisé (70%) ou non (30%)

#### Exemples d'articles générés
- **Médicaments** : Paracétamol 500mg, Amoxicilline 250mg, Ibuprofène 400mg
- **Matériel** : Seringue 5ml, Compresses stériles, Masque chirurgical, Gants latex

#### Exemples de services générés
- **Consultations** : Consultation généraliste, pédiatrique, cardiologique
- **Examens** : Examen sanguin complet, Radiographie thorax, Échographie abdominale
- **Soins** : Pansement plaie, Injection intramusculaire, Perfusion intraveineuse

## 📊 Statistiques générées

La commande affiche un résumé détaillé :

```
📊 Statistiques de génération :
   • Total catégories prestations : 34
   • Total catégories biens/services : 40
     - Catégories principales : 28 (70%)
     - Sous-catégories : 12 (30%)
     - Actives : 31 (77.5%)
   • Répartition par type :
     - BIEN : 14 (35%)
     - SERVICE : 26 (65%)
   • Total prestations : 120
     - Actives : 96 (80%)
     - Articles : 48 (40%)
     - Services : 72 (60%)
     - Destinées vente : 84 (70%)
   • Prix des prestations :
     - Min : 706 FCFA
     - Max : 74413 FCFA
     - Moyen : 24251 FCFA
```

## 🔧 Configuration technique

### Pré-requis
- **Utilisateurs** : Au moins 1 utilisateur existant
- **Base de données** : Connexion active
- **Tables** : `categorie_prestations`, `categories_bien_services`, `prestations`

### Processus de génération
1. **Vérifications préalables** automatiques
2. **Génération séquentielle** :
   - Catégories prestations (avec types prédéfinis)
   - Catégories biens/services (avec hiérarchie parent/enfant)
   - Prestations (liées aux catégories biens/services)
3. **Gestion des transactions** : Rollback automatique en cas d'erreur
4. **Statistiques finales** avec répartitions détaillées

### Contraintes respectées
- **Unicité** : Codes et libellés uniques garantis
- **Longueur** : Descriptions limitées pour respecter les contraintes DB
- **Relations** : Liens cohérents entre tables
- **Hiérarchie** : Structure parent/enfant pour les catégories biens/services

## 🎲 States des Factories

### CategoriePrestation Factory
```php
// Types spécialisés
CategoriePrestation::factory()->consultations()->create()
CategoriePrestation::factory()->examens()->create()
CategoriePrestation::factory()->soins()->create()
CategoriePrestation::factory()->medicaments()->create()
CategoriePrestation::factory()->chirurgie()->create()
CategoriePrestation::factory()->hospitalisation()->create()
CategoriePrestation::factory()->reeducation()->create()
CategoriePrestation::factory()->prevention()->create()
```

### CategoryBienService Factory
```php
// Types de base
CategoryBienService::factory()->bien()->create()
CategoryBienService::factory()->service()->create()

// États
CategoryBienService::factory()->active()->create()
CategoryBienService::factory()->inactive()->create()

// Spécialisations par tag
CategoryBienService::factory()->medical()->create()
CategoryBienService::factory()->pharmacie()->create()
CategoryBienService::factory()->technique()->create()
CategoryBienService::factory()->administratif()->create()

// Relations hiérarchiques
$parent = CategoryBienService::factory()->create();
CategoryBienService::factory()->enfantDe($parent)->create()

// Pour catégorie prestation spécifique
CategoryBienService::factory()->pourCategoriePrestation($categorie)->create()
```

### Prestation Factory
```php
// Types de base
Prestation::factory()->article()->create()
Prestation::factory()->service()->create()

// États
Prestation::factory()->active()->create()
Prestation::factory()->inactive()->create()
Prestation::factory()->destineVente()->create()
Prestation::factory()->nonDestineVente()->create()

// Spécialisations médicales
Prestation::factory()->consultation()->create()
Prestation::factory()->examen()->create()
Prestation::factory()->soin()->create()
Prestation::factory()->medicament()->create()
Prestation::factory()->materiel()->create()

// Prix spécialisés
Prestation::factory()->premium()->create()  // 50k-150k FCFA
Prestation::factory()->accessible()->create()  // 500-5k FCFA

// Modules
Prestation::factory()->health()->create()
Prestation::factory()->entreprise()->create()

// Acompte
Prestation::factory()->avecAcompte()->create()
Prestation::factory()->sansAcompte()->create()
```

## 🚨 Résolution de problèmes

### Erreur "No users found"
**Cause** : Aucun utilisateur dans la base

**Solution** :
```bash
php artisan db:seed --class=UserSeeder
```

### Erreur "Duplicate entry for libelle"
**Cause** : Contrainte d'unicité violée sur les libellés

**Solution appliquée** : Ajout d'un numéro unique automatique :
```php
'libelle' => $this->faker->randomElement([...]) . ' ' . $this->faker->randomNumber(3)
```

### Erreur "Data too long for column description"
**Cause** : Description trop longue

**Solution appliquée** : Utilisation de phrases courtes :
```php
'description' => $this->faker->optional(0.8)->sentence(6)
```

### Erreur "Column categorie_prestation_id not found"
**Cause** : Mauvaise relation dans le PrestationFactory

**Solution appliquée** : Utilisation de la bonne colonne :
```php
'categories_bien_service_id' => CategoryBienService::inRandomOrder()->first()?->id
```

## 📁 Fichiers impliqués

### Commandes
- `app/Console/Commands/GenerateCategoriesPrestationsCommand.php`

### Factories
- `modules/referentiels/src/database/factories/CategoriePrestationFactory.php`
- `modules/referentiels/src/database/factories/CategoryBienServiceFactory.php`
- `modules/referentiels/src/database/factories/PrestationFactory.php` (amélioré)

### Modèles
- `modules/referentiels/src/App/Models/CategoriePrestation.php`
- `modules/referentiels/src/App/Models/CategoryBienService.php`
- `modules/referentiels/src/App/Models/Prestation.php`

## 💡 Conseils d'utilisation

### Pour les tests unitaires
```bash
# Données minimales
php artisan categories-prestations:generate --categories=3 --categories-biens=5 --prestations=10
```

### Pour les tests d'intégration
```bash
# Volume moyen
php artisan categories-prestations:generate --categories=10 --categories-biens=20 --prestations=50
```

### Pour la démonstration
```bash
# Données complètes et réalistes
php artisan categories-prestations:generate --categories=20 --categories-biens=50 --prestations=200
```

### Pour le développement
```bash
# Gros volume pour tests de performance
php artisan categories-prestations:generate --categories=30 --categories-biens=80 --prestations=400
```

## 🔄 Relations et cohérence

### Hiérarchie des données
1. **CategoriePrestation** (niveau supérieur)
   ↓
2. **CategoryBienService** (appartient à une catégorie prestation)
   ↓
3. **Prestation** (appartient à une catégorie bien/service)

### Relations automatiques
- **Parent/Enfant** : 30% des catégories biens/services sont des sous-catégories
- **Liens cohérents** : Prestations automatiquement liées aux catégories existantes
- **Types correspondants** : Articles liés aux catégories BIEN, services aux catégories SERVICE

### Répartitions réalistes
- **Types prestations** : 40% articles / 60% services (réflète la réalité médicale)
- **Prix adaptés** : Articles moins chers que les services
- **Statuts** : 80% actif (usage normal), 20% inactif (maintenance/obsolète)
- **Vente** : 70% destiné vente (facturable), 30% usage interne

## 🏥 Intégration système

### Prêt pour facturation
- **Prix cohérents** : Gammes de prix réalistes selon les types
- **Acomptes** : 70% des prestations autorisent les acomptes
- **Modules** : Répartition HEALTH/ENTREPRISE pour différents contextes

### Données de test complètes
- **Catalogue riche** : Large gamme de prestations médicales
- **Hiérarchie complexe** : Structure multi-niveaux pour tests avancés
- **Volume important** : Support de génération massive pour tests de performance