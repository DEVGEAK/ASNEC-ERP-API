<?php

namespace Asnec\Crm\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateFactureConfigurationRequest extends FormRequest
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
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'entreprise_id' => ['nullable', 'integer', 'exists:entreprises,id'],
            'logo_url' => ['nullable', 'url', 'max:255'],
            'logo' => ['nullable', 'image', 'mimes:jpeg,jpg,png,gif,webp', 'max:2048'],
            'left_content_rich' => ['nullable', 'string'],
            'left_content_width' => ['nullable', 'integer', 'min:0'],
            'left_content_padding_top' => ['nullable', 'integer', 'min:0'],
            'left_content_padding_bottom' => ['nullable', 'integer', 'min:0'],
            'left_content_padding_left' => ['nullable', 'integer', 'min:0'],
            'left_content_padding_right' => ['nullable', 'integer', 'min:0'],
            'footer_content_rich' => ['nullable', 'string'],
            'footer_font_size' => ['nullable', 'integer', 'min:6', 'max:72'],
            'footer_text_color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'footer_padding_top' => ['nullable', 'integer', 'min:0'],
            'footer_padding_bottom' => ['nullable', 'integer', 'min:0'],
            'footer_padding_left' => ['nullable', 'integer', 'min:0'],
            'footer_padding_right' => ['nullable', 'integer', 'min:0'],
            'content_width' => ['nullable', 'integer', 'min:300', 'max:2000'],
            'content_padding_top' => ['nullable', 'integer', 'min:0'],
            'content_padding_bottom' => ['nullable', 'integer', 'min:0'],
            'content_padding_left' => ['nullable', 'integer', 'min:0'],
            'content_padding_right' => ['nullable', 'integer', 'min:0'],
            'name' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
            'is_default' => ['nullable', 'boolean'],
        ];
    }
}

