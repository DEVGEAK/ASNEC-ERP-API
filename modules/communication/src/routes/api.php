<?php
use Illuminate\Support\Facades\Route;
use Asnec\Communication\App\Http\Controllers\SmsExampleController;
use Asnec\Communication\App\Http\Controllers\CampaignExampleController;
use Asnec\Communication\App\Http\Controllers\WirepickTestController;


Route::prefix("api/v1/communication")->middleware(['cors'])->group(function(){
    Route::middleware(["auth:api", "check.token.expiration"])->group(function(){
        // Routes Email
        Route::post('/email/send', [\Asnec\Communication\App\Http\Controllers\EmailController::class, 'sendEmail']);
        Route::post('/email/send-template', [\Asnec\Communication\App\Http\Controllers\EmailController::class, 'sendTemplateEmail']);
        Route::post('/email/send-brevo', [\Asnec\Communication\App\Http\Controllers\EmailController::class, 'sendWithBrevo']);
        Route::post('/email/send-bulk', [\Asnec\Communication\App\Http\Controllers\EmailController::class, 'sendBulk']);
        Route::post('/email/send-with-template', [\Asnec\Communication\App\Http\Controllers\EmailController::class, 'sendWithTemplate']);
        Route::get('/email/logs', [\Asnec\Communication\App\Http\Controllers\EmailController::class, 'getEmailLogs']);
        Route::get('/email/{id}/status', [\Asnec\Communication\App\Http\Controllers\EmailController::class, 'getEmailStatus']);
        Route::get('/email/templates', [\Asnec\Communication\App\Http\Controllers\EmailController::class, 'getTemplates']);
        Route::get('/email/proposition-templates', [\Asnec\Communication\App\Http\Controllers\EmailController::class, 'getPropositionTemplates']);
        Route::get('/email/test-connection', [\Asnec\Communication\App\Http\Controllers\EmailController::class, 'testConnection']);
        Route::get('/email/providers', [\Asnec\Communication\App\Http\Controllers\EmailController::class, 'getProviders']);

        // Routes Configuration Email
        Route::prefix('email/configuration')->group(function () {
            Route::get('/active', [\Asnec\Communication\App\Http\Controllers\EmailConfigurationController::class, 'getActive']);
            Route::get('/', [\Asnec\Communication\App\Http\Controllers\EmailConfigurationController::class, 'index']);
            Route::post('/', [\Asnec\Communication\App\Http\Controllers\EmailConfigurationController::class, 'store']);
            Route::put('/{id}', [\Asnec\Communication\App\Http\Controllers\EmailConfigurationController::class, 'update']);
            Route::delete('/{id}', [\Asnec\Communication\App\Http\Controllers\EmailConfigurationController::class, 'destroy']);
        });

        // Routes Modèles Email
        Route::prefix('email/templates')->group(function () {
            Route::get('/', [\Asnec\Communication\App\Http\Controllers\EmailTemplateController::class, 'index']);
            Route::get('/active', [\Asnec\Communication\App\Http\Controllers\EmailTemplateController::class, 'getActive']);
            Route::get('/{id}', [\Asnec\Communication\App\Http\Controllers\EmailTemplateController::class, 'show']);
            Route::post('/', [\Asnec\Communication\App\Http\Controllers\EmailTemplateController::class, 'store']);
            Route::put('/{id}', [\Asnec\Communication\App\Http\Controllers\EmailTemplateController::class, 'update']);
            Route::delete('/{id}', [\Asnec\Communication\App\Http\Controllers\EmailTemplateController::class, 'destroy']);
            Route::post('/{id}/set-default', [\Asnec\Communication\App\Http\Controllers\EmailTemplateController::class, 'setDefault']);
            Route::post('/{id}/increment-usage', [\Asnec\Communication\App\Http\Controllers\EmailTemplateController::class, 'incrementUsage']);
        });

        // Routes SMS
        Route::post('/sms/send', [\Asnec\Communication\App\Http\Controllers\SmsController::class, 'sendSms']);
        Route::get('/sms/logs', [\Asnec\Communication\App\Http\Controllers\SmsController::class, 'getSmsLogs']);
        Route::get('/sms/{id}/status', [\Asnec\Communication\App\Http\Controllers\SmsController::class, 'getSmsStatus']);
        Route::get('/sms/test-connection', [\Asnec\Communication\App\Http\Controllers\SmsController::class, 'testConnection']);
        Route::get('/sms/limits', [\Asnec\Communication\App\Http\Controllers\SmsController::class, 'getSmsLimits']);
        Route::post('/sms/calculate', [\Asnec\Communication\App\Http\Controllers\SmsController::class, 'calculateSmsCount']);
    });

    Route::get("communication", [\Asnec\Communication\App\Http\Controllers\SmsExampleController::class, "index"]);
    Route::get('campaign', [\Asnec\Communication\App\Http\Controllers\CampaignExampleController::class, 'index']);

    // Routes de test rapide (sans auth pour faciliter les tests)
    Route::get('sms/test-quick', [\Asnec\Communication\App\Http\Controllers\SmsExampleController::class, 'testQuick']);
    Route::get('campaign/test-quick', [\Asnec\Communication\App\Http\Controllers\CampaignExampleController::class, 'testQuick']);

    Route::post('sms/send-direct', [\Asnec\Communication\App\Http\Controllers\SmsExampleController::class, 'sendDirect']);
    Route::post('sms/send-template', [\Asnec\Communication\App\Http\Controllers\SmsExampleController::class, 'sendTemplate']);
    Route::post('campaign/launch', [\Asnec\Communication\App\Http\Controllers\CampaignExampleController::class, 'launch']);
    Route::get('campaign/stats', [\Asnec\Communication\App\Http\Controllers\CampaignExampleController::class, 'stats']);

    // Route de test du TestSmsManager
    Route::get('test/sms-manager', function() {
        try {
            $smsManager = app(\Asnec\Communication\App\Services\TestSmsManager::class);
            $result = $smsManager->send('+242064289839', 'Test direct TestSmsManager - ' . now()->format('H:i:s'));
            
            return response()->json([
                'success' => true,
                'message' => 'Test TestSmsManager réussi',
                'result' => $result
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    });

    // Routes de test pour WirePick optimisé
    Route::prefix('wirepick')->group(function () {
        // Page d'accueil des tests
        Route::get('/', [WirepickTestController::class, 'index']);

        // Tests d'envoi SMS
        Route::post('/test-simple', [WirepickTestController::class, 'testSimpleSms']);
        Route::post('/test-template', [WirepickTestController::class, 'testTemplateSms']);
        Route::post('/test-flash', [WirepickTestController::class, 'testFlashSms']);
        Route::post('/test-scheduled', [WirepickTestController::class, 'testScheduledSms']);
        Route::post('/test-urgent', [WirepickTestController::class, 'testUrgentSms']);

        // Tests de connexion et statut
        Route::get('/test-connection', [WirepickTestController::class, 'testConnection']);
        Route::get('/test-balance', [WirepickTestController::class, 'testBalance']);

        // Test complet
        Route::get('/test-all', [WirepickTestController::class, 'testAllTypes']);
        Route::get('/examples', [WirepickTestController::class, 'examples']);

        // Routes legacy (pour compatibilité)
        Route::post('/test-direct', [WirepickTestController::class, 'testSimpleSms']);
        Route::get('/balance', [WirepickTestController::class, 'testBalance']);
    });

    // Routes de test pour Email/Brevo
    Route::prefix('email-test')->group(function () {
        Route::get('/', [\Asnec\Communication\App\Http\Controllers\EmailTestController::class, 'index']);
        Route::post('/test-simple', [\Asnec\Communication\App\Http\Controllers\EmailTestController::class, 'testSimple']);
        Route::post('/test-html', [\Asnec\Communication\App\Http\Controllers\EmailTestController::class, 'testHtml']);
        Route::post('/test-bulk', [\Asnec\Communication\App\Http\Controllers\EmailTestController::class, 'testBulk']);
        Route::get('/test-connection', [\Asnec\Communication\App\Http\Controllers\EmailTestController::class, 'testConnection']);
        Route::get('/providers', [\Asnec\Communication\App\Http\Controllers\EmailTestController::class, 'getProviders']);
        Route::get('/test-all', [\Asnec\Communication\App\Http\Controllers\EmailTestController::class, 'testAll']);
    });
});

