<?php

namespace Asnec\Crm\App\Http\DTOs;

/**
 * DTO de réponse pour le chat IA des leads.
 *
 * Supporte deux modes :
 *   - crm_analysis    : analyse globale de tous les leads (GPT-4o Mini)
 *   - email_generation : email commercial pour un lead spécifique (GPT-3.5 Turbo)
 */
class LeadChatResponseDTO
{
    public string  $type;
    public string  $response;
    public ?int    $lead_id;
    public ?string $lead_name;
    public int     $leads_count;
    public ?array  $email;       // ['objet' => string, 'corps' => string]
    public string  $model_used;
    public string  $timestamp;

    public function __construct(
        string  $type,
        string  $response,
        ?int    $lead_id,
        ?string $lead_name,
        int     $leads_count,
        ?array  $email,
        string  $model_used
    ) {
        $this->type        = $type;
        $this->response    = $response;
        $this->lead_id     = $lead_id;
        $this->lead_name   = $lead_name;
        $this->leads_count = $leads_count;
        $this->email       = $email;
        $this->model_used  = $model_used;
        $this->timestamp   = now()->toIso8601String();
    }

    public function toArray(): array
    {
        return [
            'type'        => $this->type,
            'response'    => $this->response,
            'lead_id'     => $this->lead_id,
            'lead_name'   => $this->lead_name,
            'leads_count' => $this->leads_count,
            'email'       => $this->email,
            'model_used'  => $this->model_used,
            'timestamp'   => $this->timestamp,
        ];
    }

    /**
     * Fabrique pour le mode analyse CRM (tous les leads).
     */
    public static function forAnalysis(string $response, int $leadsCount, string $modelUsed): self
    {
        return new self(
            type:        'crm_analysis',
            response:    $response,
            lead_id:     null,
            lead_name:   null,
            leads_count: $leadsCount,
            email:       null,
            model_used:  $modelUsed,
        );
    }

    /**
     * Fabrique pour le mode analytics (leads ou opportunités).
     */
    public static function forAnalytics(string $analyticsType, string $response, int $statsCount, string $modelUsed): self
    {
        return new self(
            type:        $analyticsType,
            response:    $response,
            lead_id:     null,
            lead_name:   null,
            leads_count: $statsCount,
            email:       null,
            model_used:  $modelUsed,
        );
    }

    /**
     * Fabrique pour le mode génération d'email (un lead spécifique).
     *
     * @param array{objet: string, corps: string}|null $email
     */
    public static function forEmailGeneration(
        string  $response,
        int     $leadId,
        string  $leadName,
        int     $leadsCount,
        ?array  $email,
        string  $modelUsed
    ): self {
        return new self(
            type:        'email_generation',
            response:    $response,
            lead_id:     $leadId,
            lead_name:   $leadName,
            leads_count: $leadsCount,
            email:       $email,
            model_used:  $modelUsed,
        );
    }
}
