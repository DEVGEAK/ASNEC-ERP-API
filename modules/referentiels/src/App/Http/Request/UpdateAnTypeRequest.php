<?php

namespace Asnec\Referentiels\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAnTypeRequest extends FormRequest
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
            'name' => 'required|string|max:255' . $this->route("id"),
            'slug' => 'nullable|string|max:255|unique:ant_types,slug',
            'description' => 'nullable|string',
            'posted' => 'boolean',
            'categorie' => 'required|in:type_allergie,type_antecedent,categorie_antecedent',
            'parent_id' => 'nullable|exists:ant_types,id',
        ];
    }

    public function messages(): array
    {
        return [
            "name.required" => "Le nom est obligatoire",
            "name.unique" => "Ce nom existe déjà",
            "description.required" => "La description est obligatoire",
        ];
    }
}
