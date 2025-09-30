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

php artisan queue:work --queue=sms-urgent,sms-high,sms,sms-low --verbose

php artisan patients:generate --count=300 --batch=100

php artisan receptions:generate --count=300 --batch=100

php artisan rendezvous:generate --count=700 --batch=100

php artisan categories-prestations:generate --categories=100 --categories-biens=200 --prestations=1000

php artisan departments:generate --departments=200

php artisan create-module.php nomModule

php create-module-structure.php nomdumodule