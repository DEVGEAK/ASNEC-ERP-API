<?php

namespace Asnec\Comptabilite\App\Http\Requests\Facture;

use Illuminate\Foundation\Http\FormRequest;

class FactureEnvoiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'to'      => 'required|email|max:255',
            'subject' => 'required|string|max:255',
            'body'    => 'required|string',
            'cc'      => 'nullable|array',
            'cc.*'    => 'email|max:255',
            'bcc'     => 'nullable|array',
            'bcc.*'   => 'email|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'to.required'      => 'L\'adresse email destinataire est obligatoire',
            'to.email'         => 'L\'adresse email destinataire doit être valide',
            'subject.required' => 'Le sujet est obligatoire',
            'body.required'    => 'Le corps du message est obligatoire',
            'cc.*.email'       => 'Les adresses email en copie doivent être valides',
            'bcc.*.email'      => 'Les adresses email en copie cachée doivent être valides',
        ];
    }
}
