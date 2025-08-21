<?php

namespace Asnec\Stocks\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class StoreInventaireRequest extends FormRequest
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
            'entrepot_id' => 'required|exists:departments,id',
            'date_inventaire' => 'required|date|after_or_equal:today',
            'type_inventaire' => 'required|in:COMPLET,PARTIEL,TOURNANT',
            'observations' => 'nullable|string|max:1000',
            
            // Pour inventaire partiel - articles à inclure
            'articles_inclus' => 'sometimes|array',
            'articles_inclus.*' => 'exists:articles,id',
            
            // Pour inventaire par catégorie
            'categories_incluses' => 'sometimes|array',
            'categories_incluses.*' => 'exists:categories_articles,id',
        ];
    }

    public function messages(): array
    {
        return [
            'entrepot_id.required' => 'L\'entrepôt est obligatoire',
            'entrepot_id.exists' => 'L\'entrepôt sélectionné n\'existe pas',
            'date_inventaire.required' => 'La date d\'inventaire est obligatoire',
            'date_inventaire.date' => 'La date d\'inventaire doit être une date valide',
            'date_inventaire.after_or_equal' => 'La date d\'inventaire ne peut pas être antérieure à aujourd\'hui',
            'type_inventaire.required' => 'Le type d\'inventaire est obligatoire',
            'type_inventaire.in' => 'Le type d\'inventaire doit être COMPLET, PARTIEL ou TOURNANT',
            'observations.max' => 'Les observations ne doivent pas dépasser 1000 caractères',
            'articles_inclus.array' => 'Les articles inclus doivent être un tableau',
            'articles_inclus.*.exists' => 'Un des articles sélectionnés n\'existe pas',
            'categories_incluses.array' => 'Les catégories incluses doivent être un tableau',
            'categories_incluses.*.exists' => 'Une des catégories sélectionnées n\'existe pas',
        ];
    }

    /**
     * Validation conditionnelle personnalisée
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $data = $this->all();
            
            // Pour un inventaire partiel, soit des articles soit des catégories doivent être spécifiés
            if (isset($data['type_inventaire']) && $data['type_inventaire'] === 'PARTIEL') {
                if (empty($data['articles_inclus']) && empty($data['categories_incluses'])) {
                    $validator->errors()->add('articles_inclus', 'Pour un inventaire partiel, vous devez spécifier des articles ou des catégories');
                    $validator->errors()->add('categories_incluses', 'Pour un inventaire partiel, vous devez spécifier des articles ou des catégories');
                }
            }
        });
    }
}