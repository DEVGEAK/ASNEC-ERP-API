<?php

namespace Asnec\Referentiels\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UpdateCategoryPrestationRequest extends FormRequest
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
        $categoryId = $this->route('id');
        
        return [
            "name" => [
                "required",
                "string", 
                "max:255",
                Rule::unique('categorie_prestations')->ignore($categoryId)
            ],
            "code_categorie_prestation" => [
                "nullable",
                "string", 
                "max:50",
                Rule::unique('categorie_prestations')->ignore($categoryId)
            ],
            "slug" => [
                "nullable",
                "string", 
                "max:255",
                Rule::unique('categorie_prestations')->ignore($categoryId)
            ],
            "type" => "required|in:ARTICLE,SERVICE",
            "compte_stock_plan_comptable_id" => ["nullable", "integer", function ($attribute, $value, $fail) {
                if ($value !== null && $value !== '' && $value !== 0) {
                    if (!DB::table('plan_comptable')->where('id', $value)->exists()) {
                        $fail('Le compte comptable sélectionné pour le stock n\'existe pas.');
                    }
                }
            }],
            "compte_variation_stock_plan_comptable_id" => ["nullable", "integer", function ($attribute, $value, $fail) {
                if ($value !== null && $value !== '' && $value !== 0) {
                    if (!DB::table('plan_comptable')->where('id', $value)->exists()) {
                        $fail('Le compte comptable sélectionné pour la variation de stock n\'existe pas.');
                    }
                }
            }],
            "compte_plan_comptable_vente_id" => ["nullable", "integer", function ($attribute, $value, $fail) {
                if ($value !== null && $value !== '' && $value !== 0) {
                    if (!DB::table('plan_comptable')->where('id', $value)->exists()) {
                        $fail('Le compte comptable sélectionné pour la vente n\'existe pas.');
                    }
                }
            }],
            "compte_plan_comptable_achat_id" => ["nullable", "integer", function ($attribute, $value, $fail) {
                if ($value !== null && $value !== '' && $value !== 0) {
                    if (!DB::table('plan_comptable')->where('id', $value)->exists()) {
                        $fail('Le compte comptable sélectionné pour l\'achat n\'existe pas.');
                    }
                }
            }],
            "taxe_ids" => "nullable|array",
            "taxe_ids.*" => "integer|exists:taxes,id",
        ];
    }
    
    /**
     * Préparer les données pour la validation.
     * Convertit les chaînes vides et 0 en null pour les champs nullable.
     * S'assure que les champs sont toujours présents dans la requête, même s'ils sont null.
     */
    protected function prepareForValidation(): void
    {
        $nullableFields = [
            'compte_stock_plan_comptable_id',
            'compte_variation_stock_plan_comptable_id',
            'compte_plan_comptable_vente_id',
            'compte_plan_comptable_achat_id',
        ];
        
        foreach ($nullableFields as $field) {
            // Récupérer la valeur depuis l'input ou all()
            $value = $this->input($field);
            
            // Si le champ n'existe pas du tout dans la requête, le laisser à null
            if (!$this->has($field)) {
                $this->merge([$field => null]);
                continue;
            }
            
            // Convertir les valeurs vides, null, 0, ou chaînes en null
            if ($value === '' || $value === '0' || $value === 0 || $value === null) {
                $this->merge([$field => null]);
            } else {
                // S'assurer que c'est un entier
                $this->merge([$field => (int) $value]);
            }
        }
    }

    public function messages(): array
    {
        return [
            "name.required" => "Le nom est obligatoire",
            "name.unique" => "Ce nom existe déjà",
            "name.max" => "Le nom ne doit pas dépasser 255 caractères",
            "code_categorie_prestation.unique" => "Ce code existe déjà",
            "code_categorie_prestation.max" => "Le code ne doit pas dépasser 50 caractères",
            "slug.unique" => "Ce slug existe déjà",
            "slug.max" => "Le slug ne doit pas dépasser 255 caractères",
        ];
    }
}
