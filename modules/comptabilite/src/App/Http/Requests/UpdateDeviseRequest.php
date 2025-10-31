<?php

namespace Asnec\Comptabilite\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDeviseRequest extends FormRequest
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
        $deviseId = $this->route('id');

        return [
            'code' => 'required|string|max:10|unique:devises,code,' . $deviseId,
            'name' => 'required|string|max:100',
            'actif' => 'boolean',
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'Le code de la devise est obligatoire.',
            'code.unique' => 'Ce code de devise existe déjà.',
            'code.max' => 'Le code ne doit pas dépasser 10 caractères.',
            'name.required' => 'Le nom de la devise est obligatoire.',
            'name.max' => 'Le nom ne doit pas dépasser 100 caractères.',
        ];
    }
}

