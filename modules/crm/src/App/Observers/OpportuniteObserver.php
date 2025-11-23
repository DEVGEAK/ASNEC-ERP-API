<?php

namespace Asnec\Crm\App\Observers;

use Asnec\Crm\App\Models\Opportunite;
use Asnec\Crm\App\Models\Lead;
use Asnec\Crm\App\Models\Tiers;
use Asnec\Crm\App\Models\HistoriqueOpportunite;
use Exception;
use Carbon\Carbon;

class OpportuniteObserver
{
    /**
     * Handle the Opportunite "creating" event.
     *
     * VALIDATION & SYNCHRONISATION À LA CRÉATION
     */
    public function creating(Opportunite $opportunite): void
    {
        // 1. VALIDATION EXCLUSIVE : lead_id OU tiers_id
        $this->validateLeadOrTiers($opportunite);

        // 2. SYNCHRONISATION AUTOMATIQUE DEPUIS LEAD
        $this->syncFromLead($opportunite);

        // 3. SYNCHRONISATION AUTOMATIQUE DEPUIS TIERS
        $this->syncFromTiers($opportunite);

        // 4. VALIDATION MÉTIER
        $this->validateBusinessRules($opportunite);
    }

    /**
     * Handle the Opportunite "created" event.
     *
     * ENREGISTREMENT DE LA CRÉATION DANS L'HISTORIQUE
     */
    public function created(Opportunite $opportunite): void
    {
        // Construction de la description détaillée
        $description = "Opportunité créée : " . ($opportunite->nom_opportunite ?? 'Sans titre');
        
        $details = [];
        if ($opportunite->budget_estimatif) {
            $details[] = "Budget : " . number_format($opportunite->budget_estimatif, 2, ',', ' ') . ' €';
        }
        if ($opportunite->categorieOpportunite) {
            $details[] = "Catégorie : " . $opportunite->categorieOpportunite->name;
        }
        if ($opportunite->etape_pipeline) {
            $details[] = "Étape : " . $opportunite->etape_pipeline;
        }
        if ($opportunite->priorite) {
            $details[] = "Priorité : " . $opportunite->priorite;
        }
        if ($opportunite->probabilite) {
            $details[] = "Probabilité : " . $opportunite->probabilite . "%";
        }
        if ($opportunite->date_cloture_prevue) {
            $details[] = "Clôture prévue : " . date('d/m/Y', strtotime($opportunite->date_cloture_prevue));
        }
        
        if (!empty($details)) {
            $description .= " - " . implode(", ", $details);
        }
        
        HistoriqueOpportunite::log(
            $opportunite->id,
            'opportunite_created',
            $description,
            null,
            null,
            [
                'entity_type' => 'opportunite',
                'entity_id' => $opportunite->id,
                'nom_opportunite' => $opportunite->nom_opportunite,
                'budget_estimatif' => $opportunite->budget_estimatif,
                'budget_valide' => $opportunite->budget_valide,
                'categorie_opportunite_id' => $opportunite->categorie_opportunite_id,
                'categorie_opportunite' => $opportunite->categorieOpportunite ? $opportunite->categorieOpportunite->name : null,
                'etape_pipeline' => $opportunite->etape_pipeline,
                'priorite' => $opportunite->priorite,
                'probabilite' => $opportunite->probabilite,
                'date_cloture_prevue' => $opportunite->date_cloture_prevue,
                'lead_id' => $opportunite->lead_id,
                'tiers_id' => $opportunite->tiers_id,
            ]
        );

        // Enregistrer aussi dans l'historique du lead si lié
        if ($opportunite->lead_id) {
            \Asnec\Crm\App\Models\HistoriqueLead::log(
                $opportunite->lead_id,
                'opportunite_created',
                "Opportunité créée : " . ($opportunite->nom_opportunite ?? 'Sans titre'),
                [
                    'entity_type' => 'opportunite',
                    'entity_id' => $opportunite->id,
                    'nom_opportunite' => $opportunite->nom_opportunite,
                    'budget_estimatif' => $opportunite->budget_estimatif,
                ]
            );
        }
    }

