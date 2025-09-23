<?php

namespace Asnec\Referentiels\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTypeTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $typeTicketId = $this->route('id');

        return [
            'code' => 'required|string|max:20|unique:type_tickets,code,' . $typeTicketId,
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'couleur' => 'nullable|string|max:7',
            'status' => 'nullable|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Le code est obligatoire.',
            'code.unique' => 'Ce code existe déjà.',
            'code.max' => 'Le code ne doit pas dépasser 20 caractères.',
            'name.required' => 'Le nom est obligatoire.',
            'name.max' => 'Le nom ne doit pas dépasser 255 caractères.',
            'couleur.max' => 'La couleur ne doit pas dépasser 7 caractères.',
        ];
    }
}