<?php

namespace Asnec\Depenses\App\Interfaces;

use Illuminate\Database\Eloquent\Collection;

interface MandatInterface
{
    /**
     * Récupérer tous les mandats
     */
    public function getAllMandats(): Collection;

    /**
     * Récupérer tous les mandats par département
     */
    public function getAllMandatsByDepartmentId(): Collection;

    /**
     * Récupérer un mandat par son ID
     */
    public function getMandatById(int $id): mixed;

    /**
     * Créer un nouveau mandat
     */
    public function createMandat(array $data): mixed;

    /**
     * Mettre à jour un mandat
     */
    public function updateMandat(array $data, int $id): mixed;

    /**
     * Supprimer un mandat
     */
    public function deleteMandat(int $id): bool;

    /**
     * Valider un mandat
     */
    public function validerMandat(int $id): mixed;

    /**
     * Rejeter un mandat
     */
    public function rejeterMandat(int $id): mixed;
} 