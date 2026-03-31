<?php
use Asnec\Stocks\App\Http\Controllers\CommandeController;
use Asnec\Stocks\App\Http\Controllers\EntreeController;
use Asnec\Stocks\App\Http\Controllers\ExpressionBesoinController;
use Asnec\Stocks\App\Http\Controllers\InventaireController;
use Asnec\Stocks\App\Http\Controllers\LotController;
use Asnec\Stocks\App\Http\Controllers\SortieController;
use Asnec\Stocks\App\Http\Controllers\PrestationController;
use Asnec\Stocks\App\Http\Controllers\ArticleController;
use Asnec\Stocks\App\Http\Controllers\ServiceController;
use Asnec\Stocks\App\Http\Controllers\CategoriePrestationController;
use Illuminate\Support\Facades\Route;



Route::prefix("api/v1/stocks")->middleware(['cors', 'resolve.tenant'])->group(function(){
    Route::middleware(["auth:api", "check.token.expiration"])->group(function(){
        // Routes pour les expressions de besoin
        Route::prefix('expression-besoins')->group(function () {
            // CRUD de base
            Route::get('/', [ExpressionBesoinController::class, 'index']);
            Route::post('/', [ExpressionBesoinController::class, 'store']);
            Route::get('/{id}', [ExpressionBesoinController::class, 'show']);
            Route::put('/{id}', [ExpressionBesoinController::class, 'update']);
            Route::delete('/{id}', [ExpressionBesoinController::class, 'destroy']);

            // Routes de filtrage
            Route::get('/filter/statut/{statut}', [ExpressionBesoinController::class, 'filterByStatut']);
            Route::get('/filter/etat/{etat}', [ExpressionBesoinController::class, 'filterByEtat']);
            Route::get('/filter/statut-archivage/{statutArchivage}', [ExpressionBesoinController::class, 'filterByStatutArchivage']);
            Route::get('/filter/priorite/{priorite}', [ExpressionBesoinController::class, 'filterByPriorite']);
            Route::get('/filter/module/{module}', [ExpressionBesoinController::class, 'filterByModule']);

            // Actions de workflow
            Route::post('/{id}/valider', [ExpressionBesoinController::class, 'valider']);
            Route::post('/{id}/viser', [ExpressionBesoinController::class, 'viser']);
            Route::post('/{id}/rejeter', [ExpressionBesoinController::class, 'rejeter']);
            Route::post('/{id}/traiter', [ExpressionBesoinController::class, 'traiter']);
            Route::post('/{id}/annuler', [ExpressionBesoinController::class, 'annuler']);
            Route::post('/{id}/archiver', [ExpressionBesoinController::class, 'archiver']);
        });

        // Routes pour les commandes
        Route::prefix('commandes')->group(function () {
            // CRUD de base
            Route::get('/', [CommandeController::class, 'index']);
            Route::get('/filtered', [CommandeController::class, 'getCommandesFiltered']);
            Route::post('/', [CommandeController::class, 'store']);
            Route::get('/{id}', [CommandeController::class, 'show']);
            Route::put('/{id}', [CommandeController::class, 'update']);
            Route::delete('/{id}', [CommandeController::class, 'destroy']);

            // Routes de filtrage
            Route::get('/filter/statut/{statut}', [CommandeController::class, 'filterByStatut']);
            Route::get('/filter/etat/{etat}', [CommandeController::class, 'filterByEtat']);
            Route::get('/filter/statut-archivage/{statutArchivage}', [CommandeController::class, 'filterByStatutArchivage']);
            Route::get('/filter/priorite/{priorite}', [CommandeController::class, 'filterByPriorite']);
            Route::get('/filter/module/{module}', [CommandeController::class, 'filterByModule']);

            // Routes par statut (legacy - à conserver pour compatibilité)
            Route::get('/statut/{statut}', [CommandeController::class, 'getByStatut']);
            Route::get('/en-attente', [CommandeController::class, 'getEnAttente']);
            Route::get('/confirmees', [CommandeController::class, 'getConfirmees']);
            Route::get('/livrees', [CommandeController::class, 'getLivrees']);

            // Routes par fournisseur et expression de besoin
            Route::get('/fournisseur/{fournisseurId}', [CommandeController::class, 'getByFournisseur']);
            Route::get('/expression-besoin/{expressionBesoinId}', [CommandeController::class, 'getByExpressionBesoin']);

            // Actions de workflow
            Route::post('/{id}/valider', [CommandeController::class, 'valider']);
            Route::post('/{id}/viser', [CommandeController::class, 'viser']);
            Route::post('/{id}/rejeter', [CommandeController::class, 'rejeter']);
            Route::post('/{id}/traiter', [CommandeController::class, 'traiter']);
            Route::post('/{id}/annuler', [CommandeController::class, 'annuler']);
            Route::post('/{id}/archiver', [CommandeController::class, 'archiver']);

            // Actions legacy (à conserver pour compatibilité)
            Route::post('/{id}/confirm', [CommandeController::class, 'confirm']);
            Route::post('/{id}/livrer', [CommandeController::class, 'livrer']);
        });

        // Routes pour les entrées
        Route::prefix('entrees')->group(function () {
            // CRUD de base
            Route::get('/', [EntreeController::class, 'index']);
            Route::post('/', [EntreeController::class, 'store']);
            Route::get('/{id}', [EntreeController::class, 'show']);
            Route::put('/{id}', [EntreeController::class, 'update']);
            Route::delete('/{id}', [EntreeController::class, 'destroy']);

            // Routes par statut et type
            Route::get('/statut/{statut}', [EntreeController::class, 'getByStatut']);
            Route::get('/type/{type}', [EntreeController::class, 'getByType']);
            Route::get('/entrepot/{entrepotId}', [EntreeController::class, 'getByEntrepot']);
            Route::get('/fournisseur/{fournisseurId}', [EntreeController::class, 'getByFournisseur']);
            Route::get('/commande/{commandeId}', [EntreeController::class, 'getByCommande']);
            Route::get('/brouillons', [EntreeController::class, 'getBrouillons']);
            Route::get('/validees', [EntreeController::class, 'getValidated']);

            // Route pour récupérer les commandes disponibles pour entrée
            Route::get('/commandes-disponibles', [EntreeController::class, 'getCommandesForEntree']);

            // Actions de workflow
            Route::post('/{id}/validate', [EntreeController::class, 'validate']);
            Route::post('/{id}/cancel', [EntreeController::class, 'cancel']);
        });

        // Routes pour les sorties
        Route::prefix('sorties')->group(function () {
            // CRUD de base
            Route::get('/', [SortieController::class, 'index']);
            Route::post('/', [SortieController::class, 'store']);
            Route::get('/{id}', [SortieController::class, 'show']);
            Route::put('/{id}', [SortieController::class, 'update']);
            Route::delete('/{id}', [SortieController::class, 'destroy']);

            // Routes par statut, type et état
            Route::get('/statut/{statut}', [SortieController::class, 'getByStatut']);
            Route::get('/etat/{etat}', [SortieController::class, 'getByEtat']);
            Route::get('/type/{type}', [SortieController::class, 'getByType']);
            Route::get('/entrepot-origine/{entrepotId}', [SortieController::class, 'getByEntrepotOrigine']);
            Route::get('/entrepot-destination/{entrepotId}', [SortieController::class, 'getByEntrepotDestination']);
            Route::get('/tiers-destination/{tiersId}', [SortieController::class, 'getByTiersDestination']);
            Route::get('/chantier/{chantierId}', [SortieController::class, 'getByChantier']);
            Route::get('/expression-besoin/{expressionBesoinId}', [SortieController::class, 'getByExpressionBesoin']);
            Route::get('/commande/{commandeId}', [SortieController::class, 'getByCommande']);

            // Routes par état et statut
            Route::get('/brouillons', [SortieController::class, 'getBrouillons']);
            Route::get('/validees', [SortieController::class, 'getValidated']);
            Route::get('/immediat', [SortieController::class, 'getImmediat']);
            Route::get('/programme', [SortieController::class, 'getProgramme']);

            // Actions de workflow
            Route::post('/{id}/validate', [SortieController::class, 'validate']);
            Route::get('/{id}/check-stock', [SortieController::class, 'checkStock']);
        });

        // Routes pour les inventaires
        Route::prefix('inventaires')->group(function () {
            // CRUD de base
            Route::get('/', [InventaireController::class, 'index']);
            Route::post('/', [InventaireController::class, 'store']);
            Route::get('/{id}', [InventaireController::class, 'show']);
            Route::put('/{id}', [InventaireController::class, 'update']);
            Route::delete('/{id}', [InventaireController::class, 'destroy']);

            // Routes par critères
            Route::get('/entrepot/{entrepotId}', [InventaireController::class, 'getByEntrepot']);
            Route::get('/statut/{statut}', [InventaireController::class, 'getByStatut']);
            Route::get('/type/{type}', [InventaireController::class, 'getByType']);

            // Actions de workflow
            Route::post('/{id}/start', [InventaireController::class, 'start']);
            Route::post('/{id}/finish', [InventaireController::class, 'finish']);
            Route::post('/{id}/validate', [InventaireController::class, 'validate']);
            Route::post('/{id}/cancel', [InventaireController::class, 'cancel']);

            // Gestion du comptage
            Route::post('/{id}/count-article', [InventaireController::class, 'countArticle']);
            Route::put('/{id}/articles/{articleId}/not-counted', [InventaireController::class, 'markAsNotCounted']);
            Route::post('/{id}/generate-articles', [InventaireController::class, 'generateArticles']);

            // Récupération de données
            Route::get('/{id}/articles', [InventaireController::class, 'getArticles']);
            Route::get('/{id}/ecarts', [InventaireController::class, 'getEcarts']);
            Route::get('/{id}/mouvements', [InventaireController::class, 'getMouvements']);

            // Vérification de disponibilité
            Route::post('/check-availability', [InventaireController::class, 'checkAvailability']);
        });

        // Routes pour les lots
        Route::prefix('lots')->group(function () {
            Route::get('/', [LotController::class, 'index']);                    // GET /api/stocks/lots
            Route::get('/entrepot/{entrepotId}', [LotController::class, 'getLotsByEntrepot']); // GET /api/stocks/lots/entrepot/{id}
            Route::get('/search', [LotController::class, 'search']);            // GET /api/stocks/lots/search
            Route::get('/statistics', [LotController::class, 'statistics']);    // GET /api/stocks/lots/statistics
            Route::get('/{lotId}', [LotController::class, 'show']);            // GET /api/stocks/lots/{id}
        });

        // Routes pour les prestations
        Route::prefix('prestations')->group(function () {
            Route::controller(PrestationController::class)->group(function(){
                Route::get("/", "getAllPrestations");
                Route::get("/with-articles-services", "getAllPrestationsWithArticlesAndServices");
                Route::get("/soins", "getAllPrestationTypeSoin");
                Route::get("/medicaments", "getAllPrestationTypeMedicament");
                Route::get("/{id}", "getPrestationById");
                Route::get("by-type/{id}", "getPrestationByTypePresation");
                Route::post("create", "createPrestation");
                Route::put("update/{id}", "updatePrestation");
                Route::delete("delete/{id}", "deletePrestation");
            });
        });

        // Routes pour les articles
        Route::prefix('articles')->group(function () {
            Route::get('/', [ArticleController::class, 'index']);
            Route::post('/', [ArticleController::class, 'store']);
            
            // Routes spécifiques aux articles (AVANT les routes avec {id})
            Route::get('/actifs', [ArticleController::class, 'getActiveArticles']);
            Route::get('/categorie/{categoryId}', [ArticleController::class, 'getByCategory']);
            Route::get('/type-usage/{typeUsage}', [ArticleController::class, 'getByTypeUsage']);
            
            // Routes avec {id} en dernier
            Route::get('/{id}', [ArticleController::class, 'show']);
            Route::put('/{id}', [ArticleController::class, 'update']);
            Route::delete('/{id}', [ArticleController::class, 'destroy']);
            Route::post('/{id}/toggle-actif', [ArticleController::class, 'toggleActif']);
        });

        // Routes pour les services
        Route::prefix('services')->group(function () {
            Route::get('/', [ServiceController::class, 'index']);
            Route::post('/', [ServiceController::class, 'store']);
            
            // Routes spécifiques aux services (AVANT les routes avec {id})
            Route::get('/actifs', [ServiceController::class, 'getActive']);
            Route::get('/gratuits', [ServiceController::class, 'getFree']);
            Route::get('/categorie/{categoryId}', [ServiceController::class, 'getByCategory']);
            Route::get('/destination/{destination}', [ServiceController::class, 'getByDestination']);
            
            // Routes avec {id} en dernier
            Route::get('/{id}', [ServiceController::class, 'show']);
            Route::put('/{id}', [ServiceController::class, 'update']);
            Route::delete('/{id}', [ServiceController::class, 'destroy']);
        });

        // Routes pour les catégories de prestations
        Route::prefix('categorie-prestations')->group(function () {
            Route::controller(CategoriePrestationController::class)->group(function(){
                Route::get("/", "getAllCategoriePrestations");
                Route::get("/{id}", "getCategoriePrestationById");
                Route::post("/", "createCategoriePrestation");
                Route::put("/{id}", "updateCategoriePrestation");
                Route::delete("/{id}", "deleteCategoriePrestation");
            });
        });

    });
});

