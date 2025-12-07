# Documentation Complète - Système d'Emails, SMS et Documents avec QRCode

## Projet: FRANCE-ETUDES-API

---

## Table des Matières

1. [Vue d'ensemble](#1-vue-densemble)
2. [Architecture des Jobs d'Envoi](#2-architecture-des-jobs-denvoi)
3. [Services de Communication](#3-services-de-communication)
4. [Génération de Documents avec QRCode](#4-génération-de-documents-avec-qrcode)
5. [Configuration et Queues](#5-configuration-et-queues)
6. [Flux Complets](#6-flux-complets)
7. [Guide d'Implémentation](#7-guide-dimplémentation)

---

## 1. Vue d'ensemble

### Technologies utilisées

**Pour les Emails et SMS:**
- Laravel Queue System (database/redis)
- Module Communication custom (Asnec\Communication)
- Providers: Brevo (emails), Wirepick (SMS)

**Pour les Documents avec QRCode:**
- `barryvdh/laravel-dompdf` (^3.1) - Génération de PDF
- `simplesoftwareio/simple-qrcode` (^4.2) - Génération de QRCode

### Structure du système

```
FRANCE-ETUDES-API/
├── app/
│   ├── Jobs/
│   │   └── NotificationSMS.php                     # Job SMS simple
│   ├── Services/
│   │   └── DocumentGeneratorService.php            # Service génération PDF + QRCode
│   └── Models/
│       ├── Attestation.php
│       ├── Compte.php
│       └── ...
├── modules/
│   ├── communication/
│   │   └── src/App/
│   │       ├── Jobs/
│   │       │   ├── SendEmailJob.php                # Job email principal
│   │       │   ├── SendSmsJob.php                  # Job SMS principal
│   │       │   ├── SendCampaignJob.php             # Job campagnes
│   │       │   └── ProcessScheduledJob.php         # Job communications planifiées
│   │       └── Services/
│   │           ├── CommunicationManager.php        # Orchestrateur principal
│   │           ├── EmailManager.php                # Gestion emails
│   │           ├── SmsManager.php                  # Gestion SMS
│   │           ├── EmailService.php                # Service métier email
│   │           └── SmsService.php                  # Service métier SMS
│   └── client/
│       └── src/App/Http/Controllers/
│           └── DemandeController.php               # Endpoint envoi documents
├── resources/views/documents/
│   ├── attestation-virement-irrevocable.blade.php  # Template PDF attestation
│   └── confirmation-ouverture-compte.blade.php     # Template PDF confirmation
└── config/
    ├── communication.php                           # Config communication
    ├── dompdf.php                                  # Config génération PDF
    └── queue.php                                   # Config queues
```

---

## 2. Architecture des Jobs d'Envoi

### 2.1. Job d'Envoi d'Email - SendEmailJob

**Fichier:** `modules/communication/src/App/Jobs/SendEmailJob.php`

**Configuration du Job:**
```php
class SendEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;              // 3 tentatives
    public $backoff = 120;          // 2 minutes entre tentatives
    public $timeout = 300;          // 5 minutes (600s si pièces jointes)
}
```

**Utilisation:**

```php
// Format array (recommandé)
dispatch(new SendEmailJob([
    'email' => 'user@example.com',
    'subject' => 'Votre attestation',
    'message' => 'Bonjour, veuillez trouver...',
    'template_code' => null,  // ou code d'un template
    'template_variables' => [],
    'options' => [
        'priority' => 'urgent',  // urgent|high|normal|low
        'delay' => 0,            // délai en secondes
        'attachments' => [
            [
                'path' => '/absolute/path/to/file.pdf',
                'name' => 'document.pdf',
                'mime' => 'application/pdf'
            ]
        ],
        'log_id' => 123  // ID du CommunicationLog
    ],
    'user_id' => auth()->id(),
    'lead_id' => 456,           // Optionnel pour CRM
    'opportunite_id' => 789     // Optionnel pour CRM
]))
->onQueue('email');  // ou email-urgent, email-high, email-low
```

**Queues disponibles:**
- `email` - Priorité normale (défaut)
- `email-urgent` - Priorité urgente (5 tentatives)
- `email-high` - Priorité haute (4 tentatives)
- `email-low` - Priorité basse (2 tentatives)

**Fonctionnalités:**
- ✅ Support des pièces jointes (max 25MB par fichier, max 10 fichiers)
- ✅ Validation automatique des emails et fichiers
- ✅ Intégration CRM (création d'activités)
- ✅ Callbacks de succès/échec
- ✅ Logging détaillé
- ✅ Nettoyage automatique des fichiers temporaires

---

### 2.2. Job d'Envoi de SMS - SendSmsJob

**Fichier:** `modules/communication/src/App/Jobs/SendSmsJob.php`

**Configuration du Job:**
```php
class SendSmsJob implements ShouldQueue
{
    public $tries = 3;
    public $maxExceptions = 2;
    public $backoff = [10, 30, 60];  // Délais progressifs: 10s, 30s, 60s
    public $timeout = 60;
}
```

**Utilisation:**

```php
dispatch(new SendSmsJob(
    recipient: '+33612345678',
    message: 'Votre code de confirmation: 1234',
    options: [
        'priority' => 'urgent',
        'log_id' => 123
    ],
    userId: auth()->id(),
    reference: 'CONFIRM-001'
))->onQueue('sms');
```

**Queues disponibles:**
- `sms` - Priorité normale
- `sms-urgent` - Priorité urgente
- `sms-high` - Priorité haute
- `sms-low` - Priorité basse

**Limites SMS:**
- Standard: 160 caractères
- Unicode: 70 caractères

---

### 2.3. Job de Campagne - SendCampaignJob

**Fichier:** `modules/communication/src/App/Jobs/SendCampaignJob.php`

**Configuration:**
```php
public $tries = 3;
public $backoff = 300;  // 5 minutes
public $timeout = 1800; // 30 minutes
```

**Utilisation:**

```php
dispatch(new SendCampaignJob(
    campaignId: 1,
    recipients: [
        ['email' => 'user1@example.com', 'phone' => '+33612345678'],
        ['email' => 'user2@example.com', 'phone' => '+33623456789'],
    ],
    batchSize: 50,              // Traite 50 destinataires par lot
    delayBetweenBatches: 30,    // 30 secondes entre chaque lot
    options: [
        'priority' => 'high'
    ]
))->onQueue('campaigns');
```

**Fonctionnalités:**
- Traitement par lots pour éviter la surcharge
- Délai configurable entre les lots
- Mise à jour automatique du statut de campagne
- Notifications admin en cas d'échec

---

### 2.4. Job de Communications Planifiées - ProcessScheduledJob

**Fichier:** `modules/communication/src/App/Jobs/ProcessScheduledJob.php`

**Configuration:**
```php
public $tries = 1;          // Pas de retry (job système)
public $timeout = 900;      // 15 minutes
```

**Utilisation:**

```php
// Généralement déclenché par un CRON
dispatch(new ProcessScheduledJob([
    'batch_size' => 100,
    'max_processing_time' => 600,
    'respect_working_hours' => true,
    'enable_metrics' => true
]))->onQueue('scheduled');
```

**Fonctionnalités:**
- Système de verrou pour éviter les exécutions concurrentes
- Respect des heures ouvrables
- Gestion des tentatives avec délais progressifs
- Nettoyage automatique des anciennes entrées (30 jours)

---

## 3. Services de Communication

### 3.1. CommunicationManager - Orchestrateur Principal

**Fichier:** `modules/communication/src/App/Services/CommunicationManager.php`

**Méthodes principales:**

#### Envoi simple
```php
$communicationManager = app(CommunicationManager::class);

// Email
$result = $communicationManager->send(
    channel: 'email',
    recipient: 'user@example.com',
    content: 'Votre message',
    options: [
        'subject' => 'Sujet de l\'email',
        'attachments' => [...]
    ]
);

// SMS
$result = $communicationManager->send(
    channel: 'sms',
    recipient: '+33612345678',
    content: 'Votre SMS'
);
```

#### Envoi depuis un template
```php
$result = $communicationManager->sendFromTemplate(
    channel: 'email',
    recipient: 'user@example.com',
    templateCode: 'WELCOME_EMAIL',
    variables: [
        'nom' => 'Dupont',
        'prenom' => 'Jean',
        'code_confirmation' => '1234'
    ]
);
```

#### Planification d'envoi
```php
$schedule = $communicationManager->schedule(
    channel: 'email',
    recipient: 'user@example.com',
    content: 'Message',
    scheduledAt: Carbon::now()->addHours(24),
    options: [
        'subject' => 'Rappel important'
    ]
);
```

#### Création de campagne
```php
$campaign = $communicationManager->createCampaign(
    name: 'Campagne Rentrée 2024',
    channel: 'email',
    recipients: [
        ['email' => 'user1@example.com'],
        ['email' => 'user2@example.com']
    ],
    templateCode: 'CAMPAGNE_RENTREE',
    scheduledAt: Carbon::parse('2024-09-01 10:00:00')
);
```

#### Envoi multi-canal
```php
$result = $communicationManager->sendMultiChannel(
    recipient: [
        'email' => 'user@example.com',
        'phone' => '+33612345678'
    ],
    content: [
        'email' => [
            'subject' => 'Notification importante',
            'body' => 'Contenu de l\'email'
        ],
        'sms' => 'Contenu du SMS'
    ]
);
```

---

### 3.2. EmailService - Service Métier Email

**Fichier:** `modules/communication/src/App/Services/EmailService.php`

**Utilisation:**

```php
$emailService = app(EmailService::class);

$result = $emailService->sendEmail([
    'to' => 'user@example.com',
    'subject' => 'Vos documents',
    'body' => '<h1>Bonjour</h1><p>Veuillez trouver...</p>',
    'content_type' => 'html',  // ou 'text'
    'cc' => ['cc@example.com'],
    'bcc' => ['bcc@example.com'],
    'attachments' => [
        [
            'path' => storage_path('app/public/documents/file.pdf'),
            'name' => 'document.pdf',
            'mime' => 'application/pdf'
        ]
    ],
    'lead_id' => 123,           // Optionnel
    'opportunite_id' => 456     // Optionnel
]);

// Retourne:
// ['status' => 'queued', 'log_id' => 789]
```

---

### 3.3. SmsService - Service Métier SMS

**Fichier:** `modules/communication/src/App/Services/SmsService.php`

**Utilisation:**

```php
$smsService = app(SmsService::class);

// SMS simple
$result = $smsService->sendSms(
    phone: '+33612345678',
    message: 'Votre code: 1234',
    userId: auth()->id()
);

// SMS depuis template
$result = $smsService->sendFromTemplate(
    phone: '+33612345678',
    templateCode: 'CODE_CONFIRMATION',
    variables: [
        'code' => '1234',
        'expiration' => '10 minutes'
    ]
);

// Calcul du nombre de SMS
$count = $smsService->calculateSmsCount('Message de test');
// Retourne: ['count' => 1, 'length' => 15, 'type' => 'standard']
```

---

## 4. Génération de Documents avec QRCode

### 4.1. DocumentGeneratorService

**Fichier:** `app/Services/DocumentGeneratorService.php`

**Utilisation:**

```php
$documentGenerator = app(DocumentGeneratorService::class);
$demande = Demande::with(['attestation', 'compte', 'etudiant'])->find($id);

// Générer les deux documents
$documents = $documentGenerator->generateBothDocuments($demande);

// Retourne:
// [
//     'attestation' => 'documents/attestations/attestation_virement_irrevocable_XXX.pdf',
//     'confirmation' => 'documents/confirmations/confirmation_ouverture_compte_XXX.pdf'
// ]
```

**Méthodes disponibles:**

```php
// Générer uniquement l'attestation
$path = $documentGenerator->generateAttestationPDF($demande);

// Générer uniquement la confirmation
$path = $documentGenerator->generateConfirmationPDF($demande);
```

---

### 4.2. Fonctionnement du QRCode

**Génération automatique:**
```php
private function generateQRCodeFile(string $data, string $prefix = 'qrcode'): string
{
    // Crée le dossier si nécessaire
    $qrcodeDir = storage_path('app/public/qrcodes');
    if (!file_exists($qrcodeDir)) {
        mkdir($qrcodeDir, 0755, true);
    }

    // Nom unique basé sur MD5 du contenu + timestamp
    $filename = $prefix . '_' . md5($data . time()) . '.svg';
    $filePath = $qrcodeDir . '/' . $filename;

    // Génération du QRCode en SVG
    $qrCodeImage = QrCode::format('svg')
        ->size(150)                 // Taille: 150x150 pixels
        ->margin(2)                 // Marge: 2 pixels
        ->errorCorrection('H')      // Correction d'erreur haute
        ->generate($data);

    file_put_contents($filePath, $qrCodeImage);

    return $filePath;  // Retourne le chemin absolu
}
```

**Paramètres du QRCode:**
- **Format:** SVG (pas de dépendance imagick/gd)
- **Taille:** 150x150 pixels
- **Marge:** 2 pixels
- **Correction d'erreur:** Haute (H) - tolère jusqu'à 30% de dégradation
- **Données encodées:** Numéro de document (n_document)

---

### 4.3. Templates Blade

#### Template Attestation de Virement Irrévocable

**Fichier:** `resources/views/documents/attestation-virement-irrevocable.blade.php`

**Variables disponibles:**
```php
$qr_code                // Chemin absolu du fichier SVG QRCode
$n_document_avi         // Numéro du document AVI
$nom_prenom             // Nom complet de l'étudiant
$montant_total          // Montant total formaté (ex: "12 000 €")
$montant_total_lettres  // Montant en lettres
$n_personnel            // Numéro personnel Revolut
$annee_academique       // Année académique (ex: "2024-2025")
$montant_mensuel        // Montant mensuel libéré
$duree_mois             // Durée du blocage (ex: "12 mois")
$n_compte               // Numéro de compte Revolut
$date_validite          // Date de validité (2 ans)
$date_creation          // Date de création du document
```

**Affichage du QRCode:**
```blade
@if(isset($qr_code) && !empty($qr_code) && file_exists($qr_code))
<div class="qr-code-container">
    <img src="{{ $qr_code }}" alt="QR Code - Document {{ $n_document_avi }}" />
</div>
@endif
```

**Styles CSS:**
```css
.qr-code-container {
    text-align: center;
    margin-bottom: 20px;
    padding-top: 10px;
}

.qr-code-container img {
    width: 150px;
    height: 150px;
}
```

---

#### Template Confirmation d'Ouverture de Compte

**Fichier:** `resources/views/documents/confirmation-ouverture-compte.blade.php`

**Variables disponibles:**
```php
$qr_code                // Chemin absolu du fichier SVG QRCode
$nom_prenom             // Nom complet
$date_solde             // Date du solde
$n_compte               // Numéro de compte Revolut
$n_document             // Numéro de document
$bic                    // Code BIC
$montant_depose         // Montant déposé
$duree_blocage          // Durée du blocage
$date_naissance         // Date de naissance
$date_ouverture         // Date d'ouverture du compte
$etablissement_accueil  // Établissement d'accueil
```

---

### 4.4. Contrôleur - Endpoint d'envoi des documents

**Fichier:** `modules/client/src/App/Http/Controllers/DemandeController.php`

**Endpoint:** `POST /api/demandes/{id}/send-documents`

**Exemple d'utilisation:**

```php
public function sendDocuments(int $id): JsonResponse
{
    try {
        // 1. Récupérer la demande
        $demande = Demande::with(['etudiant', 'attestation', 'compte'])->find($id);

        // 2. Validations
        if ($demande->type !== 'avi') {
            throw new Exception('Uniquement pour les demandes AVI');
        }

        if ($demande->statut !== 'traite') {
            throw new Exception('La demande doit être traitée');
        }

        // 3. Générer les documents avec QRCode
        $documents = $this->documentGenerator->generateBothDocuments($demande);

        // 4. Préparer les pièces jointes
        $attachments = [];

        $attestationPath = storage_path('app/public/' . $documents['attestation']);
        if (file_exists($attestationPath)) {
            $attachments[] = [
                'path' => $attestationPath,
                'name' => basename($documents['attestation']),
                'mime' => 'application/pdf',
            ];
        }

        $confirmationPath = storage_path('app/public/' . $documents['confirmation']);
        if (file_exists($confirmationPath)) {
            $attachments[] = [
                'path' => $confirmationPath,
                'name' => basename($documents['confirmation']),
                'mime' => 'application/pdf',
            ];
        }

        // 5. Envoyer l'email avec les PDF
        $emailResult = $this->emailService->sendEmail([
            'to' => $demande->etudiant->email,
            'subject' => 'Vos documents FRANCE ÉTUDES - Demande AVI',
            'body' => $this->buildEmailBody($demande),
            'content_type' => 'html',
            'attachments' => $attachments,
        ]);

        // 6. Envoyer SMS de notification
        $smsMessage = "Bonjour {$demande->etudiant->prenom}, vos documents AVI sont prêts. Consultez votre email.";
        $this->communicationManager->send(
            'sms',
            $demande->etudiant->telephone,
            $smsMessage
        );

        // 7. Retourner la réponse
        return $this->sendSuccessResponse(
            "Documents générés et envoyés avec succès",
            [
                'documents' => $documents,
                'email_sent' => true,
                'sms_sent' => true,
            ]
        );

    } catch (Exception $e) {
        return $this->sendErrorResponse($e);
    }
}
```

---

## 5. Configuration et Queues

### 5.1. Configuration des Queues

**Fichier:** `config/queue.php`

```php
return [
    'default' => env('QUEUE_CONNECTION', 'database'),

    'connections' => [
        'database' => [
            'driver' => 'database',
            'table' => 'jobs',
            'queue' => 'default',
            'retry_after' => 90,
            'after_commit' => false,
        ],

        'redis' => [
            'driver' => 'redis',
            'connection' => 'default',
            'queue' => env('REDIS_QUEUE', 'default'),
            'retry_after' => 90,
            'block_for' => null,
            'after_commit' => false,
        ],
    ],

    'failed' => [
        'driver' => env('QUEUE_FAILED_DRIVER', 'database-uuids'),
        'database' => env('DB_CONNECTION', 'mysql'),
        'table' => 'failed_jobs',
    ],
];
```

**Variables d'environnement (.env):**
```env
QUEUE_CONNECTION=database    # ou redis pour la production
REDIS_QUEUE=default
```

---

### 5.2. Configuration Communication

**Fichier:** `config/communication.php` et `modules/communication/src/config/communication.php`

```php
return [
    // Queues
    'queue' => [
        'enabled' => true,
        'connection' => env('QUEUE_CONNECTION', 'redis'),
        'default_queue' => 'communications',
        'failed_queue' => 'failed_communications',
        'max_attempts' => 3,
        'retry_delay' => 300,  // 5 minutes
        'timeout' => 60,
    ],

    // Canaux
    'channels' => [
        'email' => [
            'enabled' => env('EMAIL_ENABLED', true),
            'default_provider' => env('EMAIL_DEFAULT_PROVIDER', 'brevo'),
            'queue' => env('EMAIL_QUEUE', 'email'),
        ],
        'sms' => [
            'enabled' => env('SMS_ENABLED', true),
            'default_provider' => env('SMS_DEFAULT_PROVIDER', 'wirepick'),
            'queue' => env('SMS_QUEUE', 'sms'),
        ],
    ],

    // Providers Email
    'email' => [
        'providers' => [
            'brevo' => [
                'enabled' => env('BREVO_ENABLED', true),
                'api_key' => env('BREVO_API_KEY'),
                'sender_name' => env('BREVO_SENDER_NAME', 'FRANCE ÉTUDES'),
                'sender_email' => env('BREVO_SENDER_EMAIL'),
                'priority' => 1,
            ],
            'smtp' => [
                'enabled' => env('SMTP_ENABLED', false),
                'host' => env('MAIL_HOST'),
                'port' => env('MAIL_PORT'),
                'username' => env('MAIL_USERNAME'),
                'password' => env('MAIL_PASSWORD'),
                'encryption' => env('MAIL_ENCRYPTION', 'tls'),
                'priority' => 2,
            ],
        ],
    ],

    // Providers SMS
    'sms' => [
        'providers' => [
            'wirepick' => [
                'enabled' => env('WIREPICK_ENABLED', true),
                'api_key' => env('WIREPICK_API_KEY'),
                'sender' => env('WIREPICK_SENDER', 'FRANCEETUD'),
                'base_url' => env('WIREPICK_BASE_URL', 'https://api.wirepick.com'),
                'priority' => 1,
            ],
        ],
    ],

    // Limites de débit
    'rate_limiting' => [
        'enabled' => true,
        'global_limits' => [
            'per_minute' => 300,
            'per_hour' => 5000,
            'per_day' => 50000,
        ],
        'user_limits' => [
            'per_minute' => 10,
            'per_hour' => 100,
            'per_day' => 500,
        ],
    ],
];
```

**Variables d'environnement (.env):**
```env
# Email
EMAIL_ENABLED=true
EMAIL_DEFAULT_PROVIDER=brevo
EMAIL_QUEUE=email
BREVO_ENABLED=true
BREVO_API_KEY=your_api_key
BREVO_SENDER_NAME="FRANCE ÉTUDES"
BREVO_SENDER_EMAIL=noreply@france-etudes.fr

# SMS
SMS_ENABLED=true
SMS_DEFAULT_PROVIDER=wirepick
SMS_QUEUE=sms
WIREPICK_ENABLED=true
WIREPICK_API_KEY=your_api_key
WIREPICK_SENDER=FRANCEETUD
```

---

### 5.3. Configuration DomPDF

**Fichier:** `config/dompdf.php`

```php
return [
    'show_warnings' => false,
    'public_path' => null,
    'convert_entities' => true,
    'options' => [
        'font_dir' => storage_path('fonts'),
        'font_cache' => storage_path('fonts'),
        'temp_dir' => sys_get_temp_dir(),
        'chroot' => realpath(base_path()),
        'allowed_protocols' => [
            'data://' => ['rules' => []],
            'file://' => ['rules' => []],
            'http://' => ['rules' => []],
            'https://' => ['rules' => []],
        ],
        'pdf_backend' => 'CPDF',
        'default_paper_size' => 'a4',
        'default_paper_orientation' => 'portrait',
        'enable_php' => false,
        'enable_javascript' => true,
        'enable_remote' => true,
        'isRemoteEnabled' => true,
        'isHtml5ParserEnabled' => true,
    ],
];
```

---

### 5.4. Commandes Queue Worker

**Démarrer un worker:**
```bash
php artisan queue:work --queue=email,sms,campaigns,scheduled
```

**Démarrer plusieurs workers:**
```bash
# Worker 1: Emails urgents et normaux
php artisan queue:work --queue=email-urgent,email-high,email --tries=3 --timeout=600

# Worker 2: SMS urgents et normaux
php artisan queue:work --queue=sms-urgent,sms-high,sms --tries=3 --timeout=60

# Worker 3: Campagnes et communications planifiées
php artisan queue:work --queue=campaigns,scheduled --tries=3 --timeout=1800
```

**Monitoring:**
```bash
# Voir les jobs en attente
php artisan queue:monitor email,sms,campaigns

# Voir les jobs échoués
php artisan queue:failed

# Réessayer un job échoué
php artisan queue:retry [job_id]

# Réessayer tous les jobs échoués
php artisan queue:retry all

# Supprimer les jobs échoués
php artisan queue:flush
```

**Script de démarrage (Windows):** `start-queue-worker.bat`
```batch
@echo off
php artisan queue:work --queue=email,sms,campaigns,scheduled --tries=3 --timeout=600
```

---

## 6. Flux Complets

### 6.1. Flux d'envoi d'email simple

```
1. Application Code
   │
   ├─→ EmailService::sendEmail([...])
   │   ├─ Validation des données
   │   ├─ Création de CommunicationLog (statut: 'pending')
   │   └─ Dispatch SendEmailJob → Queue 'email'
   │
   └─→ Retourne immédiatement: ['status' => 'queued', 'log_id' => 123]

2. Queue Worker (arrière-plan)
   │
   ├─→ SendEmailJob::handle()
   │   ├─ Valide email et pièces jointes
   │   ├─ Appelle EmailManager::send()
   │   │   ├─ Sélectionne provider (Brevo)
   │   │   └─ Appel API Brevo
   │   ├─ Met à jour CommunicationLog (statut: 'sent' ou 'failed')
   │   ├─ Callbacks de succès/échec
   │   └─ Nettoyage fichiers temporaires
   │
   └─→ Si échec: Retry automatique (max 3 fois avec délai 120s)

3. En cas d'échec final
   │
   └─→ SendEmailJob::failed()
       ├─ Log l'erreur finale
       ├─ Met à jour CommunicationLog (statut: 'failed')
       └─ Notification admin (optionnel)
```

---

### 6.2. Flux de génération et envoi de documents avec QRCode

```
1. Client → POST /api/demandes/{id}/send-documents
   │
2. DemandeController::sendDocuments($id)
   │
   ├─→ Validation
   │   ├─ Type demande = 'avi'
   │   └─ Statut demande = 'traite'
   │
   ├─→ DocumentGeneratorService::generateBothDocuments($demande)
   │   │
   │   ├─→ generateAttestationPDF($demande)
   │   │   ├─ Récupère attestation + compte
   │   │   ├─ generateQRCodeFile($n_document, 'attestation')
   │   │   │   ├─ Crée dossier storage/app/public/qrcodes/
   │   │   │   ├─ Génère QRCode SVG (150x150, correction H)
   │   │   │   └─ Retourne chemin: storage/.../qrcodes/attestation_[hash].svg
   │   │   ├─ Prépare variables template
   │   │   ├─ Render: documents.attestation-virement-irrevocable
   │   │   ├─ DomPDF compile HTML → PDF
   │   │   └─ Stocke: storage/app/public/documents/attestations/attestation_virement_irrevocable_[n_doc].pdf
   │   │
   │   └─→ generateConfirmationPDF($demande)
   │       ├─ Récupère compte
   │       ├─ generateQRCodeFile($n_document, 'confirmation')
   │       │   └─ Retourne: storage/.../qrcodes/confirmation_[hash].svg
   │       ├─ Prépare variables template
   │       ├─ Render: documents.confirmation-ouverture-compte
   │       ├─ DomPDF compile HTML → PDF
   │       └─ Stocke: storage/app/public/documents/confirmations/confirmation_ouverture_compte_[n_doc].pdf
   │
   ├─→ Prépare pièces jointes (attestation.pdf + confirmation.pdf)
   │
   ├─→ EmailService::sendEmail([
   │   │   'to' => $etudiant->email,
   │   │   'subject' => 'Vos documents FRANCE ÉTUDES',
   │   │   'body' => '<html>...</html>',
   │   │   'attachments' => [attestation.pdf, confirmation.pdf]
   │   ])
   │   └─→ Dispatch SendEmailJob → Queue 'email'
   │
   ├─→ CommunicationManager::send('sms', $telephone, $message)
   │   └─→ Dispatch SendSmsJob → Queue 'sms'
   │
   └─→ Retourne JSON Response
       {
           "success": true,
           "message": "Documents générés et envoyés",
           "data": {
               "documents": {
                   "attestation": "documents/attestations/...",
                   "confirmation": "documents/confirmations/..."
               },
               "email_sent": true,
               "sms_sent": true
           }
       }

3. Queue Workers (arrière-plan)
   │
   ├─→ SendEmailJob traité
   │   └─ Email envoyé via Brevo avec PJ
   │
   └─→ SendSmsJob traité
       └─ SMS envoyé via Wirepick
```

---

### 6.3. Flux de campagne d'emails/SMS

```
1. Création de campagne
   │
   ├─→ CommunicationManager::createCampaign([...])
   │   ├─ Création de CommunicationCampaign en base
   │   └─ Dispatch SendCampaignJob → Queue 'campaigns'
   │
2. SendCampaignJob::handle()
   │
   ├─→ Récupère la campagne et destinataires
   │
   ├─→ Découpe en lots (batch_size = 50 par défaut)
   │
   ├─→ Pour chaque lot:
   │   ├─ Pour chaque destinataire du lot:
   │   │   ├─ Si canal = 'email': Dispatch SendEmailJob
   │   │   └─ Si canal = 'sms': Dispatch SendSmsJob
   │   │
   │   └─ Attendre delayBetweenBatches (30s par défaut)
   │
   └─→ Mise à jour statut campagne: 'completed' ou 'failed'
```

---

## 7. Guide d'Implémentation

### 7.1. Prérequis

**Composer:**
```bash
composer require barryvdh/laravel-dompdf
composer require simplesoftwareio/simple-qrcode
```

**Migration:**
```bash
php artisan migrate
```

**Permissions:**
```bash
chmod -R 775 storage/app/public
php artisan storage:link
```

---

### 7.2. Intégration dans un nouveau projet

#### Étape 1: Copier les fichiers

**Services:**
- `app/Services/DocumentGeneratorService.php`
- `modules/communication/src/App/Services/*`

**Jobs:**
- `modules/communication/src/App/Jobs/*`

**Templates:**
- `resources/views/documents/*.blade.php`

**Config:**
- `config/communication.php`
- `config/dompdf.php`

**Models:**
- `modules/communication/src/App/Models/CommunicationLog.php`
- `modules/communication/src/App/Models/CommunicationSchedule.php`
- `modules/communication/src/App/Models/CommunicationCampaign.php`

---

#### Étape 2: Configuration

**1. Fichier .env:**
```env
# Queue
QUEUE_CONNECTION=database

# Email
EMAIL_ENABLED=true
EMAIL_DEFAULT_PROVIDER=brevo
BREVO_API_KEY=your_api_key
BREVO_SENDER_NAME="Votre Nom"
BREVO_SENDER_EMAIL=noreply@votredomaine.fr

# SMS
SMS_ENABLED=true
SMS_DEFAULT_PROVIDER=wirepick
WIREPICK_API_KEY=your_api_key
WIREPICK_SENDER=VOTREAPP
```

**2. Publier les configs:**
```bash
php artisan vendor:publish --provider="Barryvdh\DomPDF\ServiceProvider"
```

**3. Créer les dossiers:**
```bash
mkdir -p storage/app/public/documents/attestations
mkdir -p storage/app/public/documents/confirmations
mkdir -p storage/app/public/qrcodes
chmod -R 775 storage/app/public
```

---

#### Étape 3: Utilisation basique

**Envoyer un email simple:**
```php
use Asnec\Communication\App\Services\EmailService;

$emailService = app(EmailService::class);

$result = $emailService->sendEmail([
    'to' => 'user@example.com',
    'subject' => 'Test Email',
    'body' => '<h1>Hello World</h1>',
    'content_type' => 'html',
]);
```

**Envoyer un SMS:**
```php
use Asnec\Communication\App\Services\SmsService;

$smsService = app(SmsService::class);

$result = $smsService->sendSms(
    phone: '+33612345678',
    message: 'Votre code: 1234'
);
```

**Générer un PDF avec QRCode:**
```php
use App\Services\DocumentGeneratorService;

$documentGenerator = app(DocumentGeneratorService::class);

// Créer vos propres méthodes similaires
$pdfPath = $documentGenerator->generateCustomPDF($data);
```

---

#### Étape 4: Démarrer les workers

**Development:**
```bash
php artisan queue:work --queue=email,sms --tries=3
```

**Production (avec Supervisor):**

Fichier: `/etc/supervisor/conf.d/laravel-worker.conf`
```ini
[program:laravel-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /path/to/artisan queue:work --queue=email,sms,campaigns,scheduled --tries=3 --timeout=600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=3
redirect_stderr=true
stdout_logfile=/path/to/storage/logs/worker.log
stopwaitsecs=3600
```

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start laravel-worker:*
```

---

### 7.3. Exemples d'utilisation avancée

#### Email avec template personnalisé

```php
$result = $communicationManager->sendFromTemplate(
    channel: 'email',
    recipient: 'user@example.com',
    templateCode: 'CONFIRMATION_INSCRIPTION',
    variables: [
        'nom' => $user->nom,
        'prenom' => $user->prenom,
        'date_inscription' => now()->format('d/m/Y'),
        'numero_dossier' => $dossier->numero,
    ],
    options: [
        'priority' => 'high',
        'attachments' => [
            [
                'path' => storage_path('app/documents/guide.pdf'),
                'name' => 'Guide_Etudiant.pdf',
                'mime' => 'application/pdf'
            ]
        ]
    ]
);
```

---

#### Campagne multi-canal

```php
$campaign = $communicationManager->createCampaign(
    name: 'Campagne Rentrée 2025',
    channel: 'email',
    recipients: User::where('status', 'active')->get()->map(function($user) {
        return [
            'email' => $user->email,
            'phone' => $user->telephone,
            'variables' => [
                'nom' => $user->nom,
                'prenom' => $user->prenom
            ]
        ];
    })->toArray(),
    templateCode: 'CAMPAGNE_RENTREE_2025',
    scheduledAt: Carbon::parse('2025-09-01 08:00:00'),
    options: [
        'batch_size' => 100,
        'delay_between_batches' => 60,
        'priority' => 'normal'
    ]
);
```

---

#### Génération de PDF personnalisé avec QRCode

**1. Créer un nouveau template Blade:**

`resources/views/documents/mon-document.blade.php`
```blade
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        .qr-code-container {
            text-align: center;
            margin: 20px 0;
        }
        .qr-code-container img {
            width: 150px;
            height: 150px;
        }
    </style>
</head>
<body>
    <h1>Mon Document</h1>

    @if(isset($qr_code) && !empty($qr_code) && file_exists($qr_code))
    <div class="qr-code-container">
        <img src="{{ $qr_code }}" alt="QR Code" />
    </div>
    @endif

    <p>Numéro: {{ $numero }}</p>
    <p>Date: {{ $date }}</p>
</body>
</html>
```

**2. Ajouter une méthode dans DocumentGeneratorService:**

```php
public function generateCustomPDF(array $data): ?string
{
    try {
        // Générer le QRCode
        $qrCodePath = $this->generateQRCodeFile($data['numero'], 'custom');

        // Préparer les variables
        $variables = [
            'qr_code' => $qrCodePath,
            'numero' => $data['numero'],
            'date' => $data['date'],
            // ... autres variables
        ];

        // Générer le PDF
        $pdf = Pdf::loadView('documents.mon-document', $variables)
            ->setPaper('a4', 'portrait')
            ->setOptions([
                'isRemoteEnabled' => true,
                'isHtml5ParserEnabled' => true,
            ]);

        // Nom du fichier
        $filename = 'custom_document_' . $data['numero'] . '.pdf';
        $relativePath = 'documents/custom/' . $filename;
        $fullPath = storage_path('app/public/' . $relativePath);

        // Créer le dossier si nécessaire
        $directory = dirname($fullPath);
        if (!file_exists($directory)) {
            mkdir($directory, 0755, true);
        }

        // Sauvegarder
        $pdf->save($fullPath);

        Log::channel('asnec-health')->info('✅ PDF custom généré', [
            'numero' => $data['numero'],
            'path' => $relativePath,
        ]);

        return $relativePath;

    } catch (\Exception $e) {
        Log::channel('asnec-health')->error('❌ Erreur génération PDF custom', [
            'error' => $e->getMessage(),
        ]);
        return null;
    }
}
```

**3. Utilisation:**

```php
$documentGenerator = app(DocumentGeneratorService::class);

$pdfPath = $documentGenerator->generateCustomPDF([
    'numero' => 'DOC-2025-001',
    'date' => now()->format('d/m/Y'),
]);

if ($pdfPath) {
    // Envoyer par email
    $emailService->sendEmail([
        'to' => 'user@example.com',
        'subject' => 'Votre document',
        'body' => 'Veuillez trouver ci-joint votre document.',
        'attachments' => [
            [
                'path' => storage_path('app/public/' . $pdfPath),
                'name' => basename($pdfPath),
                'mime' => 'application/pdf'
            ]
        ]
    ]);
}
```

---

### 7.4. Monitoring et debugging

**Logs disponibles:**
- `storage/logs/laravel.log` - Logs généraux
- `storage/logs/asnec-health.log` - Logs système de santé
- `storage/logs/communication.log` - Logs communications

**Vérifier le statut d'une communication:**
```php
$status = $communicationManager->checkStatus($logId);
// Retourne: ['status' => 'sent', 'sent_at' => '2024-12-04 10:30:00', ...]
```

**Statistiques:**
```php
$stats = $communicationManager->getStatistics(
    channel: 'email',
    startDate: Carbon::now()->subDays(7),
    endDate: Carbon::now()
);
// Retourne: ['total' => 1500, 'sent' => 1450, 'failed' => 50, 'pending' => 0]
```

**Diagnostic système:**
```php
$diagnostics = $communicationManager->getDiagnostics();
// Retourne un rapport complet du système
```

---

## 8. Conclusion

Ce système offre une solution complète et robuste pour:
- ✅ Envoi d'emails avec pièces jointes via queue
- ✅ Envoi de SMS via queue
- ✅ Génération de documents PDF avec QRCode
- ✅ Gestion de campagnes multi-canal
- ✅ Communications planifiées
- ✅ Rate limiting et monitoring
- ✅ Retry automatique en cas d'échec
- ✅ Intégration CRM
- ✅ Logging détaillé

**Points forts:**
- Architecture modulaire et extensible
- Support multi-providers
- Queues asynchrones pour performance
- Validation robuste des données
- Sécurité (masquage des données sensibles)
- Logging exhaustif pour debugging

**Pour aller plus loin:**
- Ajouter de nouveaux providers (Mailgun, Twilio, etc.)
- Créer des templates d'emails personnalisés
- Implémenter des webhooks de statut
- Ajouter des notifications en temps réel
- Créer un dashboard de monitoring

---

**Créé le:** 05/12/2024
**Version:** 1.0
**Projet source:** FRANCE-ETUDES-API
