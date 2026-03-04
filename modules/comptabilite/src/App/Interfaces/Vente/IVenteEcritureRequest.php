<?php

namespace Asnec\Comptabilite\App\Interfaces\Vente;

/**
 * Interface pour les requêtes de génération d'écritures de vente.
 */
interface IVenteEcritureRequest
{
    public function authorize(): bool;

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array;
}
