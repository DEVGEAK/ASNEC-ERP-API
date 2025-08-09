<?php

namespace Asnec\Referentiels\App\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class StoreTypeDepartmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|unique:type_departments,name',
            'description' => 'nullable|string',
            'slug' => 'nullable|string|unique:type_departments,slug',
            'created_by' => 'nullable|exists:users,id',
            'updated_by' => 'nullable|exists:users,id',
            'delete_by' => 'nullable|exists:users,id',
        ];
    }
} 