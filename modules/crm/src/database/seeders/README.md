# 🌱 CRM Module Seeders

Ce dossier contient les seeders pour générer des données de test pour le module CRM.

## 📋 Utilisation

### Commande principale

Pour générer les données de test du module CRM :

```bash
php artisan crm:seed
```

### Options disponibles

#### 🗑️ Mode Fresh (Suppression puis création)
Pour vider toutes les tables CRM avant de générer de nouvelles données :

```bash
php artisan crm:seed --fresh
```

⚠️ **ATTENTION** : Cette option supprimera toutes les données CRM existantes !

## 📊 Données générées

Le seeder génère les données suivantes :

### 📌 Tables de référence
- **10 sources de leads** : Site Web, Réseaux Sociaux, SEO, Google Ads, etc.
- **12 secteurs d'activité** : IT, Santé, Finance, Commerce, Industrie, etc.
- **8 types d'activités** : Appel, Réunion, Email, Visite client, etc.
- **4 types de relance** : Commerciale, Devis, Paiement, Renouvellement
- **4 types de note** : Générale, Suivi, Importante, Compte-rendu
- **5 objets de relance** : Suivi devis, Prise de nouvelles, etc.
- **5 pays** : France, Belgique, Suisse, Canada, Luxembourg
- **9 villes** : Paris, Lyon, Marseille, Bruxelles, Genève, etc.

### 🎯 Données CRM principales
- **50 leads** avec des informations complètes
  - États variés : NOUVEAU, QUALIFIE, PROPOSITION, GAGNE, PERDU, STANDBY
  - Niveaux d'intérêt : FAIBLE, MOYEN, ELEVE
  - Tailles d'entreprise : TPE, PME, ETI, GE
  - Scores de qualification (0-100)

- **Assignations leads-agents** : 1 à 3 agents par lead
- **Notes** : 1 à 3 notes par lead (sur 20 leads)
- **Relances** : 1 à 2 relances par lead (sur 15 leads)
- **Activités CRM** : 1 à 3 activités par lead (sur 15 leads)
- **Contacts** : 1 à 2 contacts par lead (sur 20 leads)
- **Historique** : 3 à 5 entrées d'historique par lead (sur 10 leads)

## 🔄 Ordre d'exécution

Les données sont créées dans l'ordre suivant pour respecter les dépendances :

1. source_leads
2. secteur_activites_tiers
3. type_activites_tiers
4. type_relance_tiers
5. type_note_tiers
6. objet_relances
7. pays
8. villes
9. leads
10. leads_agents
11. notes
12. suivi_relances_tiers
13. activite_crm
14. lead_contacts
15. historique_leads

## 💡 Exemples d'utilisation

### Première installation
```bash
# Migrer la base de données
php artisan migrate

# Générer les données de test
php artisan crm:seed
```

### Réinitialisation complète
```bash
# Supprimer et recréer toutes les données CRM
php artisan crm:seed --fresh
```

### Développement
```bash
# Générer des données supplémentaires sans supprimer les existantes
php artisan crm:seed
```

## 📝 Notes importantes

- Les emails et téléphones générés sont fictifs
- Les agents sont récupérés depuis la table `users` (ceux qui ont un `agent_id`)
- Les dates sont générées de manière aléatoire dans le passé (jusqu'à 60 jours)
- Le `created_by` est fixé à 1 (utilisateur système)

## 🎨 Personnalisation

Pour personnaliser les données générées, modifiez le fichier `CrmSeeder.php` :
- Ajustez les tableaux de données (noms, entreprises, etc.)
- Modifiez les quantités générées (nombre de leads, notes, etc.)
- Changez les plages de dates aléatoires

## 🐛 Dépannage

### Erreur de clé étrangère
Si vous rencontrez des erreurs de clé étrangère :
1. Assurez-vous que les migrations sont à jour : `php artisan migrate`
2. Utilisez l'option `--fresh` pour réinitialiser : `php artisan crm:seed --fresh`

### Données manquantes
Si certaines données ne sont pas générées :
- Vérifiez que la table `users` contient des agents
- Consultez les logs Laravel pour plus de détails

## 📚 Structure du code

```
seeders/
├── CrmSeeder.php          # Seeder principal
└── README.md              # Ce fichier

Console/Commands/
└── SeedCrmCommand.php     # Commande Artisan
```

