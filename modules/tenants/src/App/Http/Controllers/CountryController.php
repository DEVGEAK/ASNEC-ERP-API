<?php

namespace Asnec\Tenants\App\Http\Controllers;

use Asnec\Tenants\App\Models\Country;
use App\Http\Controllers\ApiResponse;

class CountryController extends ApiResponse
{
    public function index()
    {
        $countries = Country::where('is_active', true)
            ->orderBy('name_fr')
            ->get(['id', 'name_fr', 'name_en', 'iso2', 'iso3', 'phone_prefix', 'currency_code', 'timezone', 'region', 'flag']);

        return $this->sendSuccessResponse('Pays récupérés', $countries);
    }
}
