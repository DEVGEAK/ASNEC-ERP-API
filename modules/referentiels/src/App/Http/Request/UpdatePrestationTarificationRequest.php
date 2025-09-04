<?php

namespace Asnec\Referentiels\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePrestationTarificationRequest extends FormRequest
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
            "prestation_id" => "required|exists:prestations,id",
            "tarification_id" => "required|exists:tarifications,id",
            "status" => "required|in:active,expirée,prochaine",
            "type_tarif" => "required|in:standard,vip"
        ];
    }

    public function messages(): array
    {
        return [
            "prestation_id.required" => "L'identifiant de la prestation est obligatoire.",
            "prestation_id.exists" => "La prestation sélectionnée est invalide.",

            "tarification_id.required" => "L'identifiant de la tarification est obligatoire.",
            "tarification_id.exists" => "La tarification sélectionnée est invalide.",

            "status.required" => "Le statut est obligatoire.",
            "status.in" => "Le statut doit être 'active', 'expirée' ou 'prochaine'.",

            "type_tarif.required" => "Le type de tarif est obligatoire.",
            "type_tarif.in" => "Le type de tarif doit être 'standard' ou 'vip'."
        ];
    }
}
