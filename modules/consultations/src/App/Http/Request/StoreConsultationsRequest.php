<?php

namespace Asnec\Consultations\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class StoreConsultationsRequest extends FormRequest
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
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'nullable|in:active,inactive',
            'created_by' => 'nullable|exists:users,id',
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Le nom est obligatoire',
            'name.string' => 'Le nom doit être une chaîne de caractères',
            'name.max' => 'Le nom ne doit pas dépasser :max caractères',
            'description.string' => 'La description doit être une chaîne de caractères',
            'status.in' => 'Le statut doit être actif ou inactif',
            'created_by.exists' => 'L\'utilisateur créateur sélectionné est invalide',
        ];
    }
}