    /**
     * Handle the Opportunite "updating" event.
     *
     * VALIDATION & SYNCHRONISATION À LA MISE À JOUR
     */
    public function updating(Opportunite $opportunite): void
    {
        // 1. BLOQUER MODIFICATION SI OPPORTUNITÉ PERDUE
        if ($opportunite->getOriginal('etape_pipeline') === 'PERDU'
            && $opportunite->isDirty()
            && !$opportunite->isDirty('etape_pipeline')) {
            throw new Exception("Impossible de modifier une opportunité perdue. Réactivez-la d'abord.");
        }

        // 2. VALIDATION EXCLUSIVE : lead_id OU tiers_id
        if ($opportunite->isDirty(['lead_id', 'tiers_id'])) {
            $this->validateLeadOrTiers($opportunite);
        }

        // 3. VALIDATION MÉTIER
        $this->validateBusinessRules($opportunite);

        // 4. SYNCHRONISATION BIDIRECTIONNELLE LEAD
        if ($opportunite->isDirty('etape_pipeline')) {
            $this->syncToLead($opportunite);
        }
    }

    /**
     * Handle the Opportunite "updated" event.
     *
     * ENREGISTREMENT DANS L'HISTORIQUE
     */
    public function updated(Opportunite $opportunite): void
    {
        // Logger les changements importants
        if ($opportunite->wasChanged('etape_pipeline')) {
            $description = "Changement d'étape : " . $opportunite->getOriginal('etape_pipeline') . " → " . $opportunite->etape_pipeline;

            if ($opportunite->etape_pipeline === 'GAGNE') {
                $description .= " - Opportunité GAGNÉE ! 🎉";
            } elseif ($opportunite->etape_pipeline === 'PERDU') {
                $description .= " - Opportunité perdue";
            }

            HistoriqueOpportunite::log(
                $opportunite->id,
                'changement_etape',
                $description,
                null,
                null,
                [
                    'entity_type' => 'opportunite',
                    'entity_id' => $opportunite->id,
                    'ancienne_etape' => $opportunite->getOriginal('etape_pipeline'),
                    'nouvelle_etape' => $opportunite->etape_pipeline,
                    'probabilite' => $opportunite->probabilite,
                    'raison_perte_id' => $opportunite->raison_perte_id,
                ]
            );

            // Logger aussi dans l'historique du lead si lié
            if ($opportunite->lead_id) {
                \Asnec\Crm\App\Models\HistoriqueLead::log(
                    $opportunite->lead_id,
                    'opportunite_etape_changed',
                    "Opportunité #{$opportunite->id} : " . $description,
                    [
                        'entity_type' => 'opportunite',
                        'entity_id' => $opportunite->id,
                        'etape' => $opportunite->etape_pipeline,
                    ]
                );
            }
        }

        // Logger le changement de budget estimatif
        if ($opportunite->wasChanged('budget_estimatif')) {
            $ancienBudget = number_format($opportunite->getOriginal('budget_estimatif'), 2, ',', ' ') . ' €';
            $nouveauBudget = number_format($opportunite->budget_estimatif, 2, ',', ' ') . ' €';
            $description = "Modification du budget estimatif : " . $ancienBudget . " → " . $nouveauBudget;

            HistoriqueOpportunite::log(
                $opportunite->id,
                'modification_budget_estimatif',
                $description,
                null,
                null,
                [
                    'entity_type' => 'opportunite',
                    'entity_id' => $opportunite->id,
                    'ancien_budget' => $opportunite->getOriginal('budget_estimatif'),
                    'nouveau_budget' => $opportunite->budget_estimatif,
                ]
            );
        }

        // Logger le changement de budget validé
        if ($opportunite->wasChanged('budget_valide')) {
            $ancienBudget = $opportunite->getOriginal('budget_valide') 
                ? number_format($opportunite->getOriginal('budget_valide'), 2, ',', ' ') . ' €'
                : 'Non défini';
            $nouveauBudget = $opportunite->budget_valide 
                ? number_format($opportunite->budget_valide, 2, ',', ' ') . ' €'
                : 'Non défini';
            $description = "Modification du budget validé : " . $ancienBudget . " → " . $nouveauBudget;

            HistoriqueOpportunite::log(
                $opportunite->id,
                'modification_budget_valide',
                $description,
                null,
                null,
                [
                    'entity_type' => 'opportunite',
                    'entity_id' => $opportunite->id,
                    'ancien_budget' => $opportunite->getOriginal('budget_valide'),
                    'nouveau_budget' => $opportunite->budget_valide,
                ]
            );
        }

        // Logger le changement de priorité
        if ($opportunite->wasChanged('priorite')) {
            $description = "Changement de priorité : " . ($opportunite->getOriginal('priorite') ?? 'Non définie') . " → " . ($opportunite->priorite ?? 'Non définie');

            HistoriqueOpportunite::log(
                $opportunite->id,
                'modification_priorite',
                $description,
                null,
                null,
                [
                    'entity_type' => 'opportunite',
                    'entity_id' => $opportunite->id,
                    'ancienne_priorite' => $opportunite->getOriginal('priorite'),
                    'nouvelle_priorite' => $opportunite->priorite,
                ]
            );
        }

        // Logger le changement de probabilité
        if ($opportunite->wasChanged('probabilite')) {
            $description = "Modification de la probabilité : " . $opportunite->getOriginal('probabilite') . "% → " . $opportunite->probabilite . "%";

            HistoriqueOpportunite::log(
                $opportunite->id,
                'modification_probabilite',
                $description,
                null,
                null,
                [
                    'entity_type' => 'opportunite',
                    'entity_id' => $opportunite->id,
                    'ancienne_probabilite' => $opportunite->getOriginal('probabilite'),
                    'nouvelle_probabilite' => $opportunite->probabilite,
                ]
            );
        }

        // Logger le changement de catégorie d'opportunité
        if ($opportunite->wasChanged('categorie_opportunite_id')) {
            $ancienneCategorie = $opportunite->getOriginal('categorie_opportunite_id') 
                ? \Asnec\Crm\App\Models\CategorieOpportunite::find($opportunite->getOriginal('categorie_opportunite_id'))?->name 
                : 'Aucune';
            $nouvelleCategorie = $opportunite->categorieOpportunite?->name ?? 'Aucune';
            $description = "Modification de la catégorie d'opportunité : " . $ancienneCategorie . " → " . $nouvelleCategorie;

            HistoriqueOpportunite::log(
                $opportunite->id,
                'modification_categorie',
                $description,
                null,
                null,
                [
                    'entity_type' => 'opportunite',
                    'entity_id' => $opportunite->id,
                    'ancien_categorie_opportunite_id' => $opportunite->getOriginal('categorie_opportunite_id'),
                    'nouveau_categorie_opportunite_id' => $opportunite->categorie_opportunite_id,
                ]
            );
        }

        // Logger le changement de date de clôture prévue
        if ($opportunite->wasChanged('date_cloture_prevue')) {
            $ancienneDate = $opportunite->getOriginal('date_cloture_prevue') 
                ? date('d/m/Y', strtotime($opportunite->getOriginal('date_cloture_prevue')))
                : 'Non définie';
            $nouvelleDate = $opportunite->date_cloture_prevue 
                ? date('d/m/Y', strtotime($opportunite->date_cloture_prevue))
                : 'Non définie';
            $description = "Modification de la date de clôture prévue : " . $ancienneDate . " → " . $nouvelleDate;

            HistoriqueOpportunite::log(
                $opportunite->id,
                'modification_date_cloture_prevue',
                $description,
                null,
                null,
                [
                    'entity_type' => 'opportunite',
                    'entity_id' => $opportunite->id,
                    'ancienne_date' => $opportunite->getOriginal('date_cloture_prevue'),
                    'nouvelle_date' => $opportunite->date_cloture_prevue,
                ]
            );
        }

        // Logger le changement de date de clôture réelle
        if ($opportunite->wasChanged('date_cloture_reelle')) {
            $ancienneDate = $opportunite->getOriginal('date_cloture_reelle') 
                ? date('d/m/Y', strtotime($opportunite->getOriginal('date_cloture_reelle')))
                : 'Non définie';
            $nouvelleDate = $opportunite->date_cloture_reelle 
                ? date('d/m/Y', strtotime($opportunite->date_cloture_reelle))
                : 'Non définie';
            $description = "Modification de la date de clôture réelle : " . $ancienneDate . " → " . $nouvelleDate;

            HistoriqueOpportunite::log(
                $opportunite->id,
                'modification_date_cloture_reelle',
                $description,
                null,
                null,
                [
                    'entity_type' => 'opportunite',
                    'entity_id' => $opportunite->id,
                    'ancienne_date' => $opportunite->getOriginal('date_cloture_reelle'),
                    'nouvelle_date' => $opportunite->date_cloture_reelle,
                ]
            );
        }

        // Logger le changement de prochaine action
        if ($opportunite->wasChanged('prochaine_action')) {
            $description = "Modification de la prochaine action";
            if ($opportunite->getOriginal('prochaine_action')) {
                $description .= " : " . $opportunite->getOriginal('prochaine_action') . " → " . ($opportunite->prochaine_action ?? 'Non définie');
            } else {
                $description .= " : " . ($opportunite->prochaine_action ?? 'Non définie');
            }

            HistoriqueOpportunite::log(
                $opportunite->id,
                'modification_prochaine_action',
                $description,
                null,
                null,
                [
                    'entity_type' => 'opportunite',
                    'entity_id' => $opportunite->id,
                    'ancienne_action' => $opportunite->getOriginal('prochaine_action'),
                    'nouvelle_action' => $opportunite->prochaine_action,
                ]
            );
        }

        // Logger le changement de date prochaine action
        if ($opportunite->wasChanged('date_prochaine_action')) {
            $ancienneDate = $opportunite->getOriginal('date_prochaine_action') 
                ? date('d/m/Y', strtotime($opportunite->getOriginal('date_prochaine_action')))
                : 'Non définie';
            $nouvelleDate = $opportunite->date_prochaine_action 
                ? date('d/m/Y', strtotime($opportunite->date_prochaine_action))
                : 'Non définie';
            $description = "Modification de la date prochaine action : " . $ancienneDate . " → " . $nouvelleDate;

            HistoriqueOpportunite::log(
                $opportunite->id,
                'modification_date_prochaine_action',
                $description,
                null,
                null,
                [
                    'entity_type' => 'opportunite',
                    'entity_id' => $opportunite->id,
                    'ancienne_date' => $opportunite->getOriginal('date_prochaine_action'),
                    'nouvelle_date' => $opportunite->date_prochaine_action,
                ]
            );
        }

        // Logger le changement de nom d'opportunité
        if ($opportunite->wasChanged('nom_opportunite')) {
            $description = "Modification du nom de l'opportunité : " . $opportunite->getOriginal('nom_opportunite') . " → " . $opportunite->nom_opportunite;

            HistoriqueOpportunite::log(
                $opportunite->id,
                'modification_nom',
                $description,
                null,
                null,
                [
                    'entity_type' => 'opportunite',
                    'entity_id' => $opportunite->id,
                    'ancien_nom' => $opportunite->getOriginal('nom_opportunite'),
                    'nouveau_nom' => $opportunite->nom_opportunite,
                ]
            );
        }

        // Logger le changement de description
        if ($opportunite->wasChanged('description')) {
            $description = "Modification de la description";
            if ($opportunite->description) {
                $description .= " : " . (strlen($opportunite->description) > 100 
                    ? substr($opportunite->description, 0, 100) . "..." 
                    : $opportunite->description);
            }

            HistoriqueOpportunite::log(
                $opportunite->id,
                'modification_description',
                $description,
                null,
                null,
                [
                    'entity_type' => 'opportunite',
                    'entity_id' => $opportunite->id,
                    'description' => $opportunite->description,
                ]
            );
        }

        // Logger le changement de tiers
        if ($opportunite->wasChanged('tiers_id')) {
            $description = "Modification du tiers associé";
            if ($opportunite->tiers_id) {
                $description .= " : Tiers #" . $opportunite->tiers_id;
            } else {
                $description .= " : Tiers désassocié";
            }

            HistoriqueOpportunite::log(
                $opportunite->id,
                'modification_tiers',
                $description,
                null,
                null,
                [
                    'entity_type' => 'opportunite',
                    'entity_id' => $opportunite->id,
                    'ancien_tiers_id' => $opportunite->getOriginal('tiers_id'),
                    'nouveau_tiers_id' => $opportunite->tiers_id,
                ]
            );
        }

        // Logger le changement de lead
        if ($opportunite->wasChanged('lead_id')) {
            $description = "Modification du lead associé";
            if ($opportunite->lead_id) {
                $description .= " : Lead #" . $opportunite->lead_id;
            } else {
                $description .= " : Lead désassocié";
            }

            HistoriqueOpportunite::log(
                $opportunite->id,
                'modification_lead',
                $description,
                null,
                null,
                [
                    'entity_type' => 'opportunite',
                    'entity_id' => $opportunite->id,
                    'ancien_lead_id' => $opportunite->getOriginal('lead_id'),
                    'nouveau_lead_id' => $opportunite->lead_id,
                ]
            );
        }

        // Logger les autres modifications importantes
        $autresModifications = [];
        if ($opportunite->wasChanged('source_leads_id')) {
            $autresModifications[] = "Source modifiée";
        }
        if ($opportunite->wasChanged('secteur_activite_id')) {
            $autresModifications[] = "Secteur d'activité modifié";
        }
        if ($opportunite->wasChanged('taille')) {
            $autresModifications[] = "Taille d'entreprise modifiée";
        }
        if ($opportunite->wasChanged('interet')) {
            $autresModifications[] = "Niveau d'intérêt modifié";
        }

        if (!empty($autresModifications)) {
            $description = "Modification des informations de l'opportunité - " . implode(", ", $autresModifications);

            HistoriqueOpportunite::log(
                $opportunite->id,
                'modification_opportunite',
                $description,
                null,
                null,
                [
                    'entity_type' => 'opportunite',
                    'entity_id' => $opportunite->id,
                    'changes' => $opportunite->getChanges(),
                ]
            );
        }
    }

