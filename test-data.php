<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== DONNÉES DISPONIBLES ===\n\n";

// Tiers CLIENT
echo "TIERS CLIENT:\n";
$tiers = DB::table('tiers')->where('type', 'CLIENT')->first();
if ($tiers) {
    echo "  ID: {$tiers->id}\n";
    // Get all columns to see what's available
    $tiersArray = (array) $tiers;
    foreach ($tiersArray as $key => $value) {
        if (in_array($key, ['id', 'type', 'nom', 'name', 'raison_sociale', 'denomination'])) {
            echo "  {$key}: {$value}\n";
        }
    }
    echo "\n";
} else {
    echo "  Aucun tiers CLIENT trouvé\n\n";
}

// Prestations
echo "PRESTATIONS:\n";
$prestations = DB::table('prestations')->limit(3)->get();
foreach ($prestations as $prestation) {
    $label = $prestation->libelle ?? $prestation->designation ?? $prestation->nom ?? 'N/A';
    echo "  ID: {$prestation->id} - {$label}\n";
}
echo "\n";

// Moyens de paiement avec journal
echo "MOYENS DE PAIEMENT:\n";
$moyens = DB::table('moyen_paiement')->whereNotNull('journal_id')->whereNull('deleted_at')->limit(3)->get();
foreach ($moyens as $moyen) {
    $moyenName = $moyen->libelle ?? $moyen->name ?? $moyen->nom ?? 'N/A';
    echo "  ID: {$moyen->id} - {$moyenName} (Journal: {$moyen->journal_id})\n";
}
echo "\n";

// Taxes
echo "TAXES:\n";
$taxes = DB::table('taxes')->where('est_comptabilisable', true)->limit(3)->get();
foreach ($taxes as $taxe) {
    $taxeName = $taxe->libelle ?? $taxe->name ?? $taxe->nom ?? 'N/A';
    echo "  ID: {$taxe->id} - {$taxeName} (Taux: {$taxe->taux}%)\n";
}
echo "\n";

// Entreprise
echo "ENTREPRISE:\n";
$entreprise = DB::table('entreprises')->where('actif', true)->first();
if ($entreprise) {
    $entName = $entreprise->raison_sociale ?? $entreprise->name ?? $entreprise->nom ?? 'N/A';
    echo "  ID: {$entreprise->id}\n";
    echo "  Name: {$entName}\n\n";
} else {
    $entreprise = DB::table('entreprises')->first();
    if ($entreprise) {
        $entName = $entreprise->raison_sociale ?? $entreprise->name ?? $entreprise->nom ?? 'N/A';
        echo "  ID: {$entreprise->id}\n";
        echo "  Name: {$entName}\n\n";
    }
}
