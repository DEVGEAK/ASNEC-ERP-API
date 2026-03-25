<?php

namespace Asnec\Projet\App\Http\Request\Tache;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStatutTacheRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'statut' => 'required|string|in:a_faire,en_cours,en_revue,terminee,bloquee',
        ];
    }

    public function messages(): array
    {
        return [
            'statut.required' => 'Le statut est obligatoire.',
            'statut.in'       => 'Le statut doit être : a_faire, en_cours, en_revue, terminee ou bloquee.',
        ];
    }
}
