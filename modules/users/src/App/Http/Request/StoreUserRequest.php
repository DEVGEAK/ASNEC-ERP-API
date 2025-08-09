<?php

namespace Asnec\Users\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class StoreUserRequest extends FormRequest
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
            'username' => 'required|string|max:255|unique:users,username',
            'email' => 'nullable|string|email|max:255|unique:users,email',
            'password' => 'required|string|min:8',
            'pin' => 'nullable|string|max:255',
            'status' => 'nullable|in:active,inactive',
            'account_activation_start_date' => 'nullable|date',
            'account_expiration_date' => 'nullable|date',
            'agent_id' => 'nullable|exists:agents,id|unique:users,agent_id',
            'created_by' => 'nullable|exists:users,id',
            'updated_by' => 'nullable|exists:users,id',
            'roles' => 'nullable|array',
            'roles.*' => 'exists:roles,id',
            'groups' => 'nullable|array',
            'groups.*' => 'exists:groups,id',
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
            'username.required' => 'Le username est obligatoire',
            'username.string' => 'Le username doit être une chaîne de caractères',
            'username.max' => 'Le username ne doit pas dépasser :max caractères',
            'username.unique' => 'Le username est déjà utilisé',
            'email.required' => 'L\'adresse e-mail est obligatoire',
            'email.string' => 'L\'adresse e-mail doit être une chaîne de caractères',
            'email.email' => 'L\'adresse e-mail doit être une adresse e-mail valide',
            'email.max' => 'L\'adresse e-mail ne doit pas dépasser :max caractères',
            'email.unique' => 'L\'adresse e-mail est déjà utilisée',
            'password.required' => 'Le mot de passe est obligatoire',
            'password.string' => 'Le mot de passe doit être une chaîne de caractères',
            'password.min' => 'Le mot de passe doit contenir au moins :min caractères',
            'pin.string' => 'Le code PIN doit être une chaîne de caractères',
            'pin.max' => 'Le code PIN ne doit pas dépasser :max caractères',
            'status.required' => 'Le statut est obligatoire',
            'status.in' => 'Le statut doit être actif ou inactif',
            'account_activation_start_date.date' => 'La date de début d\'activation du compte doit être une date',
            'account_expiration_date.date' => 'La date d\'expiration du compte doit être une date',
            'last_login_at.date_format' => 'La date de dernière connexion doit être une date au format :format',
            'last_action_at.date_format' => 'La date de la dernière action doit être une date au format :format',
            'agent_id.unique' => 'L\'agent est déjà associé à un autre utilisateur',
            'agent_id.exists' => 'L\'agent sélectionné n\'existe pas',
            'created_by.exists' => 'L\'utilisateur créateur sélectionné est invalide',
            'updated_by.exists' => 'L\'utilisateur modificateur sélectionné est invalide',
        ];
    }
}
