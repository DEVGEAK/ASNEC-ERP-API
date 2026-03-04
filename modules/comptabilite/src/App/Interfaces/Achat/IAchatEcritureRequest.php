<?php

namespace Asnec\Comptabilite\App\Interfaces\Achat;

interface IAchatEcritureRequest
{
    public function authorize(): bool;

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array;
}
