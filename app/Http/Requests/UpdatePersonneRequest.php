<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePersonneRequest extends FormRequest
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
            'nom' => ['required', 'string', 'max:255'],
            'prenom' => ['required', 'string', 'max:255'],
            'date_naissance' => ['nullable', 'date'],
            'lieu_naissance' => ['nullable', 'string', 'max:255'],
            'etat_civil' => ['nullable', 'string', 'in:Célibataire,Concubinage,Marié(e),Veuf(ve)'],
            'sexe' => ['required', 'string', 'max:15'],
            'groupe_sanguin' => ['nullable', 'string', 'max:15'],
            'statut_vie' => ['nullable', 'string', 'max:255'],
            'date_deces' => ['nullable', 'date'],
            'nom_pere' => ['nullable', 'string', 'max:255'],
            'prenom_pere' => ['nullable', 'string', 'max:255'],
            'nom_mere' => ['nullable', 'string', 'max:255'],
            'prenom_mere' => ['nullable', 'string', 'max:255'],
            'type_piece_identite' => ['nullable', 'string', 'max:20'],
            'numero_piece_identite' => ['nullable', 'string', 'max:255'],
            'date_delivrance_piece_identite' => ['nullable', 'date'],
            'date_expiration_piece_identite' => ['nullable', 'date'],
            'nationnalite' => ['nullable', 'string', 'max:255'],
            'image_path' => ['nullable', 'string', 'max:255'],
            'signature' => ['nullable', 'string', 'max:255'],
            'empreinte' => ['nullable', 'string', 'max:255'],
            'created_by' => ['nullable', 'exists:users,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'nom.required' => 'Le nom est obligatoire',
            'prenom.required' => 'Le prenom est obligatoire',
            'date_naissance.required' => 'La date de naissance est obligatoire',
            'sexe.required' => 'Le sexe est obligatoire',
            'etat_civil.in' => 'L\'état civil doit être : Célibataire, Concubinage, Marié(e), ou Veuf(ve)',
        ];
    }
}
