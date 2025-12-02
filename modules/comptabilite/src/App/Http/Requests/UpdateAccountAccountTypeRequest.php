<?php

namespace Asnec\Comptabilite\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAccountAccountTypeRequest extends FormRequest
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
            'name' => 'sometimes|required|string|max:255',
            'type' => 'sometimes|required|in:other,receivable,payable,liquidity,asset,liability,equity,income,expense,off_balance',
            'internal_group' => 'nullable|in:asset,liability,equity,income,expense,off_balance',
            'include_initial_balance' => 'nullable|boolean',
            'closing_type' => 'sometimes|required|in:none,balance,years_results',
            'note' => 'nullable|string',
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Le nom est obligatoire',
            'name.max' => 'Le nom ne doit pas dépasser 255 caractères',
            'type.required' => 'Le type est obligatoire',
            'type.in' => 'Le type sélectionné n\'est pas valide',
            'internal_group.in' => 'Le groupe interne sélectionné n\'est pas valide',
            'closing_type.required' => 'Le type de clôture est obligatoire',
            'closing_type.in' => 'Le type de clôture sélectionné n\'est pas valide',
        ];
    }
}

