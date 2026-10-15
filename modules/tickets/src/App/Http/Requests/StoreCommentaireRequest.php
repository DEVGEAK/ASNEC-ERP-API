<?php

namespace Asnec\Tickets\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCommentaireRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'contenu'   => 'required|string',
            'type'      => 'sometimes|in:public,interne',
            'parent_id' => 'nullable|exists:ticket_commentaires,id',
        ];
    }
}
