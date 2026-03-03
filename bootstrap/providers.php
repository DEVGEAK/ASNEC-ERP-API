<?php

return [
    App\Providers\AppServiceProvider::class,
    App\Providers\AsnecServiceProvider::class,
    App\Providers\AuthServiceProvider::class,
    Asnec\Referentiels\ReferentielServiceProvider::class,
    Asnec\Users\UserServiceProvider::class,
    \Asnec\Communication\CommunicationServiceProvider::class,
    \Asnec\Stocks\StocksServiceProvider::class,
    \Asnec\Crm\CrmServiceProvider::class,
    \Asnec\Agenda\AgendaServiceProvider::class,
    \Asnec\Marketing\MarketingServiceProvider::class,
    \Asnec\Comptabilite\ComptabiliteServiceProvider::class,
    \Asnec\Plannification\PlannificationServiceProvider::class,
    \Asnec\Facturation\FacturationServiceProvider::class,
    \Asnec\Paiements\PaiementsServiceProvider::class,
    \Asnec\SettingsErp\SettingsErpServiceProvider::class,
    \Asnec\Messagerie\MessagerieServiceProvider::class,
    \Asnec\Notifications\NotificationsServiceProvider::class,
    \Asnec\Achats\AchatsServiceProvider::class,
    \Asnec\Ventes\VentesServiceProvider::class,
    \Asnec\Realtime\RealtimeServiceProvider::class,
];