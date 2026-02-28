<?php


use Asnec\Referentiels\App\Http\Controllers\CategoriePrestationController;
use Asnec\Referentiels\App\Http\Controllers\CategoryDepartmentController;
use Asnec\Referentiels\App\Http\Controllers\CategoryBienServiceController;
use Asnec\Referentiels\App\Http\Controllers\CategoryArticleController;
use Asnec\Referentiels\App\Http\Controllers\DepartmentController;
use Asnec\Referentiels\App\Http\Controllers\FonctionController;
use Asnec\Referentiels\App\Http\Controllers\GroupController;
use Asnec\Referentiels\App\Http\Controllers\IntrantController;
use Asnec\Referentiels\App\Http\Controllers\NationnaliteController;
use Asnec\Referentiels\App\Http\Controllers\ParametreStructureController;
use Asnec\Referentiels\App\Http\Controllers\PermissionController;
use Asnec\Referentiels\App\Http\Controllers\PrestationController;
use Asnec\Referentiels\App\Http\Controllers\PrestationTarificationController;
use Asnec\Referentiels\App\Http\Controllers\ProfessionController;
use Asnec\Referentiels\App\Http\Controllers\QualificationController;
use Asnec\Referentiels\App\Http\Controllers\RoleController;
use Asnec\Referentiels\App\Http\Controllers\ServiceController;
use Asnec\Referentiels\App\Http\Controllers\TarificationController;
use Asnec\Referentiels\App\Http\Controllers\TypeDepartmentController;
use Asnec\Referentiels\App\Http\Controllers\TypePrestationController;
use Asnec\Referentiels\App\Http\Controllers\VersionTarificationController;
use Illuminate\Support\Facades\Route;


