<?php

namespace Asnec\Referentiels\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class UpdateGroupRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation()
    {
        if (!$this->has('status')) {
            $this->merge([
                'status' => 0,
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            "name" => "required|unique:groups,name," . $this->route("id"),
            "description" => "required",
            "status" => "boolean",
            "users" => "nullable|array",
            "users.*" => "exists:users,id"
        ];
    }

    public function messages(): array
    {
        return [
            "name.required" => "Le nom du groupe est obligatoire",
            "name.unique" => "Le nom du groupe est déjà utilisé",
            "description.required" => "La description du groupe est obligatoire",
            "users.*.exists" => "L'utilisateur n'existe pas"
        ];
    }
}
