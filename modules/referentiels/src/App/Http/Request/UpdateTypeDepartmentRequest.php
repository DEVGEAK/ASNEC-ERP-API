<?php

namespace Asnec\Referentiels\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTypeDepartmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('id');
        return [
            'name' => 'required|string|unique:type_departments,name,' . $id,
            'description' => 'nullable|string',
            'slug' => 'nullable|string|unique:type_departments,slug,' . $id,
            'created_by' => 'nullable|exists:users,id',
            'updated_by' => 'nullable|exists:users,id',
            'delete_by' => 'nullable|exists:users,id',
        ];
    }
} 