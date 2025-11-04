<?php

/**
 * Script de synchronisation des compteurs d'activités et relances
 *
 * Ce script recalcule tous les compteurs nombre_activite_planifie, nombre_activite_realise,
 * nombre_relance_planifie et nombre_relance_realise pour tous les leads et opportunités
 * en fonction des statuts réels des activités et relances.
 *
 * À exécuter après la mise à jour de la logique des compteurs.
 *
 * Usage: php artisan tinker
 * Then: include 'modules/crm/src/database/scripts/sync_compteurs_activites_relances.php';
 */

use Asnec\Crm\App\Models\Lead;
use Asnec\Crm\App\Models\Opportunite;
use Asnec\Crm\App\Models\ActiviteCrm;
use Asnec\Crm\App\Models\SuiviRelanceTiers;

echo "========================================\n";
echo "Synchronisation des compteurs d'activités et relances\n";
echo "========================================\n\n";

// 1. SYNCHRONISATION DES LEADS
echo "1. Synchronisation des compteurs pour les LEADS...\n";

$leads = Lead::all();
$leadsCount = $leads->count();
echo "   -> {$leadsCount} leads à traiter\n";

foreach ($leads as $lead) {
    // Compter les activités
    $activitesPlanifiees = ActiviteCrm::where('lead_id', $lead->id)
        ->whereIn('statut', ['PLANIFIE', 'EN_COURS'])
        ->count();

    $activitesRealisees = ActiviteCrm::where('lead_id', $lead->id)
        ->where('statut', 'TERMINE')
        ->count();

    // Compter les relances
    $relancesPlanifiees = SuiviRelanceTiers::where('lead_id', $lead->id)
        ->whereIn('statut', ['PLANIFIE', 'REPORTE'])
        ->count();

    $relancesRealisees = SuiviRelanceTiers::where('lead_id', $lead->id)
        ->where('statut', 'REALISE')
        ->count();

    // Mettre à jour le lead
    $lead->update([
        'nombre_activite_planifie' => $activitesPlanifiees,
        'nombre_activite_realise' => $activitesRealisees,
        'nombre_relance_planifie' => $relancesPlanifiees,
        'nombre_relance_realise' => $relancesRealisees,
    ]);

    echo "   ✓ Lead #{$lead->id}: " .
         "Activités ({$activitesPlanifiees} planifiées, {$activitesRealisees} réalisées) | " .
         "Relances ({$relancesPlanifiees} planifiées, {$relancesRealisees} réalisées)\n";
}

echo "\n";

// 2. SYNCHRONISATION DES OPPORTUNITÉS
echo "2. Synchronisation des compteurs pour les OPPORTUNITÉS...\n";

$opportunites = Opportunite::all();
$opportunitesCount = $opportunites->count();
echo "   -> {$opportunitesCount} opportunités à traiter\n";

foreach ($opportunites as $opportunite) {
    // Compter les activités
    $activitesPlanifiees = ActiviteCrm::where('opportunite_id', $opportunite->id)
        ->whereIn('statut', ['PLANIFIE', 'EN_COURS'])
        ->count();

    $activitesRealisees = ActiviteCrm::where('opportunite_id', $opportunite->id)
        ->where('statut', 'TERMINE')
        ->count();

    // Compter les relances
    $relancesPlanifiees = SuiviRelanceTiers::where('opportunite_id', $opportunite->id)
        ->whereIn('statut', ['PLANIFIE', 'REPORTE'])
        ->count();

    $relancesRealisees = SuiviRelanceTiers::where('opportunite_id', $opportunite->id)
        ->where('statut', 'REALISE')
        ->count();

    // Mettre à jour l'opportunité
    $opportunite->update([
        'nombre_activite_planifie' => $activitesPlanifiees,
        'nombre_activite_realise' => $activitesRealisees,
        'nombre_relance_planifie' => $relancesPlanifiees,
        'nombre_relance_realise' => $relancesRealisees,
    ]);

    echo "   ✓ Opportunité #{$opportunite->id}: " .
         "Activités ({$activitesPlanifiees} planifiées, {$activitesRealisees} réalisées) | " .
         "Relances ({$relancesPlanifiees} planifiées, {$relancesRealisees} réalisées)\n";
}

echo "\n";
echo "========================================\n";
echo "✅ Synchronisation terminée avec succès!\n";
echo "========================================\n";
echo "Résumé:\n";
echo "  - {$leadsCount} leads synchronisés\n";
echo "  - {$opportunitesCount} opportunités synchronisées\n";
echo "\n";
echo "Les compteurs ont été recalculés selon les règles:\n";
echo "  Activités planifiées = statuts PLANIFIE + EN_COURS\n";
echo "  Activités réalisées  = statut TERMINE\n";
echo "  Relances planifiées  = statuts PLANIFIE + REPORTE\n";
echo "  Relances réalisées   = statut REALISE\n";
echo "  (Les statuts ANNULE ne sont pas comptés)\n";
