<?php

namespace App\Traits;

use Illuminate\Support\Facades\Auth;

trait AuthUserTrait
{
    public function getAuthenticatedUserId(): int|string|null
    {
        return Auth::check() ? Auth::id() : null;
    }

    public function getDepartmentId()
    {
        return Auth::user()?->agent?->getIdStructureAgent();
    }
    
    //GET Agent ID
    public function getAgentId()
    {
        return Auth::user()?->agent?->id;
    }

    //Obtenir la valeur service_urgence du departement de l'agent connecté
    public function getServiceUrgence()
    {
        return Auth::user()?->agent?->currentDepartment?->service_urgence;
    }

    // Obtenir l'ID de l'entreprise de l'agent connecté via son département courant
    public function getEntrepriseId(): int|null
    {
        return Auth::user()?->agent?->currentDepartment?->entreprise_id;
    }
}
