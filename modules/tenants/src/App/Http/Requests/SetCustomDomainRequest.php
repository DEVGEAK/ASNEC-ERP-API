<?php

namespace Asnec\Tenants\App\Http\Requests;

use Asnec\Tenants\App\Services\TenantManager;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SetCustomDomainRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $currentTenantId = app(TenantManager::class)->getTenant()?->id;

        return [
            'domain' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-zA-Z0-9][a-zA-Z0-9\-\.]+[a-zA-Z0-9]$/',
                Rule::unique('master.tenants', 'custom_domain')->ignore($currentTenantId),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'domain.required' => 'Le domaine est obligatoire.',
            'domain.string'   => 'Le domaine doit être une chaîne de caractères.',
            'domain.max'      => 'Le domaine ne peut pas dépasser 255 caractères.',
            'domain.regex'    => 'Le domaine n\'est pas valide. Il doit commencer et se terminer par une lettre ou un chiffre.',
            'domain.unique'   => 'Ce domaine est déjà utilisé par un autre espace.',
        ];
    }
}
