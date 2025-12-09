<?php

namespace Asnec\Comptabilite\App\NumeroFacture\Facades;

use Illuminate\Support\Facades\Facade;

class NumeroFacture extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return "NumeroFacture";
    }
}
