<?php

namespace Asnec\Comptabilite\App\Http\Requests\Facture;

use Illuminate\Foundation\Http\FormRequest;

class FactureEnvoiRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => 'nullable|email|max:255',
            'sujet' => 'nullable|string|max:255',
            'message' => 'nullable|string',
            'envoyer_pdf' => 'nullable|boolean',
            'copie_cachee' => 'nullable|array',
            'copie_cachee.*' => 'email|max:255',
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.email' => 'L\'adresse email doit être valide',
            'email.max' => 'L\'adresse email ne doit pas dépasser 255 caractères',
            'sujet.max' => 'Le sujet ne doit pas dépasser 255 caractères',
            'copie_cachee.*.email' => 'Les adresses email en copie cachée doivent être valides',
        ];
    }
}

