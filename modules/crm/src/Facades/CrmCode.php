<?php

namespace Asnec\Crm\Facades;

use Illuminate\Support\Facades\Facade;

class CrmCode extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'crm.code';
    }
}
