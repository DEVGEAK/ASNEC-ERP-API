<?php

namespace Asnec\Referentiels\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        \Log::info('🛡️ [StoreTicketRequest] Authorization check');
        return true;
    }

    public function rules(): array
    {
        \Log::info('📋 [StoreTicketRequest] Définition des règles de validation');
        \Log::info('📥 [StoreTicketRequest] Données reçues:', $this->all());

        return [
            'titre' => 'required|string|max:255',
            'description' => 'required|string',
            'type_ticket_id' => 'required|exists:type_tickets,id',
            'priorite' => 'required|in:critique,haute,moyenne,basse',
            'urgence' => 'in:critique,haute,moyenne,basse',
            'impact' => 'in:critique,haute,moyenne,basse',
            'tiers_id' => 'required|integer',
            'department_id' => 'required|exists:departments,id',
            'assigned_to' => 'nullable|integer',
            'date_emission' => 'nullable|date',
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
            'tiers_id.required' => 'Le tiers est obligatoire.',
            'department_id.required' => 'Le département est obligatoire.',
            'department_id.exists' => 'Le département sélectionné n\'existe pas.',
            'date_emission.date' => 'La date d\'émission doit être une date valide.',
        ];
    }

    /**
     * Gérer les erreurs de validation
     */
    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator)
    {
        \Log::error('❌ [StoreTicketRequest] Erreurs de validation:', [
            'errors' => $validator->errors()->toArray(),
            'data' => $this->all()
        ]);

        $response = response()->json([
            'status' => false,
            'msg' => 'Erreurs de validation',
            'errors' => $validator->errors(),
            'data' => []
        ], 422);

        throw new \Illuminate\Validation\ValidationException($validator, $response);
    }
}