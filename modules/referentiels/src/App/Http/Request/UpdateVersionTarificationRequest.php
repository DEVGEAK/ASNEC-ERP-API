<?php

namespace Asnec\Referentiels\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class UpdateVersionTarificationRequest extends FormRequest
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
            "version" => "required|string|max:255|unique:version_tarifications,version," . $this->route("id"),
            "date_debut" => "nullable|date",
            "date_fin" => "nullable|date|after:date_debut"
        ];
    }

    public function messages(): array
    {
        return [
            "version.required" => "La version est obligatoire.",
            "version.string" => "La version doit être une chaîne de caractères.",
            "version.max" => "La version ne peut pas dépasser 255 caractères.",
            "version.unique" => "Cette version existe déjà.",

            "date_debut.date" => "La date de début doit être une date valide.",
            "date_fin.date" => "La date de fin doit être une date valide.",
            "date_fin.after" => "La date de fin doit être postérieure à la date de début."
        ];
    }
}
