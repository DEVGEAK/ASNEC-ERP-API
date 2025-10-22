<?php

namespace App\Services;

use App\Interfaces\AgentInterface;
use App\Models\Agent;
use App\Traits\AuthUserTrait;

class AgentService implements AgentInterface
{
    use AuthUserTrait;

    public function getAllAgents()
    {
        return Agent::with(['personne', 'user', 'departments', 'qualifications', 'fonctions'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getAgent(int $id)
    {
        return Agent::with(['personne', 'user', 'departments', 'qualifications', 'fonctions'])->findOrFail($id);
    }

    public function createAgent(array $data)
    {
        \DB::beginTransaction();
        try {
            // Données personne (seulement les colonnes qui existent dans la table personnes)
            $personneData = [
                'nom' => $data['nom'],
                'prenom' => $data['prenom'],
                'sexe' => $data['sexe'],
                'date_naissance' => $data['date_naissance'],
                'lieu_naissance' => $data['lieu_naissance'] ?? null,
                'type_piece_identite' => $data['type_piece_identite'] ?? null,
                'numero_piece_identite' => $data['numero_piece_identite'] ?? null,
                'groupe_sanguin' => $data['groupe_sanguin'] ?? null,
                'created_by' => $this->getAuthenticatedUserId()
            ];

            // Créer la personne
            $personne = \App\Models\Personne::create($personneData);

            // Données de l'agent (incluant telephone, email, adresse qui sont dans la table agents)
            $agentData = [
                'telephone' => $data['telephone'] ?? null,
                'email' => $data['email'] ?? null,
                'adresse' => $data['adresse'] ?? null,
                'matricule' => $data['matricule'] ?? null,
                'email_professionnel' => $data['email_professionnel'] ?? null,
                'fonction' => $data['fonction'] ?? null,
                'date_embauche' => $data['date_embauche'] ?? null,
                'date_fin_embauche' => $data['date_fin_embauche'] ?? null,
                'agents_status' => $data['agents_status'] ?? 'Actif',
                'type_contrat' => $data['type_contrat'] ?? null,
                'horaire_travail' => $data['horaire_travail'] ?? null,
                'created_by' => $this->getAuthenticatedUserId()
            ];

            // Créer l'agent via la relation
            $agent = $personne->agent()->create($agentData);

            \DB::commit();
            return $agent->load(['personne', 'user', 'departments', 'qualifications', 'fonctions']);
        } catch (\Exception $e) {
            \DB::rollBack();
            throw $e;
        }
    }

    public function updateAgent(array $data, int $id)
    {
        \DB::beginTransaction();
        try {
            $agent = Agent::with('personne')->findOrFail($id);
            
            // Données personne (seulement les colonnes qui existent dans la table personnes)
            if ($agent->personne) {
                $personneData = [];
                if (isset($data['nom'])) $personneData['nom'] = $data['nom'];
                if (isset($data['prenom'])) $personneData['prenom'] = $data['prenom'];
                if (isset($data['sexe'])) $personneData['sexe'] = $data['sexe'];
                if (isset($data['date_naissance'])) $personneData['date_naissance'] = $data['date_naissance'];
                if (isset($data['lieu_naissance'])) $personneData['lieu_naissance'] = $data['lieu_naissance'];
                if (isset($data['type_piece_identite'])) $personneData['type_piece_identite'] = $data['type_piece_identite'];
                if (isset($data['numero_piece_identite'])) $personneData['numero_piece_identite'] = $data['numero_piece_identite'];
                if (isset($data['groupe_sanguin'])) $personneData['groupe_sanguin'] = $data['groupe_sanguin'];
                
                $personneData['updated_by'] = $this->getAuthenticatedUserId();
                $agent->personne->update($personneData);
            }

            // Données agent (incluant telephone, email, adresse qui sont dans la table agents)
            $agentData = [];
            if (isset($data['telephone'])) $agentData['telephone'] = $data['telephone'];
            if (isset($data['email'])) $agentData['email'] = $data['email'];
            if (isset($data['adresse'])) $agentData['adresse'] = $data['adresse'];
            if (isset($data['matricule'])) $agentData['matricule'] = $data['matricule'];
            if (isset($data['email_professionnel'])) $agentData['email_professionnel'] = $data['email_professionnel'];
            if (isset($data['fonction'])) $agentData['fonction'] = $data['fonction'];
            if (isset($data['date_embauche'])) $agentData['date_embauche'] = $data['date_embauche'];
            if (isset($data['date_fin_embauche'])) $agentData['date_fin_embauche'] = $data['date_fin_embauche'];
            if (isset($data['agents_status'])) $agentData['agents_status'] = $data['agents_status'];
            if (isset($data['type_contrat'])) $agentData['type_contrat'] = $data['type_contrat'];
            if (isset($data['horaire_travail'])) $agentData['horaire_travail'] = $data['horaire_travail'];
            
            $agentData['updated_by'] = $this->getAuthenticatedUserId();
            $agent->update($agentData);

            \DB::commit();
            return $agent->fresh(['personne', 'user', 'departments', 'qualifications', 'fonctions']);
        } catch (\Exception $e) {
            \DB::rollBack();
            throw $e;
        }
    }

    public function deleteAgent(int $id)
    {
        $agent = Agent::findOrFail($id);
        $agent->delete();
        return $agent;
    }
}