    // MÉTHODES PRIVÉES

    /**
     * VALIDATION EXCLUSIVE : lead_id OU tiers_id
     */
    private function validateLeadOrTiers(Opportunite $opportunite): void
    {
        // Règle 1 : Au moins l'un des deux
        if (!$opportunite->lead_id && !$opportunite->tiers_id) {
            throw new Exception(
                "Une opportunité doit être liée soit à un Lead, soit à un Tiers (Client)."
            );
        }

        // Règle 2 : Cohérence si les deux sont renseignés
        if ($opportunite->lead_id && $opportunite->tiers_id) {
            $lead = Lead::find($opportunite->lead_id);

            if (!$lead) {
                throw new Exception("Le lead #{$opportunite->lead_id} n'existe pas.");
            }

            // Si le lead a un tiers_id, il DOIT correspondre
            if ($lead->tiers_id && $lead->tiers_id !== $opportunite->tiers_id) {
                throw new Exception(
                    "Incohérence : Le lead #{$lead->id} est lié au tiers #{$lead->tiers_id}, " .
                    "mais l'opportunité est liée au tiers #{$opportunite->tiers_id}. " .
                    "Les deux doivent correspondre."
                );
            }
        }
    }

    /**
     * SYNCHRONISATION AUTOMATIQUE DEPUIS LEAD
     */
    private function syncFromLead(Opportunite $opportunite): void
    {
        if (!$opportunite->lead_id) {
            return;
        }

        $lead = Lead::with(['sourceLead', 'secteurActivite'])->find($opportunite->lead_id);

        if (!$lead) {
            return;
        }

        // Copier automatiquement tiers_id si non renseigné
        if (!$opportunite->tiers_id && $lead->tiers_id) {
            $opportunite->tiers_id = $lead->tiers_id;
        }

        // Copier source commerciale
        if (!$opportunite->source_leads_id && $lead->source_leads_id) {
            $opportunite->source_leads_id = $lead->source_leads_id;
        }

        // Copier secteur d'activité
        if (!$opportunite->secteur_activite_id && $lead->secteur_activite_id) {
            $opportunite->secteur_activite_id = $lead->secteur_activite_id;
        }

        // Copier taille entreprise
        if (!$opportunite->taille && $lead->taille) {
            $opportunite->taille = $lead->taille;
        }

        // Copier niveau d'intérêt
        if (!$opportunite->interet && $lead->interet) {
            $opportunite->interet = $lead->interet;
        }

        // Marquer la date de conversion
        if (!$opportunite->date_conversion_lead) {
            $opportunite->date_conversion_lead = now();
        }

        // Synchroniser budget
        if (!$opportunite->budget_estimatif && $lead->budget_estimatif) {
            $opportunite->budget_estimatif = $lead->budget_estimatif;
        }

        // Copier téléphone et email depuis le lead
        if (!$opportunite->telephone && $lead->telephone) {
            $opportunite->telephone = $lead->telephone;
        }
        if (!$opportunite->email && $lead->email) {
            $opportunite->email = $lead->email;
        }
    }

