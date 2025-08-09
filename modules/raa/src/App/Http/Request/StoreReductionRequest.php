<?php

namespace Asnec\Raa\App\Http\Request;

use Asnec\Raa\App\Models\FacturePrestation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreReductionRequest extends FormRequest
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
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'reduction.facture_id' => 'required|exists:factures,id',
            'prestations' => 'required|array',
            'prestations.*.id' => [
                'required',
                'exists:prestations,id',
                function ($attribute, $value, $fail) {
                    $factureId = $this->input('reduction.facture_id');
                    $exists = FacturePrestation::where('facture_id', $factureId)
                        ->where('prestation_id', $value)
                        ->exists();

                    if (!$exists) {
                        $fail("La prestation ID {$value} n'est pas associée à la facture ID {$factureId}.");
                    }
                },
            ],
            'prestations.*.montant_reduction' => 'required|numeric|min:1',
        ];
    }
}
