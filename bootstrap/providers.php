<?php

return [
    App\Providers\AppServiceProvider::class,
    App\Providers\AsnecServiceProvider::class,
    App\Providers\AuthServiceProvider::class,
    Asnec\Raa\App\Providers\NipServiceProvider::class,
    Asnec\Raa\ReceptionAcceuilAdmissionServiceProvider::class,
    Asnec\Referentiels\ReferentielServiceProvider::class,
    Asnec\Users\UserServiceProvider::class,
    \Asnec\Communication\CommunicationServiceProvider::class,
    \Asnec\Stocks\StocksServiceProvider::class,
    \Asnec\Budget\BudgetServiceProvider::class,
    \Asnec\Demo\DemoServiceProvider::class,
    \Asnec\Consultations\ConsultationsServiceProvider::class,
    \Asnec\Setup\SetupServiceProvider::class,
    \Asnec\Laboratoires\LaboratoiresServiceProvider::class,
    \Asnec\Crm\CrmServiceProvider::class,
    \Asnec\Agenda\AgendaServiceProvider::class,
    \Asnec\Marketing\MarketingServiceProvider::class,
    \Asnec\Comptabilite\ComptabiliteServiceProvider::class,
    \Asnec\Plannification\PlannificationServiceProvider::class,
];