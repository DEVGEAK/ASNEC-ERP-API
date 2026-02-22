<?php

namespace Asnec\Crm\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class ChatLeadRequest extends FormRequest
{
    /**
     * L'authentification est gérée par le middleware.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Règles de validation.
     *
     * Le champ `mode` détermine le comportement du contrôleur :
     *   - crm_analysis           : analyse globale de tous les leads (chat libre)
     *   - email_generation       : génération d'un email pour un lead spécifique
     *   - analytics_leads        : analyse des statistiques leads (contexte stats)
     *   - analytics_opportunites : analyse des statistiques opportunités (contexte stats)
     *
     * `lead_id` est obligatoire uniquement en mode email_generation.
     * `periode`, `date_debut`, `date_fin` optionnels pour analytics_leads et analytics_opportunites.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'mode'    => 'required|string|in:crm_analysis,email_generation,analytics_leads,analytics_opportunites',
            'message' => 'required|string|min:3|max:2000',

            // Obligatoire uniquement en mode email_generation
            'lead_id' => 'required_if:mode,email_generation|nullable|integer|exists:leads,id',

            // Optionnels pour analytics_leads et analytics_opportunites
            'periode'    => 'sometimes|string|in:today,week,month,year,last_year,custom',
            'date_debut' => 'sometimes|nullable|date',
            'date_fin'   => 'sometimes|nullable|date|after_or_equal:date_debut',

            'conversation_history'          => 'sometimes|array',
            'conversation_history.*.role'   => 'required|string|in:user,assistant',
            'conversation_history.*.content'=> 'required|string',
        ];
    }

    /**
     * Messages d'erreur personnalisés.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'mode.required'    => 'Le mode de chat est requis.',
            'mode.in'          => 'Le mode doit être "crm_analysis", "email_generation", "analytics_leads" ou "analytics_opportunites".',
            'message.required' => 'Le message est requis.',
            'message.min'      => 'Le message doit contenir au moins :min caractères.',
            'message.max'      => 'Le message ne peut pas dépasser :max caractères.',
            'lead_id.required_if' => 'Un lead doit être sélectionné pour la génération d\'email.',
            'lead_id.exists'      => 'Le lead sélectionné est introuvable.',
            'conversation_history.array'           => 'L\'historique doit être un tableau.',
            'conversation_history.*.role.in'       => 'Le rôle doit être "user" ou "assistant".',
            'conversation_history.*.content.required' => 'Le contenu de chaque message est requis.',
        ];
    }
}
