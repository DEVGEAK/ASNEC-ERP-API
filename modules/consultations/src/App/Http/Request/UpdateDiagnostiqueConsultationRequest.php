<?php

namespace Asnec\Consultations\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDiagnostiqueConsultationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'pathologie_id' => 'required|exists:pathologies,id',
            'consultation_id' => 'required|exists:consultations,id',
            'statut_examen' => 'nullable|in:positif,negatif,normal,anormal,indetermine',
            'date_resultat' => 'nullable|date',
            'observations' => 'nullable|string',
            'recommandations' => 'nullable|string',
            'gravite' => 'nullable|in:legere,moderee,severe,critique',
        ];
    }
}
