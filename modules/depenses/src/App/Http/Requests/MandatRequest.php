<?php

namespace Asnec\Depenses\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MandatRequest extends FormRequest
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
            'date_mandat' => 'required|date',
            'montant' => 'required|numeric|min:0',
            'parent_id' => 'nullable|exists:mandats,id',
            'status' => 'nullable',
            'observations' => 'nullable|string',
            'ref' => 'sometimes|string|unique:mandats,ref,' . ($this->mandat ?? ''),
            'files' => 'nullable|array',
            'files.*' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240', // max 10MB
            'delete_old_files' => 'nullable|boolean'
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
            'document_engagement_id.required' => 'Le document d\'engagement est requis',
            'document_engagement_id.exists' => 'Le document d\'engagement sélectionné n\'existe pas',
            'date_mandat.required' => 'La date du mandat est requise',
            'date_mandat.date' => 'La date du mandat doit être une date valide',
            'montant.required' => 'Le montant est requis',
            'montant.numeric' => 'Le montant doit être un nombre',
            'montant.min' => 'Le montant doit être supérieur à 0',
            'parent_id.exists' => 'Le mandat parent sélectionné n\'existe pas',
            'status.required' => 'Le statut est requis',
            'status.string' => 'Le statut doit être une chaîne de caractères',
            'status.in' => 'Le statut doit être effectue, en_attente ou rejete',
            'observations.required' => 'Les observations sont requises',
            'observations.string' => 'Les observations doivent être une chaîne de caractères',
            'ref.unique' => 'Cette référence est déjà utilisée',
            'files.array' => 'Les fichiers doivent être envoyés sous forme de tableau',
            'files.*.file' => 'Le fichier doit être un fichier valide',
            'files.*.mimes' => 'Les fichiers doivent être de type : pdf, doc, docx, jpg, jpeg, png',
            'files.*.max' => 'Les fichiers ne doivent pas dépasser 10 Mo',
            'delete_old_files.boolean' => 'Le champ delete_old_files doit être un booléen'
        ];
    }
}
