<?php


use Asnec\Referentiels\App\Http\Controllers\AnTypeController;
use Asnec\Referentiels\App\Http\Controllers\CategoriePrestationController;
use Asnec\Referentiels\App\Http\Controllers\CategoryDepartmentController;
use Asnec\Referentiels\App\Http\Controllers\DepartmentController;
use Asnec\Referentiels\App\Http\Controllers\GroupController;
use Asnec\Referentiels\App\Http\Controllers\ParametreStructureController;
use Asnec\Referentiels\App\Http\Controllers\PathologieController;
use Asnec\Referentiels\App\Http\Controllers\PermissionController;
use Asnec\Referentiels\App\Http\Controllers\PlainteController;
use Asnec\Referentiels\App\Http\Controllers\PrestationController;
use Asnec\Referentiels\App\Http\Controllers\ProfessionController;
use Asnec\Referentiels\App\Http\Controllers\RoleController;
use Asnec\Referentiels\App\Http\Controllers\SymptomeController;
use Asnec\Referentiels\App\Http\Controllers\TarificationController;
use Asnec\Referentiels\App\Http\Controllers\TypePrestationController;
use Asnec\Referentiels\App\Http\Controllers\VersionTarificationController;
use Asnec\Referentiels\App\Http\Controllers\PrestationTarificationController;
use Illuminate\Support\Facades\Route;
use Asnec\Referentiels\App\Http\Controllers\CategorieRessourceController;
use Asnec\Referentiels\App\Http\Controllers\RessourceController;
use Asnec\Referentiels\App\Http\Controllers\TypeBesoinController;
use Asnec\Referentiels\App\Http\Controllers\MotifUrgenceController;
use Asnec\Referentiels\App\Http\Controllers\MotifReferenceController;
// Controllers déplacés vers le module CRM - Utiliser les controllers du module CRM
// use Asnec\Referentiels\App\Http\Controllers\TypeActiviteTiersController;
// use Asnec\Referentiels\App\Http\Controllers\SourceLeadController;
// use Asnec\Referentiels\App\Http\Controllers\SecteurActiviteTiersController;
// use Asnec\Referentiels\App\Http\Controllers\TypeRelanceTiersController;
// use Asnec\Referentiels\App\Http\Controllers\TypeNoteTiersController;
// use Asnec\Referentiels\App\Http\Controllers\PaysController;
// use Asnec\Referentiels\App\Http\Controllers\VilleController;
// use Asnec\Referentiels\App\Http\Controllers\LeadController;
// use Asnec\Referentiels\App\Http\Controllers\LeadAgentController;
// use Asnec\Referentiels\App\Http\Controllers\OpportuniteController; // Migré vers CRM
// Controllers déplacés vers le module CRM - Utiliser les controllers du module CRM
// use Asnec\Referentiels\App\Http\Controllers\NoteController;
// use Asnec\Referentiels\App\Http\Controllers\TiersController;
// use Asnec\Referentiels\App\Http\Controllers\ContactTiersController;
// use Asnec\Referentiels\App\Http\Controllers\SuiviRelanceTiersController;
use Asnec\Referentiels\App\Http\Controllers\CategoryArticleController;
use Asnec\Referentiels\App\Http\Controllers\CategoryBienServiceController;
use Asnec\Referentiels\App\Http\Controllers\ServiceController;
use Asnec\Referentiels\App\Http\Controllers\ArticleController;
// use Asnec\Referentiels\App\Http\Controllers\ObjetRelanceController; // Déplacé vers module CRM
use Asnec\Referentiels\App\Http\Controllers\TypePrelevementController;
use Asnec\Referentiels\App\Http\Controllers\ContenantController;
use Asnec\Referentiels\App\Http\Controllers\MethodeAnalyseController;
use Asnec\Referentiels\App\Http\Controllers\TypeEquipementController;
use Asnec\Referentiels\App\Http\Controllers\EquipementController;
use Asnec\Referentiels\App\Http\Controllers\TypeTicketController;
use Asnec\Referentiels\App\Http\Controllers\TicketController;
use Asnec\Referentiels\App\Http\Controllers\MaintenanceEquipementController;
use Asnec\Referentiels\App\Http\Controllers\ExamenTypePrelevementContenantController;
use Asnec\Referentiels\App\Http\Controllers\CategorieExamenController;
use Asnec\Referentiels\App\Http\Controllers\TypeResultatController;
use Asnec\Referentiels\App\Http\Controllers\ExamenController;
use Asnec\Referentiels\App\Http\Controllers\ExamenTexteLibreController;
use Asnec\Referentiels\App\Http\Controllers\CategorieSymptomeController;
use Asnec\Referentiels\App\Http\Controllers\CategoriePathologieController;
use Asnec\Referentiels\App\Http\Controllers\CategoriePlainteController;
use Asnec\Referentiels\App\Http\Controllers\PropositionHypotheseController;
use Asnec\Referentiels\App\Controllers\SymptomeAnalysisController;
use Asnec\Referentiels\App\Http\Controllers\SourceProtocoleController;
use Asnec\Referentiels\App\Http\Controllers\VersionProtocoleController;
use Asnec\Referentiels\App\Http\Controllers\ProtocoleController;


