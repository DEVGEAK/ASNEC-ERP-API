<?php

namespace Asnec\Raa\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class StoreAssurancePrestationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Modifiez selon votre logique d'autorisation
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'assurance_prestation' => 'nullable|array',
            'assurance_prestation.*.prestation_id' => 'nullable|exists:prestations,id',
            'assurance_prestation.*.taux' => 'nullable|regex:/^\d+(\.\d{1,2})?$/|min:0|max:100',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     */
    public function attributes(): array
    {
        return [
            'assurance_prestation' => 'Prestations d\'assurance',
            'assurance_prestation.*.prestation_id' => 'Prestation',
            'assurance_prestation.*.taux' => 'Taux de couverture',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation()
    {
        if ($this->has('assurance_prestation')) {
            return;
        }

        // Si les données sont soumises directement sans la clé 'assurance_prestation'
        if ($this->has('0') && array_key_exists('prestation_id', $this->input('0'))) {
            $this->merge([
                'assurance_prestation' => $this->all()
            ]);
        }
    }

    /**
     * Get validated data in the format expected by the service.
     */
    public function validated($key = null, $default = null)
    {
        $validated = parent::validated($key, $default);

        // Si on demande seulement la partie assurance_prestation
        if ($key === 'assurance_prestation') {
            return $validated['assurance_prestation'] ?? [];
        }

        // Sinon, on retourne juste le tableau des prestations
        return $validated['assurance_prestation'] ?? [];
    }
}
