<?php

namespace Asnec\Crm\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class ChatCrmAssistantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Règles de validation pour le chat assistant CRM (lead, opportunité, tiers).
     */
    public function rules(): array
    {
        return [
            'entity_type' => 'required|string|in:lead,opportunite,tiers',
            'entity_id'   => 'required|integer|min:1',
            'message'     => 'required|string|min:1|max:2000',
            'max_tokens'  => 'sometimes|integer|min:100|max:1000',
            'conversation_history'           => 'sometimes|array',
            'conversation_history.*.role'    => 'required|string|in:user,assistant',
            'conversation_history.*.content' => 'required|string',
        ];
    }

    public function messages(): array
    {
        return [
            'entity_type.required' => 'Le type d\'entité est requis.',
            'entity_type.in'       => 'Le type doit être lead, opportunite ou tiers.',
            'entity_id.required'   => 'L\'identifiant de l\'entité est requis.',
            'message.required'     => 'Le message est requis.',
            'max_tokens.min'       => 'max_tokens doit être entre 100 et 1000.',
            'max_tokens.max'       => 'max_tokens doit être entre 100 et 1000.',
        ];
    }
}
