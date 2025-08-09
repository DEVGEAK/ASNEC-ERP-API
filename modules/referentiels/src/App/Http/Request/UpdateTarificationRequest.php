<?php

namespace Asnec\Referentiels\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTarificationRequest extends FormRequest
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
            "price" => "required|unique:tarifications,price," . $this->route("id"),
            "prestations.*.id" => "required|exists:prestations,id",
            "prestations.*.is_active" => "required|boolean"
        ];
    }

    public function messages(): array
    {
        return [
            "price.required" => "Le prix est obligatoire.",
            "price.unique" => "Le prix est déjà utilisé.",

            "prestations.*.id.required" => "L'identifiant de la prestation est obligatoire.",
            "prestations.*.id.exists" => "La prestation sélectionnée est invalide.",

            "prestations.*.is_active.required" => "Le statut actif est obligatoire.",
            "prestations.*.is_active.boolean" => "Le statut actif doit être un booléen (true ou false)."
        ];
    }

}
