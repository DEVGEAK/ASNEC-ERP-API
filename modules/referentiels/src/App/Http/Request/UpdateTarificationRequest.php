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
            "version_tarification_id" => "required|exists:version_tarifications,id",
            "comments" => "nullable|string",
            "price" => "required|numeric|min:0",
            "prestations.*.id" => "required|exists:prestations,id",
            "prestations.*.status" => "required|in:active,expirée,prochaine",
            "prestations.*.type_tarif" => "required|in:standard,vip"
        ];
    }

    public function messages(): array
    {
        return [
            "version_tarification_id.exists" => "La version de tarification sélectionnée est invalide.",
            
            "price.required" => "Le prix est obligatoire.",
            "price.numeric" => "Le prix doit être un nombre.",
            "price.min" => "Le prix doit être supérieur ou égal à 0.",

            "prestations.*.id.required" => "L'identifiant de la prestation est obligatoire.",
            "prestations.*.id.exists" => "La prestation sélectionnée est invalide.",

            "prestations.*.status.required" => "Le statut est obligatoire.",
            "prestations.*.status.in" => "Le statut doit être 'active', 'expirée' ou 'prochaine'.",

            "prestations.*.type_tarif.required" => "Le type de tarif est obligatoire.",
            "prestations.*.type_tarif.in" => "Le type de tarif doit être 'standard' ou 'vip'."
        ];
    }

}
