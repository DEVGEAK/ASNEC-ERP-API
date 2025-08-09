<?php

namespace Asnec\Facades;

use Illuminate\Support\Facades\Facade;

class ASNEC extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return "ASNEC";
    }
}
