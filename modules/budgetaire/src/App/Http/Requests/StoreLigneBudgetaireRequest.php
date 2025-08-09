<?php

namespace Asnec\Budgetaire\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreLigneBudgetaireRequest extends FormRequest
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
            'code' => 'nullable|string|unique:ligne_budgetaires,code',
            'titre' => 'required|string',
            'imputation' => 'nullable|string',
            'credits_initiaux' => 'nullable|numeric',
            'credits_finals' => 'nullable|numeric',
            'score_alignement' => 'nullable|numeric',
            'etat' => 'required|in:provisoir,valide'
        ];
    }
}