    /**
     * SYNCHRONISATION AUTOMATIQUE DEPUIS TIERS
     */
    private function syncFromTiers(Opportunite $opportunite): void
    {
        if (!$opportunite->tiers_id) {
            return;
        }

        $tiers = Tiers::find($opportunite->tiers_id);

        if (!$tiers) {
            return;
        }

        // Copier téléphone et email depuis le tiers
        if (!$opportunite->telephone && $tiers->telephone) {
            $opportunite->telephone = $tiers->telephone;
        }
        if (!$opportunite->email && $tiers->email) {
            $opportunite->email = $tiers->email;
        }
    }

    /**
     * SYNCHRONISATION BIDIRECTIONNELLE VERS LEAD
     */
    private function syncToLead(Opportunite $opportunite): void
    {
        if (!$opportunite->lead_id) {
            return;
        }

        $lead = Lead::find($opportunite->lead_id);

        if (!$lead) {
            return;
        }

        // Synchroniser l'état du lead selon l'étape de l'opportunité
        $syncMap = [
            'GAGNE' => 'GAGNE',
            'PERDU' => 'PERDU',
            'STANDBY' => 'STANDBY',
            'PROPOSITION' => 'PROPOSITION',
            'QUALIFIE' => 'QUALIFIE',
        ];

        $newEtatLead = $syncMap[$opportunite->etape_pipeline] ?? null;

        if ($newEtatLead && $lead->etat_lead !== $newEtatLead) {
            $lead->update([
                'etat_lead' => $newEtatLead,
                'raison_perte_id' => $opportunite->etape_pipeline === 'PERDU'
                    ? $opportunite->raison_perte_id
                    : null,
                'raison_gagne_id' => $opportunite->etape_pipeline === 'GAGNE'
                    ? $opportunite->raison_gagne_id
                    : null,
            ]);

            // Logger dans l'historique du lead
            \Asnec\Crm\App\Models\HistoriqueLead::log(
                $lead->id,
                'sync_from_opportunite',
                "État synchronisé depuis l'opportunité #{$opportunite->id}",
                [
                    'opportunite_id' => $opportunite->id,
                    'old_status' => $lead->getOriginal('etat_lead'),
                    'new_status' => $newEtatLead,
                ]
            );
        }

        // Synchroniser le budget final si l'opportunité est gagnée
        if ($opportunite->etape_pipeline === 'GAGNE' && $opportunite->budget_valide) {
            $lead->update(['budget_valide' => $opportunite->budget_valide]);
        }
    }

