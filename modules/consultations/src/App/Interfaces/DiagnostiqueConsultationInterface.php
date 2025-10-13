<?php

namespace Asnec\Consultations\App\Interfaces;

interface DiagnostiqueConsultationInterface
{
    public function getAllDiagnostiques();
    public function createDiagnostique(array $data);
    public function updateDiagnostique(array $data, int $id);
    public function deleteDiagnostique(int $id);
    public function getDiagnostiqueById(int $id);
}
