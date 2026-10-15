<?php

namespace Asnec\Tickets\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTicketRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'titre'        => 'sometimes|string|max:255',
            'description'  => 'nullable|string',
            'priorite'     => 'sometimes|in:critique,haute,normale,basse',
            'categorie_id' => 'nullable|exists:ticket_categories,id',
            'tiers_id'     => 'nullable|exists:tiers,id',
            'projet_id'    => 'nullable|exists:projets,id',
            'date_echeance'=> 'nullable|date',
            'temps_passe'  => 'nullable|integer|min:0',
        ];
    }
}
