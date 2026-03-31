<?php

namespace Asnec\Tenants\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterTenantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'company_name'  => ['required', 'string', 'max:255'],
            'slug'          => [
                'required',
                'string',
                'max:150',
                'regex:/^[a-z0-9-]+$/',
                Rule::unique('master.tenants', 'slug'),
            ],
            'first_name'    => ['required', 'string', 'max:100'],
            'last_name'     => ['required', 'string', 'max:100'],
            'email'         => ['required', 'email', 'max:255'],
            'password'      => ['required', 'string', 'min:8', 'confirmed'],
            'custom_domain' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('master.tenants', 'custom_domain'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'company_name.required'  => 'Le nom de l\'entreprise est obligatoire.',
            'company_name.string'    => 'Le nom de l\'entreprise doit être une chaîne de caractères.',
            'company_name.max'       => 'Le nom de l\'entreprise ne peut pas dépasser 255 caractères.',

            'slug.required'          => 'L\'identifiant unique (slug) est obligatoire.',
            'slug.string'            => 'Le slug doit être une chaîne de caractères.',
            'slug.max'               => 'Le slug ne peut pas dépasser 150 caractères.',
            'slug.regex'             => 'Le slug ne peut contenir que des lettres minuscules, des chiffres et des tirets.',
            'slug.unique'            => 'Cet identifiant est déjà utilisé. Veuillez en choisir un autre.',

            'first_name.required'    => 'Le prénom est obligatoire.',
            'first_name.string'      => 'Le prénom doit être une chaîne de caractères.',
            'first_name.max'         => 'Le prénom ne peut pas dépasser 100 caractères.',

            'last_name.required'     => 'Le nom est obligatoire.',
            'last_name.string'       => 'Le nom doit être une chaîne de caractères.',
            'last_name.max'          => 'Le nom ne peut pas dépasser 100 caractères.',

            'email.required'         => 'L\'adresse e-mail est obligatoire.',
            'email.email'            => 'L\'adresse e-mail n\'est pas valide.',
            'email.max'              => 'L\'adresse e-mail ne peut pas dépasser 255 caractères.',

            'password.required'      => 'Le mot de passe est obligatoire.',
            'password.string'        => 'Le mot de passe doit être une chaîne de caractères.',
            'password.min'           => 'Le mot de passe doit contenir au moins 8 caractères.',
            'password.confirmed'     => 'La confirmation du mot de passe ne correspond pas.',

            'custom_domain.string'   => 'Le domaine personnalisé doit être une chaîne de caractères.',
            'custom_domain.max'      => 'Le domaine personnalisé ne peut pas dépasser 255 caractères.',
            'custom_domain.unique'   => 'Ce domaine personnalisé est déjà utilisé.',
        ];
    }
}
