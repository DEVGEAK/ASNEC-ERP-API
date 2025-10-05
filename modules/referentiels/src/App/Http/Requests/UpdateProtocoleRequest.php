<?php

namespace Asnec\Referentiels\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProtocoleRequest extends FormRequest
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
            'nom' => 'required|string|max:200',
            'source_id' => 'required|exists:sources_protocole,id',
            'pathologie_id' => 'required|exists:pathologies,id',
            'version_protocole_id' => 'required|exists:version_protocoles,id',
            'actif' => 'nullable|boolean',

            'prescriptions' => 'nullable|array',
            'prescriptions.*.prestation_id' => 'required_with:prescriptions|exists:prestations,id',
            'prescriptions.*.posologie' => 'required_with:prescriptions|string|max:200',
            'prescriptions.*.duree_jours' => 'nullable|integer',
            'prescriptions.*.voie_administration' => 'nullable|in:ORALE,IV,IM,SC,TOPICALE',
            'prescriptions.*.condition_prescription' => 'nullable|string|max:500',

            'medicaments_alternatifs' => 'nullable|array',
            'medicaments_alternatifs.*' => 'exists:prestations,id',
        ];
    }
}
