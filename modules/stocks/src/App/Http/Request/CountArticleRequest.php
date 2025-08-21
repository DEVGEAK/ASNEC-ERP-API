<?php

namespace Asnec\Stocks\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class CountArticleRequest extends FormRequest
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
            'article_id' => 'required|exists:articles,id',
            'quantite_comptee' => 'required|numeric|min:0',
            'observations' => 'nullable|string|max:500',
        ];
    }

    public function messages(): array
    {
        return [
            'article_id.required' => 'L\'article est obligatoire',
            'article_id.exists' => 'L\'article sélectionné n\'existe pas',
            'quantite_comptee.required' => 'La quantité comptée est obligatoire',
            'quantite_comptee.numeric' => 'La quantité comptée doit être numérique',
            'quantite_comptee.min' => 'La quantité comptée doit être positive ou nulle',
            'observations.max' => 'Les observations ne doivent pas dépasser 500 caractères',
        ];
    }
}