    /**
     * VALIDATIONS MÉTIER
     */
    private function validateBusinessRules(Opportunite $opportunite): void
    {
        // Validation 1 : budget_valide obligatoire si GAGNE
        if ($opportunite->etape_pipeline === 'GAGNE' && !$opportunite->budget_valide) {
            throw new Exception(
                "Le budget validé est obligatoire pour une opportunité gagnée."
            );
        }

        // Validation 1bis : raison_gagne_id obligatoire si GAGNE
        if ($opportunite->etape_pipeline === 'GAGNE' && !$opportunite->raison_gagne_id) {
            throw new Exception(
                "La raison de gain est obligatoire pour une opportunité gagnée."
            );
        }

        // Validation 2 : raison_perte_id obligatoire si PERDU
        if ($opportunite->etape_pipeline === 'PERDU' && !$opportunite->raison_perte_id) {
            throw new Exception(
                "La raison de perte est obligatoire pour une opportunité perdue."
            );
        }

        // Validation 3 : date_cloture_reelle cohérente
        if ($opportunite->date_cloture_reelle) {
            $dateCreation = $opportunite->date_creation ?? $opportunite->created_at ?? now();
            $dateCreation = $dateCreation instanceof Carbon ? $dateCreation : Carbon::parse($dateCreation);
            $dateClotureReelleRaw = $opportunite->date_cloture_reelle;
            $dateClotureReelle = $dateClotureReelleRaw instanceof Carbon
                ? $dateClotureReelleRaw
                : Carbon::parse($dateClotureReelleRaw);

            if ($dateClotureReelle->lt($dateCreation)) {
                $opportunite->date_cloture_reelle = $dateCreation->copy();
            }
        }

        $dateCreation = $opportunite->date_creation ?? $opportunite->created_at ?? now();
        $dateCreation = $dateCreation instanceof Carbon ? $dateCreation : Carbon::parse($dateCreation);
        $dateCloturePrevueRaw = $opportunite->date_cloture_prevue ?? $dateCreation;
        $dateCloturePrevue = $dateCloturePrevueRaw instanceof Carbon
            ? $dateCloturePrevueRaw
            : Carbon::parse($dateCloturePrevueRaw);

        if ($dateCloturePrevue->lt($dateCreation)) {
            $opportunite->date_cloture_prevue = $dateCreation->copy();
        }

        // Validation 5 : budget_estimatif positif
        if ($opportunite->budget_estimatif && $opportunite->budget_estimatif < 0) {
            throw new Exception("Le budget estimatif ne peut pas être négatif.");
        }

        // Validation 6 : budget_valide positif
        if ($opportunite->budget_valide && $opportunite->budget_valide < 0) {
            throw new Exception("Le budget validé ne peut pas être négatif.");
        }
    }
}
