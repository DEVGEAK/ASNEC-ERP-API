<?php

return [
    App\Providers\AppServiceProvider::class,
    App\Providers\AsnecServiceProvider::class,
    App\Providers\AuthServiceProvider::class,
    \Asnec\Depenses\DepenseServiceProvider::class,
    Asnec\Budgetaire\BudgetaireServiceProvider::class,
    Asnec\Consultations\ConsultationsServiceProvider::class,
    Asnec\Raa\App\Providers\NipServiceProvider::class,
    Asnec\Raa\ReceptionAcceuilAdmissionServiceProvider::class,
    Asnec\Recettes\RecettesServiceProvider::class,
    Asnec\Referentiels\ReferentielServiceProvider::class,
    Asnec\Users\UserServiceProvider::class,
    \Asnec\Communication\CommunicationServiceProvider::class,
];
