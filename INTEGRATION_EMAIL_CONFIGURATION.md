# Intégration Configuration Email - Commande demo:entreprise

## 📋 Résumé

La configuration email avec les templates de proposition commerciale a été intégrée dans la commande `php artisan demo:entreprise`.

## ✅ Ce qui a été modifié

### 1. DemoEntrepriseSeeder.php
**Fichier** : `database/seeders/DemoEntrepriseSeeder.php`

**Modification** : Ajout de l'appel au `EmailConfigurationSeeder` à la ligne 1212-1220

```php
// 29. Configuration Email avec Templates de Proposition
$this->command->info('📧 Création de la configuration email...');
try {
    $emailConfigSeeder = new EmailConfigurationSeeder();
    $emailConfigSeeder->setCommand($this->command);
    $emailConfigSeeder->run();
} catch (\Exception $e) {
    $this->command->warn('⚠️  Erreur lors de la création de la configuration email : ' . $e->getMessage());
}
```

**Résumé mis à jour** : Ligne 1252 ajoutée
```php
$this->command->info('   • 1 configuration email avec templates de proposition');
```

### 2. DemoEntrepriseCommand.php
**Fichier** : `app/Console/Commands/DemoEntrepriseCommand.php`

**Modification** : Ajout dans la liste des données créées (ligne 59)
```php
$this->info('   • 1 configuration email avec templates de proposition');
```

## 🚀 Utilisation

### Créer toutes les données de démonstration (incluant la configuration email)

```bash
php artisan demo:entreprise
```

Ou avec l'option `--force` pour éviter la confirmation :

```bash
php artisan demo:entreprise --force
```

### Créer uniquement la configuration email

Si vous souhaitez créer uniquement la configuration email sans toutes les autres données :

```bash
php artisan db:seed --class=EmailConfigurationSeeder
```

## 📧 Configuration Créée

La commande crée automatiquement une configuration email complète avec :

### Informations Générales
- **Entreprise** : ASNEC SARL
- **Email** : contact@asnec.com
- **Téléphone** : +242 06 123 45 67
- **Adresse** : 123 Rue de l'Exemple, Brazzaville, Congo

### Templates de Proposition Commerciale

**Sujet :**
```
Proposition Commerciale - {code_opportunite}{code_tiers}
```

**Corps :**
```
Bonjour {nom_complet}{raison_sociale},

Nous avons le plaisir de vous transmettre notre proposition commerciale.

Vous trouverez en pièce jointe le détail de notre offre correspondant à
votre demande concernant {code_opportunite}{code_tiers}.

N'hésitez pas à nous contacter pour toute question ou précision.

Cordialement,
L'équipe ASNEC
```

### Variables Disponibles

| Variable | Description |
|----------|-------------|
| `{nom_complet}` | Nom complet du lead |
| `{raison_sociale}` | Raison sociale du tiers/entreprise |
| `{code_opportunite}` | Code de l'opportunité |
| `{code_tiers}` | Code du tiers |

### Apparence Email
- **Header** : Fond rouge foncé (#7F1D1D) avec logo
- **Footer** : Fond gris clair (#F3F4F6) avec informations entreprise
- **Réseaux sociaux** : Facebook, Twitter, LinkedIn, Instagram, YouTube
- **Largeur** : 600px centré

## 🔍 Vérification

Pour vérifier que la configuration a bien été créée :

```bash
php test-email-config.php
```

Ou via SQL :

```sql
SELECT id, company_name, proposition_email_subject, is_active
FROM email_configurations
WHERE is_active = 1;
```

## 📝 Résultat de la Commande

Lors de l'exécution de `php artisan demo:entreprise`, vous verrez :

```
📧 Création de la configuration email...
✅ Configuration email créée avec succès !
📧 Templates de proposition configurés avec les variables suivantes :
   - {nom_complet} : Nom complet du lead
   - {raison_sociale} : Raison sociale du tiers/entreprise
   - {code_opportunite} : Code de l'opportunité
   - {code_tiers} : Code du tiers
```

Et dans le résumé final :

```
📊 Résumé des données créées :
   ...
   • 1 configuration email avec templates de proposition
```

## ⚙️ Personnalisation

Pour modifier les templates après création, vous pouvez :

### Option 1 : Via SQL
```sql
UPDATE email_configurations
SET
  proposition_email_subject = 'Votre nouveau sujet avec {code_opportunite}',
  proposition_email_body = 'Votre nouveau message avec {nom_complet}'
WHERE is_active = 1;
```

### Option 2 : Via l'API
```
PUT /api/v1/communication/email/configuration/{id}
```

### Option 3 : Modifier le Seeder
Éditez le fichier `database/seeders/EmailConfigurationSeeder.php` et relancez :
```bash
php artisan db:seed --class=EmailConfigurationSeeder
```

## 📚 Documentation Complète

Pour plus d'informations sur l'utilisation des templates :
- Consultez `GUIDE_EMAIL_CONFIGURATION.md` - Guide détaillé
- Consultez `exemples-modification-templates.sql` - Exemples SQL

## ⚠️ Notes Importantes

1. **Une seule configuration active** : Chaque exécution du seeder désactive les configurations existantes et crée une nouvelle configuration active

2. **Gestion des erreurs** : Si la création de la configuration email échoue, la commande continue avec les autres données et affiche un avertissement

3. **Données de démonstration** : Cette configuration est optimisée pour les tests et démos. Adaptez-la selon vos besoins en production

## 🧪 Tests

Le seeder a été testé et validé :
- ✅ Création de la configuration email
- ✅ Templates avec variables
- ✅ Configuration activée par défaut
- ✅ Intégration dans demo:entreprise
- ✅ Gestion des erreurs

## 🔗 Fichiers Associés

- `database/seeders/EmailConfigurationSeeder.php` - Seeder configuration email
- `database/seeders/DemoEntrepriseSeeder.php` - Seeder principal
- `app/Console/Commands/DemoEntrepriseCommand.php` - Commande artisan
- `modules/communication/src/App/Models/EmailConfiguration.php` - Modèle
- `GUIDE_EMAIL_CONFIGURATION.md` - Documentation
- `exemples-modification-templates.sql` - Exemples SQL
- `test-email-config.php` - Script de test

## 📅 Date d'Intégration

Intégré le : 2025-11-25

## ✨ Avantages

- 🎯 Configuration email créée automatiquement avec les données de démo
- 📧 Templates prêts à l'emploi avec variables dynamiques
- 🔄 Pas de configuration manuelle nécessaire
- ✅ Système opérationnel dès la première utilisation
- 📝 Documentation complète fournie
