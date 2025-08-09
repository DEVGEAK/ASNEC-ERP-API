<?php

namespace Asnec\Depenses\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ShareDocumentRequest extends FormRequest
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
            'document_engagement_id' => 'required|exists:document_engagements,id',
            'department_receive_id' => 'required|exists:departments,id',
            'user_receive_id' => 'nullable|exists:users,id',
            'status' => 'required',
            'motif' => 'nullable|string|max:255',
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
            'document_engagement_id.required' => 'Le document est requis',
            'document_engagement_id.exists' => 'Le document sélectionné n\'existe pas',
            'department_receive_id.required' => 'Le département de réception est requis',
            'department_receive_id.exists' => 'Le département de réception sélectionné n\'existe pas',
            'motif.max' => 'Le motif ne doit pas dépasser 255 caractères'
        ];
    }
}
