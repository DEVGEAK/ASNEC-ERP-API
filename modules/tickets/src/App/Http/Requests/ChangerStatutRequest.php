<?php

namespace Asnec\Tickets\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ChangerStatutRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'statut' => 'required|in:ouvert,en_cours,en_attente,resolu,ferme,annule',
        ];
    }
}
