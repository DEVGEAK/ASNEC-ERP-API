<?php

namespace Asnec\Referentiels\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'titre' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|required|string',
            'type_ticket_id' => 'sometimes|required|exists:type_tickets,id',
            'priorite' => 'sometimes|required|in:critique,haute,moyenne,basse',
            'urgence' => 'sometimes|in:critique,haute,moyenne,basse',
            'impact' => 'sometimes|in:critique,haute,moyenne,basse',
            'statut' => 'sometimes|in:nouveau,ouvert,en_cours,en_attente,resolu,ferme,annule',
            'tiers_id' => 'sometimes|required|integer',
            'department_id' => 'sometimes|required|exists:departments,id',
            'assigned_to' => 'nullable|integer',
            'date_emission' => 'nullable|date',
            'date_ouverture' => 'nullable|date',
            'date_prise_charge' => 'nullable|date',
            'date_resolution' => 'nullable|date',
            'date_fermeture' => 'nullable|date',
        ];
    }

    public function messages(): array
    {
        return [
            'titre.required' => 'Le titre est obligatoire.',
            'titre.max' => 'Le titre ne doit pas dépasser 255 caractères.',
            'description.required' => 'La description est obligatoire.',
            'type_ticket_id.required' => 'Le type de ticket est obligatoire.',
            'type_ticket_id.exists' => 'Le type de ticket sélectionné n\'existe pas.',
            'priorite.required' => 'La priorité est obligatoire.',
            'priorite.in' => 'La priorité doit être : critique, haute, moyenne ou basse.',
            'urgence.in' => 'L\'urgence doit être : critique, haute, moyenne ou basse.',
            'impact.in' => 'L\'impact doit être : critique, haute, moyenne ou basse.',
            'statut.in' => 'Le statut doit être : nouveau, ouvert, en_cours, en_attente, resolu, ferme ou annule.',
            'tiers_id.required' => 'Le tiers est obligatoire.',
            'department_id.required' => 'Le département est obligatoire.',
            'department_id.exists' => 'Le département sélectionné n\'existe pas.',
        ];
    }
}