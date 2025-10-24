<?php

namespace Asnec\Crm\App\Http\DTOs;

class LeadChatResponseDTO
{
    public string $response;
    public int $lead_id;
    public string $lead_name;
    public int $leads_count;
    public string $timestamp;

    public function __construct(
        string $response,
        int $lead_id,
        string $lead_name,
        int $leads_count
    ) {
        $this->response = $response;
        $this->lead_id = $lead_id;
        $this->lead_name = $lead_name;
        $this->leads_count = $leads_count;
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
            'lead_id' => $this->lead_id,
            'lead_name' => $this->lead_name,
            'leads_count' => $this->leads_count,
            'timestamp' => $this->timestamp
        ];
    }

    /**
     * Créer une instance depuis les données du lead et la réponse de l'IA
     *
     * @param string $response Réponse de Mistral AI
     * @param array $leads Tous les leads analysés
     * @return self
     */
    public static function fromData(string $response, array $leads): self
    {
        return new self(
            $response,
            0, // Pas de lead spécifique, on analyse tous les leads
            'Analyse globale des leads',
            count($leads)
        );
    }
}
