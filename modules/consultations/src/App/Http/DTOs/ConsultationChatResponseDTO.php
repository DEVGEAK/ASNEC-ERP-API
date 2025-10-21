<?php

namespace Asnec\Consultations\App\Http\DTOs;

class ConsultationChatResponseDTO
{
    public string $response;
    public int $patient_id;
    public string $patient_name;
    public int $consultations_count;
    public string $timestamp;

    public function __construct(
        string $response,
        int $patient_id,
        string $patient_name,
        int $consultations_count
    ) {
        $this->response = $response;
        $this->patient_id = $patient_id;
        $this->patient_name = $patient_name;
        $this->consultations_count = $consultations_count;
        $this->timestamp = now()->toIso8601String();
    }

    /**
     * Convertir le DTO en tableau
     *
     * @return array
     */
    public function toArray(): array
    {
        return [
            'response' => $this->response,
            'patient_id' => $this->patient_id,
            'patient_name' => $this->patient_name,
            'consultations_count' => $this->consultations_count,
            'timestamp' => $this->timestamp
        ];
    }

    /**
     * Créer une instance depuis les données du patient et la réponse de l'IA
     *
     * @param string $response Réponse de Mistral AI
     * @param array $patient Données du patient
     * @param int $consultationsCount Nombre de consultations analysées
     * @return self
     */
    public static function fromData(string $response, array $patient, int $consultationsCount): self
    {
        $patientName = ($patient['personne']['nom'] ?? '') . ' ' . ($patient['personne']['prenom'] ?? '');

        return new self(
            $response,
            $patient['id'] ?? 0,
            trim($patientName),
            $consultationsCount
        );
    }
}
