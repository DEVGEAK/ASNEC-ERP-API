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
            // Entreprise
            'company_name'  => ['required', 'string', 'max:255'],

            // Slug optionnel — auto-généré depuis company_name dans le contrôleur si absent
            'slug' => [
                'nullable',
                'string',
                'max:150',
                'regex:/^[a-z0-9-]+$/',
                Rule::unique('master.tenants', 'slug'),
            ],

            // Coordonnées entreprise
            'email'   => ['required', 'email:rfc,dns', 'max:255'],
            'phone'   => [
                'required',
                'string',
                'max:20',
                'regex:/^\+[1-9]\d{6,13}$/',
            ],
            'website'    => ['nullable', 'url', 'max:255'],
            'country_id' => ['required', 'integer', 'exists:master.countries,id'],

            // Administrateur du compte
            'first_name' => ['required', 'string', 'max:100'],
            'last_name'  => ['required', 'string', 'max:100'],
            'password'   => ['required', 'string', 'min:8', 'confirmed'],

            'create_subdomain' => ['nullable', 'boolean'],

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
            'company_name.required' => "Le nom de l'entreprise est obligatoire.",
            'company_name.max'      => "Le nom de l'entreprise ne peut pas dépasser 255 caractères.",

            'slug.regex'  => "Le slug ne peut contenir que des lettres minuscules, des chiffres et des tirets.",
            'slug.unique' => "Cet identifiant est déjà utilisé.",
            'slug.max'    => "Le slug ne peut pas dépasser 150 caractères.",

            'email.required' => "L'adresse e-mail est obligatoire.",
            'email.email'    => "L'adresse e-mail n'est pas valide (ex: contact@entreprise.com).",
            'email.max'      => "L'adresse e-mail ne peut pas dépasser 255 caractères.",

            'phone.required' => "Le numéro de téléphone est obligatoire.",
            'phone.regex'    => "Le numéro doit commencer par un indicatif pays (ex: +33 pour la France, +242 pour le Congo).",
            'phone.max'      => "Le numéro de téléphone est trop long.",

            'website.url' => "L'URL du site web n'est pas valide (ex: https://www.entreprise.com).",
            'website.max' => "L'URL ne peut pas dépasser 255 caractères.",

            'country_id.required' => "Le pays est obligatoire.",
            'country_id.integer'  => "Le pays sélectionné est invalide.",
            'country_id.exists'   => "Le pays sélectionné n'existe pas.",

            'first_name.required' => "Le prénom est obligatoire.",
            'first_name.max'      => "Le prénom ne peut pas dépasser 100 caractères.",

            'last_name.required' => "Le nom est obligatoire.",
            'last_name.max'      => "Le nom ne peut pas dépasser 100 caractères.",

            'password.required'  => "Le mot de passe est obligatoire.",
            'password.min'       => "Le mot de passe doit contenir au moins 8 caractères.",
            'password.confirmed' => "La confirmation du mot de passe ne correspond pas.",

            'custom_domain.unique' => "Ce domaine personnalisé est déjà utilisé.",
        ];
    }
}
