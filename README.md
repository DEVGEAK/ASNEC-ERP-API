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


php artisan categories-prestations:generate --categories=100 --categories-biens=200 --prestations=100

php artisan articles-services:generate --articles=100 --services=100

php artisan patients:generate --count=300 --batch=100

php artisan receptions:generate --count=300 --batch=100

php artisan rendezvous:generate --count=700 --batch=100

php artisan departments:generate --departments=200

//Génération categorie plainte, symptome... et plainte et symptome
php artisan medical:generate --categories-symptomes=200 --categories-plaintes=200 --categories-pathologies=200 --batch=100


php artisan assistant-consultations:generate --count=100 --batch=20

php artisan consultations:generate --count=100 --batch=20 --force




# Génération par défaut (1 proposition par pathologie)
php artisan hypotheses:generate

  # Générer plusieurs propositions par pathologie
php artisan hypotheses:generate --propositions-per-pathology=3

  # Personnaliser le nombre de symptômes
php artisan hypotheses:generate --symptomes-min=5 --symptomes-max=12

  # Génération complète personnalisée
php artisan hypotheses:generate --propositions-per-pathology=2 --symptomes-min=4 --symptomes-max=10 --batch=100

  # Forcer la génération
php artisan hypotheses:generate --force

 # Génération par défaut (50 articles + 30 services)
  php artisan articles-services:generate

  # Génération personnalisée
  php artisan articles-services:generate --articles=100 --services=100

  # Ne générer que des articles
  php artisan articles-services:generate --articles=50 --services=0

  # Ne générer que des services
  php artisan articles-services:generate --articles=0 --services=30

  # Sans tarifications
  php artisan articles-services:generate --no-tarifications

  # Forcer la génération
  php artisan articles-services:generate --force

  php artisan articles-services:generate

php artisan create-module.php nomModule

php create-module-structure.php nomdumodule

php artisan db:seed --class="Asnec\Comptabilite\Database\Seeders\EntrepriseSeeder"


# Réinitialisation complète
php artisan crm:seed --fresh

# Ajout de données
php artisan crm:seed