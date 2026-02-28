<?php

namespace Asnec\Crm\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeLeadStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'etat_lead' => ['required', Rule::in(['NOUVEAU', 'QUALIFIE', 'PROPOSITION', 'GAGNE', 'PERDU', 'STANDBY'])],
            'raison' => 'nullable|string',
            'raison_perte_id' => 'nullable|exists:raison_perte,id',
            'raison_gagne_id' => 'nullable|exists:raison_gagne,id',
        ];
    }
}
