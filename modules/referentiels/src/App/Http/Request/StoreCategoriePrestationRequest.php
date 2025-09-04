<?php

namespace Asnec\Referentiels\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class StoreCategoriePrestationRequest extends FormRequest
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
            "name" => "required|string|max:255|unique:categorie_prestations",
            "code_categorie_prestation" => "nullable|string|max:50|unique:categorie_prestations",
            "slug" => "nullable|string|max:255|unique:categorie_prestations",
        ];
    }

    public function messages(): array
    {
        return [
            "name.required" => "Le nom est obligatoire",
            "name.unique" => "Ce nom existe déjà",
            "name.max" => "Le nom ne doit pas dépasser 255 caractères",
            "code_categorie_prestation.unique" => "Ce code existe déjà",
            "code_categorie_prestation.max" => "Le code ne doit pas dépasser 50 caractères",
            "slug.unique" => "Ce slug existe déjà",
            "slug.max" => "Le slug ne doit pas dépasser 255 caractères",
        ];
    }
}
