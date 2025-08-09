<?php

namespace Asnec\Raa\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePatientRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function rules(): array
    {
        $patienId = $this->route('id');
        return [
            'personne_id' => [
                'nullable',
                'exists:personnes,id',
                Rule::unique('patients', 'personne_id')->ignore($patienId),
            ],
            'email' => ['nullable','string', 'email'],
            'telephone' => ['required', 'string', 'max:20'],
            'adresse' => ['nullable', 'string', 'max:255'],
            'religion' => 'nullable|in:Autre,Athéisme,Judaïsme,Bouddhisme,Hindouisme,Religions traditionnelles africaines,Islam,Christianisme',
            'niveau_etudes' => 'nullable|in:Primaire,Secondaire,Universitaire,Néant',
            'telephone2' => ['nullable', 'string', 'max:20'],

        ];
    }

    public function messages(): array
    {
        return [
            'personne_id.unique' => 'Cette personne est déjà associée à un patient.',
            'email.email' => 'Le champ email doit être une adresse email valide.',
            'email.max' => 'Le champ email ne peut pas dépasser 255 caractères.',
            'telephone.required' => 'Le numéro de téléphone est obligatoire.',
            'telephone.max' => 'Le numéro de téléphone ne peut pas dépasser 20 caractères.',
            'adresse.max' => 'L\'adresse ne peut pas dépasser 255 caractères.',
            'religion.in' => 'La religion doit être parmi les options valides : Autre, Athéisme, Judaïsme, Bouddhisme, Hindouisme, Religions traditionnelles africaines, Islam, Christianisme.',
            'niveau_etudes.in' => 'Le niveau d\'études doit être parmi les options valides : Primaire, Secondaire, Universitaire, Néant.',
            'telephone2.max' => 'Le deuxième numéro de téléphone ne peut pas dépasser 20 caractères.',
        ];
    }

}
