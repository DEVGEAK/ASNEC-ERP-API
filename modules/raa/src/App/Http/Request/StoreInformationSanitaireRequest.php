<?php

namespace Asnec\Raa\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class StoreInformationSanitaireRequest extends FormRequest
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
            'patient_id' => ['nullable|exists:patients,id|unique:patients,patient_id'],
        ];
    }

    public function messages(): array
    {
        return [
            'patient_id.unique' => 'Le patient est déjà associé à un autre agent',
        ];
    }
}
