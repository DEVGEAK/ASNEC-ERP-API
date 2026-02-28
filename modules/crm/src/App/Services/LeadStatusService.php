<?php

namespace Asnec\Crm\App\Services;

use Asnec\Crm\App\Interfaces\ILeadStatusService;
use Asnec\Crm\App\Interfaces\LeadInterface;
use Asnec\Crm\App\Models\HistoriqueLead;
use Asnec\Crm\App\Models\Tiers;
use Illuminate\Support\Facades\DB;

class LeadStatusService implements ILeadStatusService
{
    public function __construct(
        protected LeadInterface $leadService
    ) {
    }

    public function changeStatus(int $leadId, array $data)
    {
        return DB::transaction(function () use ($leadId, $data) {
            $lead = $this->leadService->getLead($leadId);
            $ancienEtat = $lead->etat_lead;

            $updateData = [
                'etat_lead' => $data['etat_lead'],
            ];

            if ($data['etat_lead'] === 'PERDU' && array_key_exists('raison_perte_id', $data)) {
                $updateData['raison_perte_id'] = $data['raison_perte_id'];
                $updateData['raison_gagne_id'] = null;
            }

            if ($data['etat_lead'] === 'GAGNE') {
                if (!empty($data['raison_gagne_id'])) {
                    $updateData['raison_gagne_id'] = $data['raison_gagne_id'];
                }

                $updateData['raison_perte_id'] = null;
                $this->createOrUpdateTiersFromLead($lead);
            }

            $lead = $this->leadService->updateLead($updateData, $leadId);

            $description = "Etat change de {$ancienEtat} a {$data['etat_lead']}";
            if (!empty($data['raison'])) {
                $description .= " - Raison: {$data['raison']}";
            }

            HistoriqueLead::log(
                $leadId,
                'status_changed',
                $description,
                [
                    'old_status' => $ancienEtat,
                    'new_status' => $data['etat_lead'],
                    'reason' => $data['raison'] ?? null,
                ]
            );

            return $lead;
        });
    }

    protected function createOrUpdateTiersFromLead($lead): void
    {
        $tiers = $this->findExistingTiers($lead);

        $raisonSociale = $lead->entreprise ?: $lead->nom_complet ?: ('Client ' . $lead->id);
        $typePersonne = $lead->type;
        $telephone = $lead->telephone ?: 'Non renseigne';
        $adresse = $lead->adresse ?? 'Adresse non renseignee';
        $codePostal = $lead->code_postal ?? '00000';
        $notes = "Cree automatiquement depuis le lead #{$lead->id}";

        if ($lead->note_interne) {
            $notes .= PHP_EOL . $lead->note_interne;
        }

        if ($tiers) {
            if (!$tiers->email && $lead->email) {
                $tiers->email = $lead->email;
            }

            if (!$tiers->telephone && $lead->telephone) {
                $tiers->telephone = $lead->telephone;
            }

            if (!$tiers->source_leads_id && $lead->source_leads_id) {
                $tiers->source_leads_id = $lead->source_leads_id;
            }

            if (!$tiers->secteur_activite_id && $lead->secteur_activite_id) {
                $tiers->secteur_activite_id = $lead->secteur_activite_id;
            }

            if (!$tiers->taille && $lead->taille) {
                $tiers->taille = $lead->taille;
            }

            if (!$tiers->ville_id && $lead->ville_id) {
                $tiers->ville_id = $lead->ville_id;
            }

            if ($tiers->type !== 'CLIENT') {
                $tiers->type = 'CLIENT';
            }

            if ($tiers->type_tiers !== 'CLIENT') {
                $tiers->type_tiers = 'CLIENT';
            }

            if ($tiers->type_personne !== $typePersonne) {
                $tiers->type_personne = $typePersonne;
            }

            if (!$tiers->adresse) {
                $tiers->adresse = $adresse;
            }

            if (!$tiers->code_postal) {
                $tiers->code_postal = $codePostal;
            }

            $tiers->raison_sociale = $tiers->raison_sociale ?: $raisonSociale;
            $tiers->notes = $tiers->notes ? trim($tiers->notes . PHP_EOL . $notes) : $notes;
            $tiers->date_derniere_action = now();
            $tiers->save();

            return;
        }

        Tiers::create([
            'raison_sociale' => $raisonSociale,
            'type' => 'CLIENT',
            'type_tiers' => 'CLIENT',
            'type_personne' => $typePersonne,
            'email' => $lead->email,
            'telephone' => $telephone,
            'adresse' => $adresse,
            'code_postal' => $codePostal,
            'ville_id' => $lead->ville_id,
            'source_leads_id' => $lead->source_leads_id,
            'secteur_activite_id' => $lead->secteur_activite_id,
            'taille' => $lead->taille,
            'notes' => $notes,
            'actif' => true,
            'date_premier_contact' => $lead->date_derniere_interaction ?? now(),
            'date_derniere_action' => now(),
        ]);
    }

    protected function findExistingTiers($lead): ?Tiers
    {
        if ($lead->tiers_id) {
            $tiers = Tiers::find($lead->tiers_id);
            if ($tiers) {
                return $tiers;
            }
        }

        if ($lead->email) {
            $tiers = Tiers::where('email', $lead->email)->first();
            if ($tiers) {
                return $tiers;
            }
        }

        if ($lead->telephone) {
            $tiers = Tiers::where('telephone', $lead->telephone)->first();
            if ($tiers) {
                return $tiers;
            }
        }

        if ($lead->entreprise) {
            $tiers = Tiers::where('raison_sociale', $lead->entreprise)->first();
            if ($tiers) {
                return $tiers;
            }
        }

        if ($lead->nom_complet) {
            return Tiers::where('raison_sociale', $lead->nom_complet)->first();
        }

        return null;
    }
}