Route::prefix("api/v1/referentiels")->middleware(['cors'])->group(function(){

    Route::middleware(["auth:api", "check.token.expiration"])->group(function(){

        //USERS
        Route::prefix("groups")->group(function(){
            Route::controller(GroupController::class)->group(function(){
                Route::get("/", "getAllGroups");
                Route::get("/{id}", "getGroupById");
                Route::post("/", "createGroup");
                Route::put("/{id}", "updateGroup");
                Route::delete("/{id}", "deleteGroup");
            });
        });
        Route::prefix("permissions")->group(function(){
            Route::controller(PermissionController::class)->group(function(){
                Route::get("/", "getAllPermissions");
                Route::get("/module/{slug}", "getPermissionsByModuleSlug");
                Route::get("/{id}", "getPermission");
            });
        });
        Route::prefix("roles")->group(function(){
            Route::controller(RoleController::class)->group(function(){
                Route::get("/", "getAllRoles");
                Route::get("/{id}", "getRole");
                Route::post("/", "createRole");
                Route::put("/{id}", "updateRole");
                Route::post("/toggle-status-system/{id}", "toggleStatusSystem");
                Route::delete("/{id}", "deleteRole");
            });
        });

        //UNITE D'ORGANISATIONS
        Route::prefix("category-departments")->group(function(){
            Route::controller(CategoryDepartmentController::class)->group(function(){
                Route::get("/", "getAllCategoryDepartments");
                Route::get("show/{id}", "getCategoryDepartmentWithDepartments");
                Route::post("create", "createCategoryDepartment");
                Route::put("update/{id}", "updateCategoryDepartment");
                Route::delete("delete/{id}", "deleteCategoryDepartment");
            });
        });
        Route::prefix("departments")->group(function(){
            Route::controller(DepartmentController::class)->group(function(){
                Route::get("/", "getAllDepartments");
                Route::get("/filter", "filterDepartments");
                Route::get("/visible-acceuil", "getDepartementModuleAcceuil");
                Route::get("/assureurs", "getAllAssureurs");
                Route::get("/services", "getAllServices");
                Route::get("/partenaires-prescripteurs", "getAllPartenairesPrescripteurs");
                Route::get("/step/{step}", "getDepartmentsByStep");
                Route::get("/{id}", "getDepartmentById");
                Route::post("", "createDepartment");
                Route::put("/{id}", "updateDepartment");
                Route::post("/toggle-status-system/{id}", "toggleStatusSystem");
                Route::get("/fournisseurs", "getAllFournisseurs");
                Route::get("/type/{type}", "getDepartmentsByType");
            });
        });

        Route::prefix("professions")->group(function(){
            Route::controller(ProfessionController::class)->group(function(){
                Route::get("/", "getAllProfessions");
            });
        });

        //FINANCES
        Route::prefix("categorie-prestations")->group(function(){
            Route::controller(CategoriePrestationController::class)->group(function(){
                Route::get("/", "getAllCategoriePrestations");
                Route::get("/{id}", "getCategoriePrestationById");
                Route::post("/", "createCategoriePrestation");
                Route::put("/{id}", "updateCategoriePrestation");
                Route::delete("/{id}", "deleteCategoriePrestation");
            });
        });
        Route::prefix("type-prestations")->group(function(){
            Route::controller(TypePrestationController::class)->group(function(){
                Route::get("/", "getAllTypePrestations");
                Route::get("show/{id}", "getTypePrestationBydId");
                Route::post("create", "createCategoriePrestation");
                Route::put("update/{id}", "updateCategoriePrestation");
                Route::delete("delete/{id}", "deleteCategoriePrestation");
            });
        });
        Route::prefix("tarifications")->group(function(){
            Route::controller(TarificationController::class)->group(function(){
                Route::get("/", "getAllTarifications");
                Route::get("/{id}", "getTarificationById");
                Route::post("", "createTarification");
                Route::put("/{id}", "updateTarification");
                Route::delete("/{id}", "deleteTarification");
            });
        });
        Route::prefix("version-tarifications")->group(function(){
            Route::controller(VersionTarificationController::class)->group(function(){
                Route::get("/", "getAllVersionTarifications");
                Route::get("/{id}", "getVersionTarificationById");
                Route::get("/{id}/global", "getDetails");
                Route::post("/", "createVersionTarification");
                Route::put("/{id}", "updateVersionTarification");
                Route::delete("/{id}", "deleteVersionTarification");
            });
        });
        Route::prefix("prestation-tarifications")->group(function(){
            Route::controller(PrestationTarificationController::class)->group(function(){
                Route::get("/", "getAllPrestationTarifications");
                Route::get("/active", "getActivePrestationTarifications");
                Route::get("/prestation/{prestationId}", "getPrestationTarificationsByPrestation");
                Route::get("/tarification/{tarificationId}", "getPrestationTarificationsByTarification");
                Route::get("/{id}", "getPrestationTarificationById");
                Route::post("/", "createPrestationTarification");
                Route::put("/{id}", "updatePrestationTarification");
                Route::delete("/{id}", "deletePrestationTarification");
            });
        });
        Route::prefix("prestations")->group(function(){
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

        Route::prefix("type-departments")->group(function(){
            Route::controller(TypeDepartmentController::class)->group(function(){
                Route::get("/", "getAllTypeDepartments");
                Route::get("/{id}", "getTypeDepartmentById");
                Route::post("/", "createTypeDepartment");
                Route::put("/{id}", "updateTypeDepartment");
                Route::delete("/{id}", "deleteTypeDepartment");
            });
        });

        // Routes pour les catégories d'articles
        Route::prefix('categorie-articles')->group(function () {
            Route::get('/', [CategoryArticleController::class, 'index']);
            Route::get('/{id}', [CategoryArticleController::class, 'show']);
            Route::post('/', [CategoryArticleController::class, 'store']);
            Route::put('/{id}', [CategoryArticleController::class, 'update']);
            Route::delete('/{id}', [CategoryArticleController::class, 'destroy']);
        });

        // Routes pour les catégories de biens et services
        Route::prefix('categories-bien-services')->group(function () {
            Route::get('/', [CategoryBienServiceController::class, 'index']);
            Route::post('/', [CategoryBienServiceController::class, 'store']);

            // Routes spécifiques aux catégories de biens et services (AVANT les routes avec {id})
            Route::get('/actives', [CategoryBienServiceController::class, 'getActive']);
            Route::get('/type/{type}', [CategoryBienServiceController::class, 'getByType']);
            Route::get('/parent/{parentId?}', [CategoryBienServiceController::class, 'getByParent']);
            Route::get('/prestation/{prestationId}', [CategoryBienServiceController::class, 'getByPrestation']);

            // Routes avec {id} en dernier
            Route::get('/{id}', [CategoryBienServiceController::class, 'show']);
            Route::put('/{id}', [CategoryBienServiceController::class, 'update']);
            Route::delete('/{id}', [CategoryBienServiceController::class, 'destroy']);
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

        // Routes CRUD pour les paramètres de structure
        Route::prefix('parametre-structure')->group(function () {
            // Routes spécifiques
            Route::get('/options', [ParametreStructureController::class, 'getOptions']);
            Route::get('/principale', [ParametreStructureController::class, 'getPrincipale']);

            // Routes CRUD de base
            Route::get('/', [ParametreStructureController::class, 'index']);
            Route::post('/', [ParametreStructureController::class, 'store']);
            Route::get('/{id}', [ParametreStructureController::class, 'show']);
            Route::put('/{id}', [ParametreStructureController::class, 'update']);
            Route::post('/{id}', [ParametreStructureController::class, 'update']); // Pour FormData avec _method
            Route::delete('/{id}', [ParametreStructureController::class, 'destroy']);
        });

    });
});
