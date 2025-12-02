<?php

namespace Asnec\Comptabilite\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateVersionPlanComptableRequest extends FormRequest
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
        $id = $this->route('id');
        
        return [
            "code_version_plan_comptable" => "nullable|string|max:50|unique:version_plan_comptable,code_version_plan_comptable," . $id,
            "name" => "required|string|max:255",
            "description" => "required|string",
            "status" => "nullable|boolean|in:true,false,0,1",
            "pays_ids" => "nullable|array",
            "pays_ids.*" => "exists:pays,id",
        ];
    }

    public function messages(): array
    {
        return [
            "code_version_plan_comptable.max" => "Le code version plan comptable ne doit pas dépasser 50 caractères",
            "code_version_plan_comptable.unique" => "Ce code version plan comptable est déjà utilisé",
            "name.required" => "Le nom est obligatoire",
            "name.max" => "Le nom ne doit pas dépasser 255 caractères",
            "description.required" => "La description est obligatoire",
        ];
    }
}

