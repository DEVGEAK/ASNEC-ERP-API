<?php

namespace Asnec\Projet\App\Http\Request\Phase;

use Illuminate\Foundation\Http\FormRequest;

class ReordonnerPhasesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ordre'          => 'required|array|min:1',
            'ordre.*.id'     => 'required|integer|exists:phases,id',
            'ordre.*.ordre'  => 'required|integer|min:1',
        ];
    }

    public function messages(): array
    {
        return [
            'ordre.required'         => 'La liste des phases est obligatoire.',
            'ordre.array'            => 'La liste des phases doit être un tableau.',
            'ordre.*.id.required'    => 'L\'identifiant de chaque phase est obligatoire.',
            'ordre.*.id.exists'      => 'Une phase sélectionnée est invalide.',
            'ordre.*.ordre.required' => 'L\'ordre de chaque phase est obligatoire.',
        ];
    }
}
