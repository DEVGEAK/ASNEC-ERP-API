# Seeder Entreprises

## 📋 Description

Le seeder `EntrepriseSeeder` permet de créer des entreprises par défaut dans la base de données.

## 🚀 Exécution du seeder

### Méthode 1 : Via artisan db:seed

```bash
cd ASNEC-ERP-API
php artisan db:seed --class=Asnec\\Comptabilite\\Database\\Seeders\\EntrepriseSeeder
```

### Méthode 2 : Via tinker

```bash
cd ASNEC-ERP-API
php artisan tinker
```

Puis dans tinker :
```php
$seeder = new Asnec\Comptabilite\Database\Seeders\EntrepriseSeeder();
$seeder->run();
```

## 📊 Données créées

Le seeder crée 1 entreprise par défaut :

### ASNEC-IT
- **Identifiant** : ENT000001
- **Nom commercial** : ASNEC-IT
- **Raison sociale** : ASNEC Information Technology SARL
- **Capital social** : 10 000 000 XAF
- **Devise** : XAF
- **RCCM** : RCCM-YDE-2020-B-1234
- **NIF** : M012020123456Y
- **Régime fiscal** : Réel normal
- **Assujetti TVA** : Oui
- **Statut** : Actif

## ⚠️ Important

- Le seeder vérifie si des entreprises existent déjà
- Si des entreprises existent, le seeder s'arrête pour éviter les doublons
- Pour forcer la réexécution, il faut d'abord vider la table entreprises

## 🔄 Réinitialisation (si nécessaire)

Pour supprimer toutes les entreprises et réexécuter le seeder :

```bash
# Supprimer toutes les entreprises
php artisan tinker --execute="DB::table('entreprises')->truncate();"

# Réexécuter le seeder
php artisan db:seed --class=Asnec\\Comptabilite\\Database\\Seeders\\EntrepriseSeeder
```

## 📝 Note

- Les entreprises sont créées avec la devise par défaut **XAF** (Franc CFA)
- L'exercice fiscal est du 01-01 au 12-31 (12 mois)
- Toutes les entreprises sont actives par défaut
- Les champs `statut_juridique_id` et `secteur_activite_id` sont NULL (à compléter manuellement si nécessaire)


