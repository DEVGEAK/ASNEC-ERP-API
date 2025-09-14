<?php

namespace Asnec\Budget\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCategoriePlanComptableRequest extends FormRequest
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
            "name" => "required|string|max:255",
            "description" => "nullable|string",
        ];
    }

    public function messages(): array
    {
        return [
            "name.required" => "Le nom est obligatoire",
            "name.max" => "Le nom ne doit pas dépasser 255 caractères",
            "description.string" => "La description doit être une chaîne de caractères",
        ];
    }
}