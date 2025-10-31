<?php

namespace Asnec\Referentiels\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePrestationRequest extends FormRequest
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
            "name" => "required|unique:prestations,name," . $this->route("id"),
            "description" => "nullable|string",
            "short_name" => "nullable|string",
            "slug" => "nullable|string",
            "type" => "nullable|in:MEDICAMENT,SOIN,EXAMEN,PRESTATION",
            "duree_estimee" => "nullable|string",
            "categories_bien_service_id" => "nullable|exists:categories_bien_services,id",
            "categorie_prestation_id" => "nullable|integer|exists:categorie_prestations,id",
            "type_prestation_comptable_id" => "nullable|exists:types_prestations_comptables,id",
            "is_active" => "sometimes|boolean",
            "is_free" => "sometimes|boolean",
            "acompte_autorise" => "sometimes|boolean",
            "departments" => "sometimes|array",
            "departments.*.id" => "required_with:departments|exists:departments,id",
            "departments.*.is_active" => "required_with:departments|boolean"
        ];
    }

    public function messages(): array
    {
        return [
            "name.required" => "Le nom de la prestation est obligatoire.",
            "name.unique" => "Le nom de la prestation est déjà utilisé.",
            "description.string" => "La description doit être une chaîne de caractères.",
            "short_name.string" => "Le nom court doit être une chaîne de caractères.",
            "slug.string" => "Le slug doit être une chaîne de caractères.",
            "type.in" => "Le type doit être parmi : MEDICAMENT, SOIN, EXAMEN, PRESTATION.",
            "duree_estimee.string" => "La durée estimée doit être une chaîne de caractères.",
            "categorie_prestation_id.exists" => "La catégorie de prestation sélectionnée est invalide.",
            "type_prestation_comptable_id.exists" => "Le type de prestation comptable sélectionné est invalide.",
            "is_active.boolean" => "Le statut actif doit être un booléen (true ou false).",
            "is_free.boolean" => "Le statut gratuit doit être un booléen (true ou false).",
            "acompte_autorise.boolean" => "L'acompte autorisé doit être un booléen (true ou false).",
            "departments.array" => "Les départements doivent être un tableau.",
            "departments.*.id.required_with" => "L'ID du département est obligatoire.",
            "departments.*.id.exists" => "Le département sélectionné est invalide.",
            "departments.*.is_active.required_with" => "Le statut actif du département est obligatoire.",
            "departments.*.is_active.boolean" => "Le statut actif doit être un booléen."
        ];
    }
}
