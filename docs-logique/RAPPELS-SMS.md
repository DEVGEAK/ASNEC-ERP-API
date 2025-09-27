# 📱 Système de Rappels SMS Automatiques pour les Rendez-vous

## 🎯 Fonctionnalités

Le système envoie automatiquement des rappels SMS aux patients :

1. **Rappel à la date de rappel** : À 12h00, pour tous les rendez-vous dont la `date_rappel` est aujourd'hui
2. **Rappel le jour J** : À 07h00, pour tous les rendez-vous programmés aujourd'hui (`date_programme`)

## 🕐 Planning automatique

- **12h00** : Rappels pour la date de rappel (`rdv:send-reminders`)
- **07h00** : Rappels pour le jour du rendez-vous (`rdv:send-day-reminders`)

## 🛠️ Commandes disponibles

### 1. Rappels de date de rappel
```bash
# Envoi réel des SMS
php artisan rdv:send-reminders

# Mode test (affiche les messages sans les envoyer)
php artisan rdv:send-reminders --test
```

### 2. Rappels du jour J
```bash
# Envoi réel des SMS
php artisan rdv:send-day-reminders

# Mode test (affiche les messages sans les envoyer)
php artisan rdv:send-day-reminders --test
```

### 3. Voir les tâches planifiées
```bash
php artisan schedule:list
```

### 4. Tester le scheduler manuellement
```bash
php artisan schedule:run
```

## 📋 Critères de sélection des rendez-vous

### Pour les rappels de date de rappel (12h00)
- `date_rappel` = aujourd'hui
- `statut` = 'Prévu'
- Patient avec numéro de téléphone valide

### Pour les rappels du jour J (07h00)
- `date_programme` = aujourd'hui
- `statut` = 'Prévu'
- Patient avec numéro de téléphone valide

## 📱 Format des messages SMS

### Message de rappel (date de rappel)
```
Bonjour [Prénom], rappel de votre RDV avec [Médecin] le [Date] à [Heure] au service [Service]. Merci de confirmer votre présence.
```

### Message du jour J
```
Bonjour [Prénom], votre RDV avec [Médecin] est aujourd'hui à [Heure] au service [Service]. N'oubliez pas ! Bonne journée.
```

## 🚀 Activation en production

### 1. Lancer le scheduler Laravel
```bash
# Ajouter cette ligne au crontab (-e pour éditer)
crontab -e

# Ajouter cette ligne :
* * * * * cd /path/to/ASNEC-STOCK-API && php artisan schedule:run >> /dev/null 2>&1
```

### 2. Vérifier que les commandes sont enregistrées
```bash
php artisan list | grep rdv
```

Vous devriez voir :
- `rdv:send-reminders`
- `rdv:send-day-reminders`

## 🧪 Tests

### Test avec des données réelles
1. Créer un rendez-vous avec `date_rappel` = aujourd'hui
2. Lancer `php artisan rdv:send-reminders --test`
3. Vérifier que le message s'affiche

### Test du jour J
1. Créer un rendez-vous avec `date_programme` = aujourd'hui
2. Lancer `php artisan rdv:send-day-reminders --test`
3. Vérifier que le message s'affiche

## 📊 Monitoring et logs

### Logs des rappels
Les logs sont dans `storage/logs/laravel.log` avec les tags :
- `Rappel SMS envoyé` (succès)
- `Erreur envoi rappel SMS` (échec)

### Vérifier les logs
```bash
tail -f storage/logs/laravel.log | grep "rappel\|Rappel"
```

## ⚙️ Configuration

### Timezone
Les tâches sont configurées pour le timezone `Africa/Brazzaville`.

### Priorité des SMS
- Rappels de date de rappel : priorité normale
- Rappels du jour J : priorité haute

## 🔧 Dépannage

### Les commandes n'apparaissent pas
```bash
# Vider le cache
php artisan config:clear
php artisan cache:clear

# Relancer
php artisan list | grep rdv
```

### Les tâches ne se lancent pas automatiquement
1. Vérifier le crontab : `crontab -l`
2. Vérifier les logs cron : `tail -f /var/log/cron`
3. Tester manuellement : `php artisan schedule:run`

### Problèmes de SMS
1. Vérifier que le queue worker fonctionne
2. Vérifier les logs d'erreur SMS
3. Tester avec `--test` d'abord

## 📈 Statistiques

Chaque commande affiche un résumé :
- ✅ Nombre de SMS envoyés avec succès
- ❌ Nombre d'échecs
- 📱 Total de rendez-vous traités