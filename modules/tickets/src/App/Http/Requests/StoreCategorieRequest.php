<?php

namespace Asnec\Tickets\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCategorieRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'nom'    => 'required|string|max:100',
            'couleur'=> 'sometimes|string|max:30',
            'icone'  => 'nullable|string|max:100',
            'ordre'  => 'sometimes|integer|min:0',
        ];
    }
}
