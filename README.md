# APPLICATION DE GESTION HOSPITALIERE

#### STEP 1 : MISE EN PLACE DU SOCLE API

- Mise en place de la **BaseController** pour gérer les responses API
- Mise en place des exceptions dans le dossier bootsrap et le fichier app.php
- Mise en place du log dans le **conf/loggin.php**. Chercher **asnec-health**

#### SETP 2 : CONFERT DOCUMENTATION TECHNIQUE MODULE USER

- Toutes les procédures se trouves dans le fichier **Doc_Thecnique_Modules_Users.md**.

php artisan key:generate
php artisan passport:keys
  
Créer une commande de création d'une commande qui permet de créer un module

php artisan migrate:fresh --seed
php artisan referentiel:seed
php artisan passport:client --personal



php artisan patients:generate --count=300 --batch=100
php artisan receptions:generate --count=300 --batch=100
php artisan consultations:generate --count=300 --batch=100
php artisan rendezvous:generate --count=300 --batch=100
//php artisan rendezvous:generate --count=30 --force

php artisan queue:work --queue=sms-urgent,sms-high,sms,sms-low --verbose

GET /api/v1/budgetaire/documents-strategiques/elements?document_type=ctgmof&element_type=objectif

GET /api/v1/budgetaire/documents-strategiques/elements?document_type=pas&element_type=axe

GET /api/v1/budgetaire/documents-strategiques?type=pas
