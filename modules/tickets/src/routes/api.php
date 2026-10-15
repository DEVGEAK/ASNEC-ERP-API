<?php

use Asnec\Tickets\App\Http\Controllers\KbArticleController;
use Asnec\Tickets\App\Http\Controllers\SlaRegleController;
use Asnec\Tickets\App\Http\Controllers\TicketCategorieController;
use Asnec\Tickets\App\Http\Controllers\TicketCommentaireController;
use Asnec\Tickets\App\Http\Controllers\TicketController;
use Asnec\Tickets\App\Http\Controllers\TicketDocumentController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/tickets')
    ->middleware(['cors', 'resolve.tenant'])
    ->group(function () {

        Route::middleware(['check.token.expiration'])->group(function () {

            // Dashboard
            Route::get('/dashboard', [TicketController::class, 'dashboard']);

            // Analytics
            Route::get('/analytics', [TicketController::class, 'analytics']);

            // Tickets CRUD
            Route::get('/',          [TicketController::class, 'index']);
            Route::post('/',         [TicketController::class, 'store']);
            Route::get('/{id}',      [TicketController::class, 'show']);
            Route::patch('/{id}',    [TicketController::class, 'update']);
            Route::delete('/{id}',   [TicketController::class, 'destroy']);

            // Actions
            Route::patch('/{id}/statut',          [TicketController::class, 'changerStatut']);
            Route::patch('/{id}/assigner',         [TicketController::class, 'assigner']);
            Route::patch('/{id}/assigner-equipe',  [TicketController::class, 'assignerEquipe']);

            // Commentaires
            Route::post('/{ticketId}/commentaires',                       [TicketCommentaireController::class, 'store']);
            Route::delete('/{ticketId}/commentaires/{commentaireId}',     [TicketCommentaireController::class, 'destroy']);

            // Documents
            Route::post('/{ticketId}/documents',                          [TicketDocumentController::class, 'store']);
            Route::delete('/{ticketId}/documents/{documentId}',           [TicketDocumentController::class, 'destroy']);
        });
    });

Route::prefix('api/v1/ticket-categories')
    ->middleware(['cors', 'resolve.tenant'])
    ->group(function () {

        Route::middleware(['check.token.expiration'])->group(function () {
            Route::get('/',          [TicketCategorieController::class, 'index']);
            Route::post('/',         [TicketCategorieController::class, 'store']);
            Route::patch('/{id}',    [TicketCategorieController::class, 'update']);
            Route::delete('/{id}',   [TicketCategorieController::class, 'destroy']);
        });
    });

// SLA
Route::prefix('api/v1/tickets-sla')
    ->middleware(['cors', 'resolve.tenant'])
    ->group(function () {
        Route::middleware(['check.token.expiration'])->group(function () {
            Route::get('/',          [SlaRegleController::class, 'index']);
            Route::post('/',         [SlaRegleController::class, 'store']);
            Route::patch('/{id}',    [SlaRegleController::class, 'update']);
            Route::delete('/{id}',   [SlaRegleController::class, 'destroy']);
        });
    });

// Base de connaissances
Route::prefix('api/v1/tickets-kb')
    ->middleware(['cors', 'resolve.tenant'])
    ->group(function () {
        Route::middleware(['check.token.expiration'])->group(function () {
            // Catégories
            Route::get('/categories',        [KbArticleController::class, 'indexCategories']);
            Route::post('/categories',       [KbArticleController::class, 'storeCategorie']);
            Route::patch('/categories/{id}', [KbArticleController::class, 'updateCategorie']);
            Route::delete('/categories/{id}',[KbArticleController::class, 'destroyCategorie']);
            // Articles
            Route::get('/articles',          [KbArticleController::class, 'index']);
            Route::get('/articles/{id}',     [KbArticleController::class, 'show']);
            Route::post('/articles',         [KbArticleController::class, 'store']);
            Route::patch('/articles/{id}',   [KbArticleController::class, 'update']);
            Route::delete('/articles/{id}',  [KbArticleController::class, 'destroy']);
        });
    });
