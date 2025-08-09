<?php

namespace Asnec\Budgetaire\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLigneBudgetaireRequest extends FormRequest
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
            'code' => ['nullable', 'string', Rule::unique('ligne_budgetaires', 'code')->ignore($this->route('id'))],
            'titre' => 'sometimes|string',
            'imputation' => 'nullable|string',
            'credits_initiaux' => 'nullable|numeric',
            'credits_finals' => 'nullable|numeric',
            'score_alignement' => 'nullable|numeric',
            'etat' => 'sometimes|in:provisoir,valide'
        ];
    }
}
