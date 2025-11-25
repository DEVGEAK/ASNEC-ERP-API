<?php

require __DIR__.'/vendor/autoload.php';

use Asnec\Communication\App\Models\EmailConfiguration;

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== TEST DE CONFIGURATION EMAIL ===" . PHP_EOL . PHP_EOL;

$config = EmailConfiguration::getActive();

if ($config) {
    echo "✅ Configuration Active Trouvée" . PHP_EOL . PHP_EOL;

    echo "📋 INFORMATIONS GÉNÉRALES" . PHP_EOL;
    echo "ID: " . $config->id . PHP_EOL;
    echo "Entreprise: " . $config->company_name . PHP_EOL;
    echo "Email: " . $config->company_email . PHP_EOL;
    echo "Téléphone: " . $config->company_phone . PHP_EOL;
    echo PHP_EOL;

    echo "📧 TEMPLATES DE PROPOSITION" . PHP_EOL;
    echo "Sujet: " . $config->proposition_email_subject . PHP_EOL;
    echo PHP_EOL;
    echo "Corps:" . PHP_EOL;
    echo str_repeat("-", 60) . PHP_EOL;
    echo $config->proposition_email_body . PHP_EOL;
    echo str_repeat("-", 60) . PHP_EOL;
    echo PHP_EOL;

    echo "🏷️  VARIABLES DISPONIBLES" . PHP_EOL;
    echo "- {nom_complet} : Nom complet du lead" . PHP_EOL;
    echo "- {raison_sociale} : Raison sociale du tiers/entreprise" . PHP_EOL;
    echo "- {code_opportunite} : Code de l'opportunité" . PHP_EOL;
    echo "- {code_tiers} : Code du tiers" . PHP_EOL;
    echo PHP_EOL;

    echo "🎨 EXEMPLE DE REMPLACEMENT" . PHP_EOL;
    $variables = [
        'nom_complet' => 'Jean Dupont',
        'raison_sociale' => '',
        'code_opportunite' => 'OPP-2025-001',
        'code_tiers' => ''
    ];

    $subject = $config->proposition_email_subject;
    $body = $config->proposition_email_body;

    foreach ($variables as $key => $value) {
        $subject = str_replace('{' . $key . '}', $value, $subject);
        $body = str_replace('{' . $key . '}', $value, $body);
    }

    echo "Sujet après remplacement:" . PHP_EOL;
    echo "→ " . $subject . PHP_EOL;
    echo PHP_EOL;
    echo "Corps après remplacement:" . PHP_EOL;
    echo str_repeat("-", 60) . PHP_EOL;
    echo $body . PHP_EOL;
    echo str_repeat("-", 60) . PHP_EOL;

} else {
    echo "❌ Aucune configuration email active trouvée" . PHP_EOL;
    echo "Exécutez: php artisan db:seed --class=EmailConfigurationSeeder" . PHP_EOL;
}

echo PHP_EOL;
echo "=== FIN DU TEST ===" . PHP_EOL;