Route::prefix("api/v1/referentiels")->middleware(['cors'])->group(function(){

    Route::middleware(["auth:api", "check.token.expiration"])->group(function(){

        //USERS
        Route::prefix("ant-types")->group(function(){
            Route::controller(AnTypeController::class)->group(function(){
                Route::get("/", "getAllAntTypeAntecedents");
                Route::get("show/{id}", "getAntTypeAntecedentById");
                Route::post("create", "createCategoriePrestation");
                Route::put("update/{id}", "updateCategoriePrestation");
                Route::delete("delete/{id}", "deleteCategoriePrestation");
            });
        });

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

        Route::prefix("pathologies")->group(function(){
            Route::controller(PathologieController::class)->group(function(){
                Route::get("/", "getAllPathologies");
                Route::get("/services", "getAllPathologiesServices");
                Route::get("show/{id}", "getPathologieById");
                Route::post("create", "createPathologie");
                Route::put("update/{id}", "updatePathologie");
                Route::delete("delete/{id}", "deletePathologie");
            });
        });

        Route::prefix("symptomes")->group(function(){
            Route::controller(SymptomeController::class)->group(function(){
                Route::get("/", "getAllSymptomes");
                Route::get("/services", "getAllSymptomesServices");
                Route::get("/{id}", "getSymptomeById");
                Route::post("", "createSymptome");
                Route::put("/{id}", "updateSymptome");
                Route::delete("/{id}", "deleteSymptome");
            });
        });

        Route::prefix("plaintes")->group(function(){
            Route::controller(PlainteController::class)->group(function(){
                Route::get("/", "getAllPlaintes");
                Route::get("/services", "getAllPlaintesServices");
                Route::get("/{id}", "getPlainteById");
                Route::post("", "createPlainte");
                Route::put("/{id}", "updatePlainte");
                Route::delete("/{id}", "deletePlainte");
            });
        });

        Route::prefix("categorie-plaintes")->group(function(){
            Route::controller(CategoriePlainteController::class)->group(function(){
                Route::get("/", "getAllCategoriePlaintes");
                Route::get("/{id}", "getCategoriePlainteById");
                Route::post("", "createCategoriePlainte");
                Route::put("/{id}", "updateCategoriePlainte");
                Route::delete("/{id}", "deleteCategoriePlainte");
            });
        });

        Route::prefix("categorie-symptomes")->group(function(){
            Route::controller(CategorieSymptomeController::class)->group(function(){
                Route::get("/", "getAllCategorieSymptomes");
                Route::get("/{id}", "getCategorieSymptomeById");
                Route::post("", "createCategorieSymptome");
                Route::put("/{id}", "updateCategorieSymptome");
                Route::delete("/{id}", "deleteCategorieSymptome");
            });
        });

        Route::prefix("categorie-pathologies")->group(function(){
            Route::controller(CategoriePathologieController::class)->group(function(){
                Route::get("/", "getAllCategoriePathologies");
                Route::get("/{id}", "getCategoriePathologieById");
                Route::post("", "createCategoriePathologie");
                Route::put("/{id}", "updateCategoriePathologie");
                Route::delete("/{id}", "deleteCategoriePathologie");
            });
        });

        Route::prefix("proposition-hypotheses")->group(function(){
            Route::controller(PropositionHypotheseController::class)->group(function(){
                Route::get("/", "getAllPropositionHypotheses");
                Route::get("/{id}", "getPropositionHypotheseById");
                Route::post("", "createPropositionHypothese");
                Route::put("/{id}", "updatePropositionHypothese");
                Route::delete("/{id}", "deletePropositionHypothese");
            });
        });

        Route::prefix("sources-protocole")->group(function(){
            Route::controller(SourceProtocoleController::class)->group(function(){
                Route::get("/", "index");
                Route::get("/{id}", "show");
                Route::post("", "store");
                Route::put("/{id}", "update");
                Route::delete("/{id}", "destroy");
            });
        });

        Route::prefix("versions-protocole")->group(function(){
            Route::controller(VersionProtocoleController::class)->group(function(){
                Route::get("/", "index");
                Route::get("/{id}", "show");
                Route::post("", "store");
                Route::put("/{id}", "update");
                Route::delete("/{id}", "destroy");
            });
        });

        Route::prefix("protocoles")->group(function(){
            Route::controller(ProtocoleController::class)->group(function(){
                Route::get("/", "index");
                Route::get("/{id}", "show");
                Route::post("", "store");
                Route::put("/{id}", "update");
                Route::delete("/{id}", "destroy");
            });
        });

        // Routes pour les assistants de consultation
        Route::prefix("assistants-consultation")->group(function(){
            // Routes spécifiques pour l'analyse de symptômes (EN PREMIER)
            Route::post('hypotheses-probables', [SymptomeAnalysisController::class, 'getHypothesesProbables']);
            Route::get('par-pathologie/{pathologieId}', [SymptomeAnalysisController::class, 'getAssistantConsultationByPathologie']);

            Route::controller(\Asnec\Referentiels\App\Http\Controllers\AssistantConsultationController::class)->group(function(){
                Route::get("/", "index");
                Route::post("", "store");

                // Routes spécifiques AVANT les routes avec {id}
                Route::get("/active", "getActive");
                Route::get("/search", "search");

                // Routes avec {id} en dernier
                Route::get("/{id}", "show");
                Route::put("/{id}", "update");
                Route::post("/{id}/toggle-actif", "toggleActif");
                Route::delete("/{id}", "destroy");
            });
        });

        // Routes pour les catégories de ressources
        Route::prefix('categories-ressources')->group(function () {
            Route::get('/', [CategorieRessourceController::class, 'index']);
            Route::get('/{id}', [CategorieRessourceController::class, 'show']);
            Route::post('/', [CategorieRessourceController::class, 'store']);
            Route::put('/{id}', [CategorieRessourceController::class, 'update']);
            Route::delete('/{id}', [CategorieRessourceController::class, 'destroy']);
        });

        // Routes pour les ressources
        Route::prefix('ressources')->group(function () {
            Route::get('/', [RessourceController::class, 'index']);
            Route::get('/{id}', [RessourceController::class, 'show']);
            Route::post('/', [RessourceController::class, 'store']);
            Route::put('/{id}', [RessourceController::class, 'update']);
            Route::delete('/{id}', [RessourceController::class, 'destroy']);
        });

        // Routes pour le CRUD des types de besoins
        Route::prefix('type-besoins')->group(function () {
            Route::apiResource('', TypeBesoinController::class);
        });

        Route::prefix("type-departments")->group(function(){
            Route::controller(\Asnec\Referentiels\App\Http\Controllers\TypeDepartmentController::class)->group(function(){
                Route::get("/", "getAllTypeDepartments");
                Route::get("/{id}", "getTypeDepartmentById");
                Route::post("/", "createTypeDepartment");
                Route::put("/{id}", "updateTypeDepartment");
                Route::delete("/{id}", "deleteTypeDepartment");
            });
        });

        // Routes pour les motifs d'urgence
        Route::prefix('motif-urgences')->group(function () {
            Route::get('/', [MotifUrgenceController::class, 'getAllMotifUrgences']);
            Route::get('/{id}', [MotifUrgenceController::class, 'getMotifUrgence']);
            Route::post('/', [MotifUrgenceController::class, 'createMotifUrgence']);
            Route::put('/{id}', [MotifUrgenceController::class, 'updateMotifUrgence']);
            Route::delete('/{id}', [MotifUrgenceController::class, 'deleteMotifUrgence']);
        });

        // Routes pour les motifs de référence
        Route::prefix('motif-references')->group(function () {
            Route::get('/', [MotifReferenceController::class, 'getAllMotifReferences']);
            Route::get('/{id}', [MotifReferenceController::class, 'getMotifReference']);
            Route::post('/', [MotifReferenceController::class, 'createMotifReference']);
            Route::put('/{id}', [MotifReferenceController::class, 'updateMotifReference']);
            Route::delete('/{id}', [MotifReferenceController::class, 'deleteMotifReference']);
        });

        // Routes pour les types d'activités tiers - DÉPLACÉES VERS MODULE CRM
        // Utiliser les routes du module CRM : /api/v1/crm/type-activites-tiers
        // Route::prefix('type-activites-tiers')->group(function () {
        //     Route::get('/', [TypeActiviteTiersController::class, 'getAllTypeActiviteTiers']);
        //     Route::get('/{id}', [TypeActiviteTiersController::class, 'getTypeActiviteTiers']);
        //     Route::post('/', [TypeActiviteTiersController::class, 'createTypeActiviteTiers']);
        //     Route::put('/{id}', [TypeActiviteTiersController::class, 'updateTypeActiviteTiers']);
        //     Route::delete('/{id}', [TypeActiviteTiersController::class, 'deleteTypeActiviteTiers']);
        // });

        // Routes pour les sources de leads - DÉPLACÉES VERS MODULE CRM
        // Utiliser les routes du module CRM : /api/v1/crm/source-leads
        // Route::prefix('source-leads')->group(function () {
        //     Route::get('/', [SourceLeadController::class, 'getAllSourceLeads']);
        //     Route::get('/{id}', [SourceLeadController::class, 'getSourceLead']);
        //     Route::post('/', [SourceLeadController::class, 'createSourceLead']);
        //     Route::put('/{id}', [SourceLeadController::class, 'updateSourceLead']);
        //     Route::delete('/{id}', [SourceLeadController::class, 'deleteSourceLead']);
        // });

        // Routes pour les secteurs d'activités tiers - DÉPLACÉES VERS MODULE CRM
        // Utiliser les routes du module CRM : /api/v1/crm/secteur-activites-tiers
        // Route::prefix('secteur-activites-tiers')->group(function () {
        //     Route::get('/', [SecteurActiviteTiersController::class, 'getAllSecteurActiviteTiers']);
        //     Route::get('/{id}', [SecteurActiviteTiersController::class, 'getSecteurActiviteTiers']);
        //     Route::post('/', [SecteurActiviteTiersController::class, 'createSecteurActiviteTiers']);
        //     Route::put('/{id}', [SecteurActiviteTiersController::class, 'updateSecteurActiviteTiers']);
        //     Route::delete('/{id}', [SecteurActiviteTiersController::class, 'deleteSecteurActiviteTiers']);
        // });

        // Routes pour les types de relance tiers - DÉPLACÉES VERS MODULE CRM
        // Utiliser les routes du module CRM : /api/v1/crm/type-relance-tiers
        // Route::prefix('type-relance-tiers')->group(function () {
        //     Route::get('/', [TypeRelanceTiersController::class, 'getAllTypeRelanceTiers']);
        //     Route::get('/{id}', [TypeRelanceTiersController::class, 'getTypeRelanceTiers']);
        //     Route::post('/', [TypeRelanceTiersController::class, 'createTypeRelanceTiers']);
        //     Route::put('/{id}', [TypeRelanceTiersController::class, 'updateTypeRelanceTiers']);
        //     Route::delete('/{id}', [TypeRelanceTiersController::class, 'deleteTypeRelanceTiers']);
        // });

        // Routes pour les types de note tiers - DÉPLACÉES VERS MODULE CRM
        // Utiliser les routes du module CRM : /api/v1/crm/type-note-tiers
        // Route::prefix('type-note-tiers')->group(function () {
        //     Route::get('/', [TypeNoteTiersController::class, 'getAllTypeNoteTiers']);
        //     Route::get('/{id}', [TypeNoteTiersController::class, 'getTypeNoteTiers']);
        //     Route::post('/', [TypeNoteTiersController::class, 'createTypeNoteTiers']);
        //     Route::put('/{id}', [TypeNoteTiersController::class, 'updateTypeNoteTiers']);
        //     Route::delete('/{id}', [TypeNoteTiersController::class, 'deleteTypeNoteTiers']);
        // });

        // Routes pour les pays - DÉPLACÉES VERS MODULE CRM
        // Utiliser les routes du module CRM : /api/v1/crm/pays
        // Route::prefix('pays')->group(function () {
        //     Route::get('/', [PaysController::class, 'getAllPays']);
        //     Route::get('/{id}', [PaysController::class, 'getPays']);
        //     Route::post('/', [PaysController::class, 'createPays']);
        //     Route::put('/{id}', [PaysController::class, 'updatePays']);
        //     Route::delete('/{id}', [PaysController::class, 'deletePays']);
        // });

        // Routes pour les villes - DÉPLACÉES VERS MODULE CRM
        // Utiliser les routes du module CRM : /api/v1/crm/villes
        // Route::prefix('villes')->group(function () {
        //     Route::get('/', [VilleController::class, 'getAllVilles']);
        //     Route::get('/pays/{paysId}', [VilleController::class, 'getVillesByPays']);
        //     Route::get('/{id}', [VilleController::class, 'getVille']);
        //     Route::post('/', [VilleController::class, 'createVille']);
        //     Route::put('/{id}', [VilleController::class, 'updateVille']);
        //     Route::delete('/{id}', [VilleController::class, 'deleteVille']);
        // });

        // Routes pour les leads - DÉPLACÉES VERS MODULE CRM
        // Utiliser les routes du module CRM : /api/v1/crm/leads
        // Route::prefix('leads')->group(function () {
        //     Route::get('/', [LeadController::class, 'getAllLeads']);
        //     Route::get('/{id}', [LeadController::class, 'getLead']);
        //     Route::post('/', [LeadController::class, 'createLead']);
        //     Route::put('/{id}', [LeadController::class, 'updateLead']);
        //     Route::delete('/{id}', [LeadController::class, 'deleteLead']);
        //     
        //     // Routes spécifiques pour la gestion des agents
        //     Route::post('/{id}/agents', [LeadController::class, 'assignAgents']);
        //     Route::delete('/{leadId}/agents/{agentId}', [LeadController::class, 'removeAgent']);
        //     Route::get('/{id}/agents', [LeadController::class, 'getLeadAgents']);
        // });

        // Routes pour les agents de leads - DÉPLACÉES VERS MODULE CRM
        // Utiliser les routes du module CRM : /api/v1/crm/lead-agents
        // Route::prefix('lead-agents')->group(function () {
        //     Route::get('/', [LeadAgentController::class, 'getAllLeadAgents']);
        // });

        // Routes pour les opportunités - DÉSACTIVÉES - Utiliser les routes du module CRM
        // Les anciennes routes ont été migrées vers le module CRM avec plus de fonctionnalités
        // Route::prefix('opportunites')->group(function () {
        //     Route::get('/', [OpportuniteController::class, 'getAllOpportunites']);
        //     Route::get('/{id}', [OpportuniteController::class, 'getOpportunite']);
        //     Route::post('/', [OpportuniteController::class, 'createOpportunite']);
        //     Route::put('/{id}', [OpportuniteController::class, 'updateOpportunite']);
        //     Route::delete('/{id}', [OpportuniteController::class, 'deleteOpportunite']);
        // });

        // Routes pour les notes - DÉPLACÉES VERS MODULE CRM
        // Utiliser les routes du module CRM : /api/v1/crm/notes
        // Route::prefix('notes')->group(function () {
        //     Route::get('/', [NoteController::class, 'getAllNotes']);
        //     Route::get('/{id}', [NoteController::class, 'getNote']);
        //     Route::post('/', [NoteController::class, 'createNote']);
        //     Route::put('/{id}', [NoteController::class, 'updateNote']);
        //     Route::delete('/{id}', [NoteController::class, 'deleteNote']);
        //     
        //     // Routes spécifiques pour récupérer les notes par entité
        //     Route::get('/tiers/{tiersId}', [NoteController::class, 'getNotesByTiers']);
        //     Route::get('/opportunite/{opportuniteId}', [NoteController::class, 'getNotesByOpportunite']);
        //     Route::get('/lead/{leadId}', [NoteController::class, 'getNotesByLead']);
        // });

        // Routes pour les relances - DÉPLACÉES VERS MODULE CRM
        // Utiliser les routes du module CRM : /api/v1/crm/suivi-relances-tiers
        // Route::prefix('suivi-relances-tiers')->group(function () {
        //     Route::get('/', [SuiviRelanceTiersController::class, 'getAllSuiviRelances']);
        //     Route::get('/{id}', [SuiviRelanceTiersController::class, 'getSuiviRelance']);
        //     Route::post('/', [SuiviRelanceTiersController::class, 'createSuiviRelance']);
        //     Route::put('/{id}', [SuiviRelanceTiersController::class, 'updateSuiviRelance']);
        //     Route::delete('/{id}', [SuiviRelanceTiersController::class, 'deleteSuiviRelance']);
        //     
        //     // Routes spécifiques pour récupérer les relances par entité
        //     Route::get('/tiers/{tiersId}', [SuiviRelanceTiersController::class, 'getRelancesByTiers']);
        //     Route::get('/lead/{leadId}', [SuiviRelanceTiersController::class, 'getRelancesByLead']);
        //     Route::get('/opportunite/{opportuniteId}', [SuiviRelanceTiersController::class, 'getRelancesByOpportunite']);
        // });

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

        // Routes pour les articles
        Route::prefix('articles')->group(function () {
            Route::get('/', [ArticleController::class, 'index']);
            Route::post('/', [ArticleController::class, 'store']);
            
            // Routes spécifiques aux articles (AVANT les routes avec {id})
            Route::get('/actifs', [ArticleController::class, 'getActiveArticles']);
            Route::get('/category/{categoryId}', [ArticleController::class, 'getByCategory']);
            Route::get('/type-usage/{typeUsage}', [ArticleController::class, 'getByTypeUsage']);
            
            // Routes avec {id} en dernier
            Route::get('/{id}', [ArticleController::class, 'show']);
            Route::put('/{id}', [ArticleController::class, 'update']);
            Route::patch('/{id}/toggle-actif', [ArticleController::class, 'toggleActif']);
            Route::post('/{id}/toggle-actif', [ArticleController::class, 'toggleActif']); // Support POST aussi pour compatibilité
            Route::delete('/{id}', [ArticleController::class, 'destroy']);
        });

        // Routes pour les tiers - DÉPLACÉES VERS MODULE CRM
        // Utiliser les routes du module CRM : /api/v1/crm/tiers
        // Route::prefix('tiers')->group(function () {
        //     Route::get('/', [TiersController::class, 'index']);
        //     Route::post('/', [TiersController::class, 'store']);

        //     // Routes spécifiques pour les conversions et statuts (AVANT les routes avec {id})
        //     Route::get('/clients', [TiersController::class, 'getClients']);
        //     Route::get('/prospects', [TiersController::class, 'getProspects']);
        //     Route::get('/fournisseurs', [TiersController::class, 'getFournisseurs']);
        //     Route::get('/statistiques-conversions', [TiersController::class, 'getStatistiquesConversions']);

        //     // Routes avec {id} spécifiques
        //     Route::get('/{id}/conversions-possibles', [TiersController::class, 'getConversionsPossibles']);
        //     Route::get('/{id}/historique-statuts', [TiersController::class, 'getHistoriqueStatuts']);
        //     Route::post('/{id}/convertir', [TiersController::class, 'convertirTiers']);
        //     Route::post('/{id}/desactiver-statut', [TiersController::class, 'desactiverStatut']);
        //     Route::put('/{id}/convert-to-client', [TiersController::class, 'convertProspectToClient']);

        //     // Routes génériques avec {id} en dernier
        //     Route::get('/{id}', [TiersController::class, 'show']);
        //     Route::put('/{id}', [TiersController::class, 'update']);
        //     Route::delete('/{id}', [TiersController::class, 'destroy']);

        //     // Routes pour les contacts de tiers
        //     Route::get('/{tiersId}/contacts', [ContactTiersController::class, 'index']);
        //     Route::post('/{tiersId}/contacts', [ContactTiersController::class, 'store']);
        //     Route::get('/{tiersId}/contacts/search', [ContactTiersController::class, 'search']);
        //     Route::get('/{tiersId}/contacts/principal', [ContactTiersController::class, 'getPrincipal']);
        //     Route::get('/{tiersId}/contacts/statistics', [ContactTiersController::class, 'getStatistics']);
        //     Route::get('/{tiersId}/contacts/{contactId}', [ContactTiersController::class, 'show']);
        //     Route::put('/{tiersId}/contacts/{contactId}', [ContactTiersController::class, 'update']);
        //     Route::delete('/{tiersId}/contacts/{contactId}', [ContactTiersController::class, 'destroy']);
        //     Route::post('/{tiersId}/contacts/{contactId}/set-principal', [ContactTiersController::class, 'setPrincipal']);
        // });

        // Routes pour les types de prélèvement
        Route::prefix('type-prelevements')->group(function () {
            Route::get('/', [TypePrelevementController::class, 'index']);
            Route::post('/', [TypePrelevementController::class, 'store']);

            // Routes spécifiques aux types de prélèvement (AVANT les routes avec {id})
            Route::get('/active', [TypePrelevementController::class, 'active']);
            Route::get('/statistics', [TypePrelevementController::class, 'statistics']);
            Route::post('/search', [TypePrelevementController::class, 'search']);
            Route::get('/check-code-type', [TypePrelevementController::class, 'checkCodeType']);
            Route::put('/{id}/toggle-status', [TypePrelevementController::class, 'toggleStatus']);

            // Routes avec {id} en dernier
            Route::get('/{id}', [TypePrelevementController::class, 'show']);
            Route::put('/{id}', [TypePrelevementController::class, 'update']);
            Route::delete('/{id}', [TypePrelevementController::class, 'destroy']);
        });

        // Routes pour les contenants
        Route::prefix('contenants')->group(function () {
            Route::get('/', [ContenantController::class, 'index']);
            Route::post('/', [ContenantController::class, 'store']);

            // Routes spécifiques aux contenants (AVANT les routes avec {id})
            Route::get('/active', [ContenantController::class, 'active']);
            Route::get('/statistics', [ContenantController::class, 'statistics']);
            Route::get('/options', [ContenantController::class, 'getOptions']);
            Route::post('/search', [ContenantController::class, 'search']);
            Route::get('/check-code-contenant', [ContenantController::class, 'checkCodeContenant']);
            Route::get('/type-prelevement/{typePrelevementId}', [ContenantController::class, 'getByTypePrelevement']);
            Route::put('/{id}/toggle-status', [ContenantController::class, 'toggleStatus']);
            Route::put('/{id}/associate-types', [ContenantController::class, 'associateToTypePrelevements']);

            // Routes avec {id} en dernier
            Route::get('/{id}', [ContenantController::class, 'show']);
            Route::put('/{id}', [ContenantController::class, 'update']);
            Route::delete('/{id}', [ContenantController::class, 'destroy']);
        });

        // Routes pour les méthodes d'analyse
        Route::prefix('methode-analyses')->group(function () {
            Route::get('/', [MethodeAnalyseController::class, 'index']);
            Route::post('/', [MethodeAnalyseController::class, 'store']);

            // Routes spécifiques aux méthodes d'analyse (AVANT les routes avec {id})
            Route::get('/active', [MethodeAnalyseController::class, 'active']);
            Route::get('/type/{type}', [MethodeAnalyseController::class, 'byType']);
            Route::post('/search', [MethodeAnalyseController::class, 'search']);

            // Routes avec {id} en dernier
            Route::get('/{id}', [MethodeAnalyseController::class, 'show']);
            Route::put('/{id}', [MethodeAnalyseController::class, 'update']);
            Route::delete('/{id}', [MethodeAnalyseController::class, 'destroy']);
        });

        // Routes pour les types d'équipements
        Route::prefix('type-equipements')->group(function () {
            Route::get('/', [TypeEquipementController::class, 'index']);
            Route::post('/', [TypeEquipementController::class, 'store']);

            // Routes spécifiques aux types d'équipements (AVANT les routes avec {id})
            Route::get('/active', [TypeEquipementController::class, 'active']);
            Route::get('/statistics', [TypeEquipementController::class, 'statistics']);
            Route::post('/search', [TypeEquipementController::class, 'search']);
            Route::get('/check-code-type', [TypeEquipementController::class, 'checkCodeTypeEquipement']);
            Route::put('/{id}/toggle-status', [TypeEquipementController::class, 'toggleStatus']);

            // Routes avec {id} en dernier
            Route::get('/{id}', [TypeEquipementController::class, 'show']);
            Route::put('/{id}', [TypeEquipementController::class, 'update']);
            Route::delete('/{id}', [TypeEquipementController::class, 'destroy']);
        });

        // Routes pour les équipements
        Route::prefix('equipements')->group(function () {
            Route::get('/', [EquipementController::class, 'index']);
            Route::post('/', [EquipementController::class, 'store']);

            // Routes spécifiques aux équipements (AVANT les routes avec {id})
            Route::get('/active', [EquipementController::class, 'active']);
            Route::get('/statistics', [EquipementController::class, 'statistics']);
            Route::get('/options', [EquipementController::class, 'getOptions']);
            Route::post('/search', [EquipementController::class, 'search']);
            Route::get('/check-code-equipement', [EquipementController::class, 'checkCodeEquipement']);
            Route::get('/check-numero-serie', [EquipementController::class, 'checkNumeroSerie']);
            Route::get('/type/{typeEquipementId}', [EquipementController::class, 'getByType']);
            Route::get('/methode-analyse/{methodeAnalyseId}', [EquipementController::class, 'getByMethodeAnalyse']);
            Route::put('/{id}/toggle-status', [EquipementController::class, 'toggleStatus']);
            Route::put('/{id}/change-statut', [EquipementController::class, 'changeStatut']);
            Route::put('/{id}/planifier-maintenance', [EquipementController::class, 'planifierMaintenance']);
            Route::put('/{id}/associate-methodes', [EquipementController::class, 'associateToMethodes']);

            // Routes avec {id} en dernier
            Route::get('/{id}', [EquipementController::class, 'show']);
            Route::put('/{id}', [EquipementController::class, 'update']);
            Route::delete('/{id}', [EquipementController::class, 'destroy']);
        });

        // Routes pour les objets de relance - DÉPLACÉES VERS MODULE CRM
        // Utiliser les routes du module CRM : /api/v1/crm/objet-relances
        // Route::prefix('objet-relances')->group(function () {
        //     Route::get('/', [ObjetRelanceController::class, 'index']);
        //     Route::post('/', [ObjetRelanceController::class, 'store']);

        //     // Routes spécifiques aux objets de relance (AVANT les routes avec {id})
        //     Route::get('/active', [ObjetRelanceController::class, 'getActive']);
        //     Route::get('/statistics', [ObjetRelanceController::class, 'getStatistics']);
        //     Route::put('/{id}/toggle-status', [ObjetRelanceController::class, 'toggleStatus']);

        //     // Routes avec {id} en dernier
        //     Route::get('/{id}', [ObjetRelanceController::class, 'show']);
        //     Route::put('/{id}', [ObjetRelanceController::class, 'update']);
        //     Route::delete('/{id}', [ObjetRelanceController::class, 'destroy']);
        // });

        // Routes pour les suivis de relances (dans le contexte des tiers) - DÉPLACÉES VERS MODULE CRM
        // Utiliser les routes du module CRM : /api/v1/crm/tiers/{tiersId}/relances
        // Route::prefix('tiers/{tiersId}/relances')->group(function () {
        //     Route::get('/', [SuiviRelanceTiersController::class, 'index']);
        //     Route::post('/', [SuiviRelanceTiersController::class, 'store']);
        //     Route::get('/search', [SuiviRelanceTiersController::class, 'search']);
        //     Route::get('/statistics', [SuiviRelanceTiersController::class, 'getStatistics']);
        //     Route::get('/statut/{statut}', [SuiviRelanceTiersController::class, 'getByStatut']);
        //     Route::get('/{suiviId}', [SuiviRelanceTiersController::class, 'show']);
        //     Route::put('/{suiviId}', [SuiviRelanceTiersController::class, 'update']);
        //     Route::delete('/{suiviId}', [SuiviRelanceTiersController::class, 'destroy']);
        //     Route::post('/{suiviId}/realiser', [SuiviRelanceTiersController::class, 'marquerRealise']);
        //     Route::post('/{suiviId}/reporter', [SuiviRelanceTiersController::class, 'reporter']);
        // });

        // Routes pour les activités CRM globales - DÉPLACÉES VERS MODULE CRM
        // Utiliser les routes du module CRM : /api/v1/crm/activites
        // Route::prefix('activites-crm')->group(function () {
        //     Route::get('/', [\Asnec\Referentiels\App\Http\Controllers\ActiviteCrmController::class, 'getAllActivites']);
        //     Route::get('/{id}', [\Asnec\Referentiels\App\Http\Controllers\ActiviteCrmController::class, 'getActivite']);
        //     Route::post('/', [\Asnec\Referentiels\App\Http\Controllers\ActiviteCrmController::class, 'createActivite']);
        //     Route::put('/{id}', [\Asnec\Referentiels\App\Http\Controllers\ActiviteCrmController::class, 'updateActivite']);
        //     Route::delete('/{id}', [\Asnec\Referentiels\App\Http\Controllers\ActiviteCrmController::class, 'deleteActivite']);

        //     // Routes spécifiques pour récupérer les activités par entité
        //     Route::get('/tiers/{tiersId}', [\Asnec\Referentiels\App\Http\Controllers\ActiviteCrmController::class, 'getActivitesByTiers']);
        //     Route::get('/lead/{leadId}', [\Asnec\Referentiels\App\Http\Controllers\ActiviteCrmController::class, 'getActivitesByLead']);
        //     Route::get('/opportunite/{opportuniteId}', [\Asnec\Referentiels\App\Http\Controllers\ActiviteCrmController::class, 'getActivitesByOpportunite']);
        // });

        // Routes pour les activités CRM dans le contexte des tiers - DÉPLACÉES VERS MODULE CRM
        // Utiliser les routes du module CRM : /api/v1/crm/tiers/{tiersId}/activites
        // Route::prefix('tiers/{tiersId}/activites')->group(function () {
        //     Route::get('/', [\Asnec\Referentiels\App\Http\Controllers\ActiviteCrmController::class, 'index']);
        //     Route::post('/', [\Asnec\Referentiels\App\Http\Controllers\ActiviteCrmController::class, 'store']);
        //     Route::get('/search', [\Asnec\Referentiels\App\Http\Controllers\ActiviteCrmController::class, 'search']);
        //     Route::get('/statistics', [\Asnec\Referentiels\App\Http\Controllers\ActiviteCrmController::class, 'getStatistics']);
        //     Route::get('/statut/{statut}', [\Asnec\Referentiels\App\Http\Controllers\ActiviteCrmController::class, 'getByStatut']);
        //     Route::get('/{activiteId}', [\Asnec\Referentiels\App\Http\Controllers\ActiviteCrmController::class, 'show']);
        //     Route::put('/{activiteId}', [\Asnec\Referentiels\App\Http\Controllers\ActiviteCrmController::class, 'update']);
        //     Route::delete('/{activiteId}', [\Asnec\Referentiels\App\Http\Controllers\ActiviteCrmController::class, 'destroy']);
        // });

        // Routes pour les types de tickets
        Route::prefix('type-tickets')->group(function () {
            Route::get('/', [TypeTicketController::class, 'getAllTypeTickets']);
            Route::get('/{id}', [TypeTicketController::class, 'getTypeTicketById']);
            Route::post('/', [TypeTicketController::class, 'createTypeTicket']);
            Route::put('/{id}', [TypeTicketController::class, 'updateTypeTicket']);
            Route::delete('/{id}', [TypeTicketController::class, 'deleteTypeTicket']);
        });

        // Routes pour les tickets
        Route::prefix('tickets')->group(function () {
            Route::get('/', [TicketController::class, 'getAllTickets']);
            Route::post('/', [TicketController::class, 'createTicket']);

            // Routes spécifiques (AVANT les routes avec {id})
            Route::get('/filter', [TicketController::class, 'filterTickets']);
            Route::get('/options', [TicketController::class, 'getOptions']);
            Route::get('/statut/{statut}', [TicketController::class, 'getTicketsByStatut']);
            Route::get('/priorite/{priorite}', [TicketController::class, 'getTicketsByPriorite']);
            Route::get('/department/{departmentId}', [TicketController::class, 'getTicketsByDepartment']);
            Route::get('/tiers/{tiersId}', [TicketController::class, 'getTicketsByTiers']);
            Route::get('/assigned-to/{userId}', [TicketController::class, 'getTicketsAssignedTo']);
            Route::get('/created-by/{userId}', [TicketController::class, 'getTicketsCreatedBy']);

            // Actions de workflow
            Route::post('/{id}/assigner', [TicketController::class, 'assignerTicket']);
            Route::post('/{id}/prendre-en-charge', [TicketController::class, 'prendreEnCharge']);
            Route::post('/{id}/resoudre', [TicketController::class, 'resoudreTicket']);
            Route::post('/{id}/fermer', [TicketController::class, 'fermerTicket']);
            Route::post('/{id}/annuler', [TicketController::class, 'annulerTicket']);
            Route::post('/{id}/rouvrir', [TicketController::class, 'rouvrirTicket']);

            // Routes avec {id} en dernier
            Route::get('/{id}', [TicketController::class, 'getTicketById']);
            Route::put('/{id}', [TicketController::class, 'updateTicket']);
            Route::delete('/{id}', [TicketController::class, 'deleteTicket']);
        });

        // Routes pour les maintenances d'équipements
        Route::prefix('maintenance-equipements')->group(function () {
            Route::get('/', [MaintenanceEquipementController::class, 'getAllMaintenances']);
            Route::post('/', [MaintenanceEquipementController::class, 'createMaintenance']);

            // Routes spécifiques (AVANT les routes avec {id})
            Route::get('/filter', [MaintenanceEquipementController::class, 'filterMaintenances']);
            Route::get('/options', [MaintenanceEquipementController::class, 'getOptions']);
            Route::get('/statistics', [MaintenanceEquipementController::class, 'getStatistics']);
            Route::get('/dashboard', [MaintenanceEquipementController::class, 'getDashboard']);
            Route::get('/en-retard', [MaintenanceEquipementController::class, 'getMaintenancesEnRetard']);
            Route::get('/prochaines', [MaintenanceEquipementController::class, 'getProchainesMaintenances']);
            Route::get('/equipement/{equipementId}', [MaintenanceEquipementController::class, 'getMaintenancesByEquipement']);
            Route::get('/technicien/{technicienId}', [MaintenanceEquipementController::class, 'getMaintenancesByTechnicien']);
            Route::get('/statut/{statut}', [MaintenanceEquipementController::class, 'getMaintenancesByStatut']);

            // Actions de workflow
            Route::post('/{id}/demarrer', [MaintenanceEquipementController::class, 'demarrerMaintenance']);
            Route::post('/{id}/terminer', [MaintenanceEquipementController::class, 'terminerMaintenance']);
            Route::post('/{id}/annuler', [MaintenanceEquipementController::class, 'annulerMaintenance']);
            Route::post('/{id}/reporter', [MaintenanceEquipementController::class, 'reporterMaintenance']);
            Route::post('/{id}/valider', [MaintenanceEquipementController::class, 'validerMaintenance']);
            Route::post('/{id}/sous-maintenance', [MaintenanceEquipementController::class, 'creerSousMaintenance']);
            Route::post('/{id}/planifier-prochaine', [MaintenanceEquipementController::class, 'planifierProchaineMaintenance']);

            // Routes avec {id} en dernier
            Route::get('/{id}', [MaintenanceEquipementController::class, 'getMaintenanceById']);
            Route::put('/{id}', [MaintenanceEquipementController::class, 'updateMaintenance']);
            Route::delete('/{id}', [MaintenanceEquipementController::class, 'deleteMaintenance']);
        });

        // Routes CRUD pour les configurations examen-type-prélèvement-contenant
        Route::prefix('examen-type-prelevement-contenant')->group(function () {
            // Routes CRUD de base
            Route::get('/', [ExamenTypePrelevementContenantController::class, 'index']);
            Route::get('/{id}', [ExamenTypePrelevementContenantController::class, 'show']);
            Route::post('/', [ExamenTypePrelevementContenantController::class, 'store']);
            Route::put('/{id}', [ExamenTypePrelevementContenantController::class, 'update']);
            Route::delete('/{id}', [ExamenTypePrelevementContenantController::class, 'destroy']);

            // Routes spéciales
            Route::patch('/{id}/restore', [ExamenTypePrelevementContenantController::class, 'restore']);
            Route::get('/examen/{examenId}', [ExamenTypePrelevementContenantController::class, 'getByExamen']);
            Route::patch('/examen/{examenId}/reorder-priorities', [ExamenTypePrelevementContenantController::class, 'reorderPriorities']);
            Route::post('/duplicate-configurations', [ExamenTypePrelevementContenantController::class, 'duplicateConfigurations']);
        });

        // Routes CRUD pour les catégories d'examens
        Route::prefix('categorie-examens')->group(function () {
            // Routes CRUD de base
            Route::get('/', [CategorieExamenController::class, 'index']);
            Route::get('/{id}', [CategorieExamenController::class, 'show']);
            Route::post('/', [CategorieExamenController::class, 'store']);
            Route::put('/{id}', [CategorieExamenController::class, 'update']);
            Route::delete('/{id}', [CategorieExamenController::class, 'destroy']);

            // Routes spéciales
            Route::patch('/{id}/restore', [CategorieExamenController::class, 'restore']);
            Route::get('/active', [CategorieExamenController::class, 'active']);
            Route::get('/statistics', [CategorieExamenController::class, 'statistics']);
            Route::get('/check-code', [CategorieExamenController::class, 'checkCode']);
            Route::put('/{id}/toggle-status', [CategorieExamenController::class, 'toggleStatus']);
            Route::get('/department/{departmentId}', [CategorieExamenController::class, 'getByDepartment']);
        });

        // Routes CRUD pour les types de résultats
        Route::prefix('types-resultats')->group(function () {
            // Routes CRUD de base
            Route::get('/', [TypeResultatController::class, 'index']);
            Route::get('/{id}', [TypeResultatController::class, 'show']);
            Route::post('/', [TypeResultatController::class, 'store']);
            Route::put('/{id}', [TypeResultatController::class, 'update']);
            Route::delete('/{id}', [TypeResultatController::class, 'destroy']);

            // Routes spéciales
            Route::patch('/{id}/restore', [TypeResultatController::class, 'restore']);
            Route::get('/active', [TypeResultatController::class, 'active']);
            Route::get('/statistics', [TypeResultatController::class, 'statistics']);
            Route::get('/check-code', [TypeResultatController::class, 'checkCode']);
            Route::put('/{id}/toggle-status', [TypeResultatController::class, 'toggleStatus']);
        });

        // Routes CRUD pour les examens
        Route::prefix('examens')->group(function () {
            // Routes CRUD de base
            Route::get('/', [ExamenController::class, 'index']);
            Route::post('/', [ExamenController::class, 'store']);

            // Routes spécifiques aux examens (AVANT les routes avec {id})
            Route::get('/active', [ExamenController::class, 'active']);
            Route::get('/statistics', [ExamenController::class, 'statistics']);
            Route::get('/options', [ExamenController::class, 'getOptions']);
            Route::post('/search', [ExamenController::class, 'search']);
            Route::get('/check-code-examen', [ExamenController::class, 'checkCodeExamen']);
            Route::get('/categorie/{categorieId}', [ExamenController::class, 'getByCategorie']);
            Route::post('/{id}/duplicate', [ExamenController::class, 'duplicate']);
            Route::get('/{id}/validate-production', [ExamenController::class, 'validateForProduction']);
            Route::get('/{id}/parametres', [ExamenController::class, 'getParametres']);
            Route::put('/{id}/parametres', [ExamenController::class, 'updateParametres']);
            Route::get('/{id}/conditions-preanalytiques', [ExamenController::class, 'getConditionsPreanalytiques']);
            Route::put('/{id}/toggle-status', [ExamenController::class, 'toggleStatus']);

            // Routes avec {id} en dernier
            Route::get('/{id}', [ExamenController::class, 'show']);
            Route::put('/{id}', [ExamenController::class, 'update']);
            Route::delete('/{id}', [ExamenController::class, 'destroy']);
        });

        // Routes CRUD pour les examens TEXTE_LIBRE
        Route::prefix('examens-texte-libre')->group(function () {
            // Routes CRUD de base
            Route::get('/', [ExamenTexteLibreController::class, 'index']);
            Route::post('/', [ExamenTexteLibreController::class, 'store']);

            // Routes spécifiques aux examens TEXTE_LIBRE (AVANT les routes avec {id})
            Route::get('/active', [ExamenTexteLibreController::class, 'active']);
            Route::get('/statistics', [ExamenTexteLibreController::class, 'statistics']);
            Route::get('/options', [ExamenTexteLibreController::class, 'getOptions']);
            Route::post('/search', [ExamenTexteLibreController::class, 'search']);
            Route::get('/check-code-examen', [ExamenTexteLibreController::class, 'checkCodeExamen']);
            Route::get('/categorie/{categorieId}', [ExamenTexteLibreController::class, 'getByCategorie']);
            Route::post('/{id}/duplicate', [ExamenTexteLibreController::class, 'duplicate']);
            Route::get('/{id}/validate-production', [ExamenTexteLibreController::class, 'validateForProduction']);
            Route::get('/{id}/parametres', [ExamenTexteLibreController::class, 'getParametres']);
            Route::put('/{id}/parametres', [ExamenTexteLibreController::class, 'updateParametres']);
            Route::get('/{id}/conditions-preanalytiques', [ExamenTexteLibreController::class, 'getConditionsPreanalytiques']);
            Route::get('/{id}/protocoles-examens', [ExamenTexteLibreController::class, 'getProtocolesExamens']);
            Route::put('/{id}/protocoles-examens', [ExamenTexteLibreController::class, 'updateProtocolesExamens']);
            Route::get('/{id}/modeles-commentaires', [ExamenTexteLibreController::class, 'getModelesCommentaires']);
            Route::get('/{id}/generate-protocole-template', [ExamenTexteLibreController::class, 'generateProtocoleTemplate']);
            Route::get('/{id}/suggestions-commentaires', [ExamenTexteLibreController::class, 'getSuggestionsCommentaires']);
            Route::get('/{id}/export', [ExamenTexteLibreController::class, 'exportExamen']);
            Route::post('/import', [ExamenTexteLibreController::class, 'importExamen']);
            Route::put('/{id}/toggle-status', [ExamenTexteLibreController::class, 'toggleStatus']);

            // Routes avec {id} en dernier
            Route::get('/{id}', [ExamenTexteLibreController::class, 'show']);
            Route::put('/{id}', [ExamenTexteLibreController::class, 'update']);
            Route::delete('/{id}', [ExamenTexteLibreController::class, 'destroy']);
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
