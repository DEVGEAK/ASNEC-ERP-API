<?php

namespace Asnec\Crm\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class ManageLeadAgentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'agent_ids' => 'required|array',
            'agent_ids.*' => 'exists:agents,id',
        ];
    }
}
