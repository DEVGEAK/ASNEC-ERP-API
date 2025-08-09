<?php

namespace Asnec\Referentiels\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class StoreFonctionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            "name" => "required|unique:fonctions",
            "description" => "required",
        ];
    }

    public function messages(): array
    {
        return [
            "name.required" => "Le nom de la fonction est obligatoire",
            "name.unique" => "Le nom de la fonction est déjà utilisé",
            "description.required" => "La description de la fonction est obligatoire"
        ];
    }
}
