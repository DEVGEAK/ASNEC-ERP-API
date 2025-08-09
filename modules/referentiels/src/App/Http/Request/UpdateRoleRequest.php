<?php

namespace Asnec\Referentiels\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRoleRequest extends FormRequest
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
            "name" => "required|unique:roles,name," . $this->route("id"),
            "description" => "required",
            "status" => "required|boolean",
            "permissions" => "required|array",
            "permissions.*" => "exists:permissions,id"
        ];
    }

    public function messages(): array
    {
        return [
            "name.required" => "Le nom du rôle est obligatoire",
            "name.unique" => "Le nom du rôle est déjà utilisé",
            "description.required" => "La description du rôle est obligatoire",
            "permissions.required" => "Les permissions du rôle sont obligatoires",
            "permissions.array" => "Les permissions du rôle doivent être un tableau",
        ];
    }
}
