<?php

namespace Asnec\Projet\App\Http\Request\Tache;

use Illuminate\Foundation\Http\FormRequest;

class AssignerTacheRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_id' => 'required|integer|exists:users,id',
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.required' => 'L\'utilisateur est obligatoire.',
            'user_id.exists'   => 'L\'utilisateur sélectionné est invalide.',
        ];
    }
}
