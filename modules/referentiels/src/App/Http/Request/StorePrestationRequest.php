<?php

namespace Asnec\Referentiels\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class StorePrestationRequest extends FormRequest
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
            "name" => "required|unique:prestations",
            "description" => "nullable|string",
            "short_name" => "nullable|string",
            "slug" => "nullable|string",
            "type" => "nullable|in:MEDICAMENT,SOIN,EXAMEN,PRESTATION",
            "duree_estimee" => "nullable|string",
            "categories_bien_service_id" => "nullable|exists:categories_bien_services,id",
            "categorie_prestation_id" => "nullable|integer|exists:categorie_prestations,id",
            "type_prestation_comptable_id" => "nullable|exists:types_prestations_comptables,id",
            "is_active" => "required|boolean",
            "is_free" => "required|boolean",
            "acompte_autorise" => "required|boolean",

            "departments" => "required|array",
            "departments.*.id" => "required|exists:departments,id",
            "departments.*.is_active" => "required|boolean",

            "tarifications" => "required|array",
            "tarifications.*.id" => "required|exists:tarifications,id",
            "tarifications.*.status" => "required|in:active,expirée,prochaine",
            "tarifications.*.type_tarif" => "required|in:standard,vip",
            "tarifications.*.date_debut" => "nullable|date",
            "tarifications.*.date_fin" => "nullable|date|after_or_equal:tarifications.*.date_debut"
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
            "is_active.boolean" => "Le statut actif doit être un booléen.",
            "is_free.boolean" => "Renseignez si la prestation est gratuite ou non.",
            "acompte_autorise.boolean" => "Le champ acompte autorisé doit être un booléen.",
            "departments.required" => "Les départements sont obligatoires.",
            "departments.array" => "Les départements doivent être un tableau.",
            "departments.*.id.required" => "L'ID du département est obligatoire.",
            "departments.*.id.exists" => "Le département sélectionné est invalide.",
            "departments.*.is_active.required" => "Le statut actif du département est obligatoire.",
            "departments.*.is_active.boolean" => "Le statut actif doit être un booléen.",
            "tarifications.required" => "Les tarifications sont obligatoires.",
            "tarifications.array" => "Les tarifications doivent être un tableau.",
            "tarifications.*.status.required" => "Le statut de la tarification est obligatoire.",
            "tarifications.*.status.in" => "Le statut de la tarification doit être parmi : active, expirée, prochaine.",
            "tarifications.*.type_tarif.required" => "Le type de tarification est obligatoire.",
            "tarifications.*.type_tarif.in" => "Le type de tarification doit être parmi : standard, vip.",
            "tarifications.*.date_debut.date" => "La date de début doit être une date valide.",
            "tarifications.*.date_fin.date" => "La date de fin doit être une date valide.",
            "tarifications.*.date_fin.after_or_equal" => "La date de fin doit être égale ou postérieure à la date de début."
        ];
    }


}
