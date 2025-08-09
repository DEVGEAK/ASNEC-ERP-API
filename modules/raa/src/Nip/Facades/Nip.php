<?php

namespace Asnec\Raa\Nip\Facades;

use Illuminate\Support\Facades\Facade;

class Nip extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return "Nip";
    }
}
