<?php

namespace Asnec\Consultations\App\Interfaces;

interface ConsultationInterface
{
    public function getAllConsultations();
    public function createConsultation(array $data);
    public function updateConsultation(array $data, int $id);
    public function deleteConsultation(int $id);
    public function getConsultationById(int $id);
}
