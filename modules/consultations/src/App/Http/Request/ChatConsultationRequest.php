<?php

namespace Asnec\Consultations\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class ChatConsultationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // L'authentification est gérée par le middleware
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'patient_id' => 'required|integer|exists:patients,id',
            'message' => 'required|string|min:3|max:1000',
            'conversation_history' => 'nullable|array',
            'conversation_history.*.role' => 'required_with:conversation_history|string|in:user,assistant',
            'conversation_history.*.content' => 'required_with:conversation_history|string',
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
            'patient_id.required' => 'L\'identifiant du patient est requis',
            'patient_id.integer' => 'L\'identifiant du patient doit être un nombre entier',
            'patient_id.exists' => 'Le patient n\'existe pas',
            'message.required' => 'Le message est requis',
            'message.string' => 'Le message doit être une chaîne de caractères',
            'message.min' => 'Le message doit contenir au moins :min caractères',
            'message.max' => 'Le message ne peut pas dépasser :max caractères',
            'conversation_history.array' => 'L\'historique de conversation doit être un tableau',
            'conversation_history.*.role.required_with' => 'Le rôle est requis pour chaque message de l\'historique',
            'conversation_history.*.role.in' => 'Le rôle doit être "user" ou "assistant"',
            'conversation_history.*.content.required_with' => 'Le contenu est requis pour chaque message de l\'historique',
        ];
    }
}
