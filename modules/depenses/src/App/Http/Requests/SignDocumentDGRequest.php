<?php

namespace Asnec\Depenses\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SignDocumentDGRequest extends FormRequest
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
            'document_engagement_id' => 'required|integer|exists:document_engagements,id',
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array
     */
    public function messages(): array
    {
        return [
            'document_engagement_id.required' => 'L\'identifiant du document est requis',
            'document_engagement_id.integer' => 'L\'identifiant du document doit être un nombre entier',
            'document_engagement_id.exists' => 'Le document spécifié n\'existe pas',
        ];
    }
} 