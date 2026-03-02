# 📧 Intégration Brevo pour l'envoi d'emails - ASNEC ERP

## 📋 Vue d'ensemble

Ce document décrit l'intégration complète de **Brevo** (anciennement Sendinblue) comme provider d'emails dans l'ERP ASNEC. Le système permet l'envoi d'emails transactionnels et marketing avec support des pièces jointes, templates personnalisables et tracking avancé.

---

## ✨ Fonctionnalités

### 🎯 Fonctionnalités principales
- ✅ Envoi d'emails simples (texte ou HTML)
- ✅ Envoi en masse (bulk email)
- ✅ Support des pièces jointes (jusqu'à 25MB)
- ✅ Templates d'emails modifiables
- ✅ Tracking d'ouverture et de clics
- ✅ Tags pour catégorisation
- ✅ Intégration CRM pour les leads
- ✅ Interface de test pour l'équipe d'exploitation

### 🚀 Providers disponibles
1. **Brevo** (recommandé) - API transactionnelle avec tracking
2. **SMTP** - Fallback classique

---

## 🔧 Configuration

### 1. Clé API Brevo

La clé API est déjà configurée dans le système:
```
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
```

### 2. Fichiers de configuration

**Fichier**: `modules/communication/src/config/communication.php`

```php
'email_providers' => [
    'brevo' => [
        'enabled' => true,
        'priority' => 1,
        'config' => [
            'api_key' => env('BREVO_API_KEY'),
            'from_address' => env('BREVO_FROM_ADDRESS', 'noreply@asnec.cg'),
            'from_name' => env('BREVO_FROM_NAME', 'ASNEC ERP'),
        ],
    ],
],
```

### 3. Variables d'environnement (optionnel)

Vous pouvez surcharger la configuration dans le fichier `.env`:

```env
BREVO_ENABLED=true
BREVO_API_KEY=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
BREVO_FROM_ADDRESS=noreply@asnec.cg
BREVO_FROM_NAME="ASNEC ERP"
BREVO_REPLY_TO=contact@asnec.cg
```

---

## 📡 API Endpoints

### 🔍 Interface de test

**URL**: `GET /api/v1/communication/email-test`

Affiche tous les endpoints disponibles pour les tests.

### ✉️ Envoi d'emails

#### 1. Envoi simple

```http
POST /api/v1/communication/email/send-brevo
Content-Type: application/json
Authorization: Bearer {token}

{
  "to": "destinataire@example.com",
  "subject": "Sujet de l'email",
  "message": "<h1>Contenu HTML</h1><p>Message de test</p>",
  "content_type": "html",
  "tags": ["test", "crm"],
  "track_opens": true,
  "track_clicks": true
}
```

#### 2. Envoi en masse

```http
POST /api/v1/communication/email/send-bulk
Content-Type: application/json
Authorization: Bearer {token}

{
  "recipients": [
    "user1@example.com",
    "user2@example.com",
    "user3@example.com"
  ],
  "subject": "Newsletter ASNEC",
  "message": "<h2>Contenu de la newsletter</h2>",
  "content_type": "html",
  "batch_size": 50
}
```

#### 3. Envoi avec pièces jointes

```http
POST /api/v1/communication/email/send-brevo
Content-Type: application/json
Authorization: Bearer {token}

{
  "to": "client@example.com",
  "subject": "Proposition Commerciale",
  "message": "<p>Veuillez trouver ci-joint notre proposition</p>",
  "attachments": [
    {
      "path": "/path/to/file.pdf",
      "name": "Proposition_Commerciale.pdf"
    }
  ]
}
```

#### 4. Envoi avec template

```http
POST /api/v1/communication/email/send-with-template
Content-Type: application/json
Authorization: Bearer {token}

{
  "to": "lead@example.com",
  "template_code": "crm_bienvenue_lead",
  "variables": {
    "lead_entreprise": "Entreprise ABC",
    "lead_nom": "Dupont",
    "lead_prenom": "Jean",
    "lead_secteur": "Technologie"
  }
}
```

### 📊 CRM - Envoi aux leads

#### 1. Envoyer un email à un lead

```http
POST /api/v1/crm/leads/{leadId}/send-email
Content-Type: application/json
Authorization: Bearer {token}

{
  "subject": "Suivi de votre demande",
  "message": "<p>Bonjour, nous faisons suite à...</p>",
  "tags": ["suivi", "lead"]
}
```

#### 2. Envoyer avec template à un lead

```http
POST /api/v1/crm/leads/{leadId}/send-template-email
Content-Type: application/json
Authorization: Bearer {token}

{
  "template_code": "crm_suivi_lead",
  "variables": {
    "message_personnalise": "Votre projet nous intéresse beaucoup...",
    "agent_nom": "Marie Martin",
    "agent_email": "m.martin@asnec.cg",
    "agent_telephone": "+242 XX XXX XXX"
  }
}
```

#### 3. Envoyer une proposition commerciale

```http
POST /api/v1/crm/leads/{leadId}/send-proposal
Content-Type: application/json
Authorization: Bearer {token}

{
  "proposal_file": "/path/to/proposal.pdf",
  "subject": "Proposition Commerciale - Projet XYZ",
  "message": "<p>Message personnalisé...</p>"
}
```

#### 4. Envoi en masse à plusieurs leads

```http
POST /api/v1/crm/leads/send-bulk-email
Content-Type: application/json
Authorization: Bearer {token}

{
  "lead_ids": [1, 2, 3, 4, 5],
  "subject": "Nouvelle offre ASNEC",
  "message": "<h2>Découvrez notre nouvelle offre</h2>",
  "batch_size": 10
}
```

---

## 🧪 Tests pour l'équipe d'exploitation

### Interface de test complète

**URL de base**: `/api/v1/communication/email-test`

### 1. Test de connexion Brevo

```http
GET /api/v1/communication/email-test/test-connection?provider=brevo
```

**Résultat attendu**:
```json
{
  "success": true,
  "message": "Connexion réussie au provider brevo",
  "data": {
    "provider": "brevo",
    "status": "connected",
    "account_email": "votre@email.brevo",
    "plan_type": "free",
    "response_time_ms": 234.56
  }
}
```

### 2. Test email simple

```http
POST /api/v1/communication/email-test/test-simple
Content-Type: application/json

{
  "to": "test@example.com",
  "subject": "Test Email",
  "message": "Message de test",
  "provider": "brevo"
}
```

### 3. Test email HTML

```http
POST /api/v1/communication/email-test/test-html
Content-Type: application/json

{
  "to": "test@example.com"
}
```

### 4. Test envoi en masse

```http
POST /api/v1/communication/email-test/test-bulk
Content-Type: application/json

{
  "recipients": [
    "test1@example.com",
    "test2@example.com"
  ]
}
```

### 5. Test complet automatique

```http
GET /api/v1/communication/email-test/test-all?email=votre@email.com
```

Lance tous les tests automatiquement et retourne un rapport complet.

---

## 📝 Templates d'emails disponibles

Les templates sont définis dans: `modules/communication/src/config/email-templates.php`

### Templates CRM

| Code Template | Description | Variables requises |
|---------------|-------------|-------------------|
| `crm_bienvenue_lead` | Email de bienvenue nouveau lead | lead_entreprise, lead_nom, lead_prenom, lead_secteur |
| `crm_suivi_lead` | Email de suivi après contact | lead_entreprise, agent_nom, message_personnalise |
| `crm_proposition_commerciale` | Accompagnement proposition | lead_entreprise, budget_estimatif, agent_nom |
| `crm_relance_lead` | Relance lead inactif | lead_entreprise, lead_secteur, agent_nom |
| `crm_lead_gagne` | Confirmation client gagné | lead_entreprise, date_debut, agent_nom |
| `crm_lead_perdu` | Clôture lead perdu | lead_entreprise, agent_nom |

### Exemple d'utilisation d'un template

```php
use Asnec\Communication\App\Services\EmailManager;

$emailManager = app(EmailManager::class);

$result = $emailManager->sendFromTemplate(
    'client@example.com',
    'crm_bienvenue_lead',
    [
        'lead_entreprise' => 'ABC Corp',
        'lead_nom' => 'Dupont',
        'lead_prenom' => 'Jean',
        'lead_secteur' => 'Technologie'
    ],
    [
        'provider' => 'brevo',
        'tags' => ['crm', 'bienvenue']
    ]
);
```

---

## 🎨 Personnalisation des templates

### Modifier un template existant

1. Ouvrir le fichier: `modules/communication/src/config/email-templates.php`
2. Localiser le template à modifier
3. Modifier le contenu HTML dans la clé `'contenu'`
4. Sauvegarder le fichier

### Créer un nouveau template

Ajouter dans `email-templates.php`:

```php
'mon_nouveau_template' => [
    'code' => 'mon_nouveau_template',
    'nom' => 'Mon nouveau template',
    'description' => 'Description du template',
    'canal' => 'email',
    'sujet' => 'Sujet personnalisé - :variable',
    'contenu' => '
        <html>
        <body>
            <h1>Titre</h1>
            <p>Contenu avec :variable</p>
        </body>
        </html>
    ',
    'variables_requises' => ['variable']
],
```

---

## 📊 Tracking et statistiques

### Activer le tracking

Le tracking est activé par défaut pour Brevo. Pour le désactiver:

```json
{
  "track_opens": false,
  "track_clicks": false
}
```

### Consulter les statistiques

```http
GET /api/v1/communication/email/statistics?period=last_30_days
Authorization: Bearer {token}
```

### Vérifier le statut d'un email

```http
GET /api/v1/communication/email/status/{logId}
Authorization: Bearer {token}
```

---

## 🚨 Gestion d'erreurs

### Codes d'erreur courants

| Code | Description | Solution |
|------|-------------|----------|
| 401 | Clé API invalide | Vérifier BREVO_API_KEY |
| 400 | Email invalide | Vérifier le format de l'email |
| 429 | Limite de débit dépassée | Attendre ou réduire le batch_size |
| 500 | Erreur serveur Brevo | Consulter les logs |

### Logs

Les logs sont enregistrés dans:
- Laravel logs: `storage/logs/laravel.log`
- Communication logs: Table `communication_logs` en base de données

---

## 💡 Bonnes pratiques

### ✅ À faire

1. **Toujours tester** avec l'interface de test avant envoi en production
2. **Utiliser les tags** pour catégoriser vos emails
3. **Activer le tracking** pour mesurer l'engagement
4. **Limiter le batch_size** à 100 pour les envois en masse
5. **Utiliser les templates** pour maintenir une cohérence

### ❌ À éviter

1. Ne pas envoyer plus de 500 emails en une seule fois
2. Ne pas inclure de pièces jointes > 25MB
3. Ne pas oublier de tester la connexion Brevo régulièrement
4. Ne pas exposer la clé API dans le frontend

---

## 🔒 Sécurité

- ✅ Clé API stockée dans configuration serveur (jamais côté client)
- ✅ Validation des emails avant envoi
- ✅ Rate limiting activé
- ✅ Logs de toutes les opérations
- ✅ Masquage des emails dans les logs

---

## 📞 Support

### Ressources

- **Documentation Brevo**: https://developers.brevo.com/docs
- **Dashboard Brevo**: https://app.brevo.com
- **Logs système**: `/api/v1/communication/email/logs`

### Contacts

- **Équipe technique ASNEC**: tech@asnec.cg
- **Support Brevo**: support@brevo.com

---

## 🎯 Exemples d'utilisation

### Cas d'usage 1: Bienvenue nouveau lead

```php
POST /api/v1/crm/leads/123/send-template-email

{
  "template_code": "crm_bienvenue_lead",
  "variables": {
    "lead_entreprise": "TechStart",
    "lead_nom": "Martin",
    "lead_prenom": "Sophie",
    "lead_secteur": "IT"
  }
}
```

### Cas d'usage 2: Campagne newsletter

```php
POST /api/v1/crm/leads/send-bulk-email

{
  "lead_ids": [1, 2, 3, 4, 5, ...],
  "subject": "Newsletter ASNEC - Janvier 2025",
  "message": "<html>...contenu newsletter...</html>",
  "batch_size": 50
}
```

### Cas d'usage 3: Proposition avec PDF

```php
POST /api/v1/crm/leads/456/send-proposal

{
  "proposal_file": "/storage/proposals/proposition_456.pdf",
  "subject": "Proposition Commerciale - Projet Digital",
  "message": "<p>Veuillez trouver notre proposition...</p>"
}
```

---

## ✅ Checklist de déploiement

- [ ] Vérifier la clé API Brevo
- [ ] Tester la connexion: `GET /email-test/test-connection`
- [ ] Envoyer un email de test: `POST /email-test/test-simple`
- [ ] Vérifier les templates dans `email-templates.php`
- [ ] Tester l'envoi CRM: `POST /crm/leads/{id}/send-email`
- [ ] Vérifier les logs: `GET /email/logs`
- [ ] Former l'équipe d'exploitation

---

**Version**: 1.0.0
**Date**: 02/11/2025
**Auteur**: Équipe Technique ASNEC
