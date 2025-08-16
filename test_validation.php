<?php

require_once 'vendor/autoload.php';
require_once 'bootstrap/app.php';

use Asnec\Stocks\App\Services\EntreeService;

try {
    $service = new EntreeService();
    echo "Tentative de validation de l'entrée ID 6...\n";
    
    $result = $service->validateEntree(6);
    echo "Succès ! Entrée validée.\n";
    
} catch (Exception $e) {
    echo "Erreur: " . $e->getMessage() . "\n";
    echo "Trace: " . $e->getTraceAsString() . "\n";
}