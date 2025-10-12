<?php

namespace Asnec\Referentiels\App\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Request de validation pour l'analyse des symptômes
 * 
 * Valide que les données envoyées pour l'analyse sont correctes :
 * - symptomes_ids doit être un tableau non vide
 * - Chaque ID doit être un entier positif
 * - Les IDs doivent exister dans la table symptomes
 */
class AnalyseSymptomesRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Tout utilisateur authentifié peut analyser des symptômes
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
            'symptomes_ids' => [
                'required',
                'array',
                'min:1'
            ],
            'symptomes_ids.*' => [
                'required',
                'integer',
                'min:1',
                'exists:symptomes,id'
            ],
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
            'symptomes_ids.required' => 'La liste des symptômes est obligatoire',
            'symptomes_ids.array' => 'Les symptômes doivent être fournis sous forme de tableau',
            'symptomes_ids.min' => 'Au moins un symptôme doit être fourni',
            'symptomes_ids.*.required' => 'Chaque ID de symptôme est requis',
            'symptomes_ids.*.integer' => 'Chaque ID de symptôme doit être un nombre entier',
            'symptomes_ids.*.min' => 'Chaque ID de symptôme doit être positif',
            'symptomes_ids.*.exists' => 'Un ou plusieurs symptômes n\'existent pas dans la base de données',
        ];
    }

    /**
     * Handle a failed validation attempt.
     *
     * @param Validator $validator
     * @throws HttpResponseException
     */
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            response()->json([
                'success' => false,
                'message' => 'Erreur de validation',
                'errors' => $validator->errors()
            ], 422)
        );
    }
}

