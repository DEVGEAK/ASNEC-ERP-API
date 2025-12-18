<?php

namespace Asnec\Etablissement\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class StoreNoteRequest extends FormRequest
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
            'evaluation_id' => ['required', 'integer', 'exists:evaluations,id'],
            'eleve_id' => ['required', 'integer', 'exists:eleves,id'],
            'note' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'absence' => ['nullable', 'boolean'],
            'justifiee' => ['nullable', 'boolean'],
            'observation' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'evaluation_id.required' => 'L\'évaluation est obligatoire.',
            'evaluation_id.integer' => 'L\'évaluation doit être un entier.',
            'evaluation_id.exists' => 'L\'évaluation sélectionnée n\'existe pas.',
            'eleve_id.required' => 'L\'élève est obligatoire.',
            'eleve_id.integer' => 'L\'élève doit être un entier.',
            'eleve_id.exists' => 'L\'élève sélectionné n\'existe pas.',
            'note.numeric' => 'La note doit être un nombre.',
            'note.min' => 'La note ne peut pas être négative.',
            'note.max' => 'La note ne peut pas dépasser 100.',
            'absence.boolean' => 'L\'absence doit être un booléen.',
            'justifiee.boolean' => 'La justification doit être un booléen.',
            'observation.string' => 'L\'observation doit être une chaîne de caractères.',
        ];
    }
}

