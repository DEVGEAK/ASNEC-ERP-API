<?php

namespace Asnec\Depenses\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LiquidationRequest extends FormRequest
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
            'bon_engagement_id' => 'nullable|exists:bon_engagements,id',
            'document_engagement_id' => 'required|exists:document_engagements,id',
            'date_liquidation' => 'required|date',
            'status' => 'nullable',
            //'status' => 'required|in:effectue,en_attente,rejete',
            'observations' => 'nullable|string',
            'ref' => 'sometimes|string|unique:liquidations,ref,' . ($this->liquidation ?? ''),
            'files' => 'nullable|array',
            'files.*' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240', // max 10MB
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
            'bon_engagement_id.required' => 'Le bon d\'engagement est requis',
            'bon_engagement_id.exists' => 'Le bon d\'engagement sélectionné n\'existe pas',
            'document_engagement_id.required' => 'Le document d\'engagement est requis',
            'document_engagement_id.exists' => 'Le document d\'engagement sélectionné n\'existe pas',
            'date_liquidation.required' => 'La date de liquidation est requise',
            'date_liquidation.date' => 'La date de liquidation doit être une date valide',
            'observations.string' => 'Les observations doivent être une chaîne de caractères',
            'ref.unique' => 'Cette référence est déjà utilisée',
            'files.array' => 'Les fichiers doivent être envoyés sous forme de tableau',
            'files.*.file' => 'Le fichier doit être un fichier valide',
            'files.*.mimes' => 'Les fichiers doivent être de type : pdf, doc, docx, jpg, jpeg, png',
            'files.*.max' => 'Les fichiers ne doivent pas dépasser 10 Mo',
        ];
    }
}
