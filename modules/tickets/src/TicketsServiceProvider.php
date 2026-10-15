<?php

namespace Asnec\Tickets;

use Asnec\Tickets\App\Interfaces\IDocumentService;
use Asnec\Tickets\App\Interfaces\ITicketCategorieService;
use Asnec\Tickets\App\Interfaces\ITicketCommentaireService;
use Asnec\Tickets\App\Interfaces\ITicketService;
use Asnec\Tickets\App\Services\DocumentService;
use Asnec\Tickets\App\Services\TicketCategorieService;
use Asnec\Tickets\App\Services\TicketCommentaireService;
use Asnec\Tickets\App\Services\TicketService;
use Illuminate\Support\ServiceProvider;

class TicketsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->loadRoutesFrom(__DIR__ . '/routes/api.php');
        $this->loadMigrationsFrom(__DIR__ . '/database/migrations');

        $this->app->bind(ITicketService::class,            TicketService::class);
        $this->app->bind(ITicketCategorieService::class,   TicketCategorieService::class);
        $this->app->bind(ITicketCommentaireService::class, TicketCommentaireService::class);
        $this->app->bind(IDocumentService::class,          DocumentService::class);
    }

    public function boot(): void {}
}
