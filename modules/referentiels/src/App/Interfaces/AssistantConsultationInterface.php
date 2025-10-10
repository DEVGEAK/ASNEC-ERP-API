<?php

namespace Asnec\Referentiels\App\Interfaces;

interface AssistantConsultationInterface
{
    public function getAllAssistantConsultations(int $id = null);
    public function createAssistantConsultation(array $data);
    public function updateAssistantConsultation(array $data, int $id);
    public function deleteAssistantConsultation(int $id);
    public function toggleActif(int $id);
}

