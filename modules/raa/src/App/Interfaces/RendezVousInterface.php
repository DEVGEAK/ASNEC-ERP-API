<?php

namespace Asnec\Raa\App\Interfaces;

interface RendezVousInterface
{
    public function getAllRendezVous(int $id = null);
    public function showToDaysRendezvous();
    public function searchRendezVous(array $data): \Illuminate\Database\Eloquent\Collection;
    public function createRendezVous(array $data): \Illuminate\Database\Eloquent\Model;
    public function updateRendezVous(array $data, int $id): \Illuminate\Database\Eloquent\Model;
    public function deleteRendezVous(int $id): bool;
    public function traiterRendezVous(int $id, string $contenu_traite, string $statut): \Illuminate\Database\Eloquent\Model;
    /**
     * Retourne les rendez-vous du jour pour le département de l'utilisateur connecté
     * @return mixed
     */
    public function showToDaysRendezVousByDepartment(): mixed;
    
    /**
     * Filtre les rendez-vous selon les critères fournis
     * @param array $filters
     * @return \Illuminate\Support\Collection
     */
    public function filterRendezVous(array $filters = []): \Illuminate\Support\Collection;
}
