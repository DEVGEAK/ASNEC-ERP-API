<?php

namespace Asnec\Communication\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Communication\App\Services\EmailManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Exception;

class EmailTestController extends ApiResponse
{
    protected EmailManager $emailManager;

    public function __construct(EmailManager $emailManager)
    {
        $this->emailManager = $emailManager;
    }

    /**
     * Page d'accueil des tests email
     *
     * GET /api/v1/communication/email-test
     */
    public function index(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Interface de test d\'envoi d\'emails - ASNEC ERP',
            'endpoints' => [
                'test_simple' => [
                    'method' => 'POST',
                    'url' => '/api/v1/communication/email-test/test-simple',
                    'description' => 'Test d\'envoi d\'email simple',
                    'params' => [
                        'to' => 'required|email',
                        'subject' => 'nullable|string',
                        'message' => 'nullable|string'
                    ]
                ],
                'test_html' => [
                    'method' => 'POST',
                    'url' => '/api/v1/communication/email-test/test-html',
                    'description' => 'Test d\'envoi d\'email HTML',
                    'params' => [
                        'to' => 'required|email'
                    ]
                ],
                'test_attachments' => [
                    'method' => 'POST',
                    'url' => '/api/v1/communication/email-test/test-attachments',
                    'description' => 'Test d\'envoi avec pièces jointes',
                    'params' => [
                        'to' => 'required|email',
                        'file_path' => 'required|string'
                    ]
                ],
                'test_bulk' => [
                    'method' => 'POST',
                    'url' => '/api/v1/communication/email-test/test-bulk',
                    'description' => 'Test d\'envoi en masse',
                    'params' => [
                        'recipients' => 'required|array|max:10'
                    ]
                ],
                'test_template' => [
                    'method' => 'POST',
                    'url' => '/api/v1/communication/email-test/test-template',
                    'description' => 'Test d\'envoi avec template',
                    'params' => [
                        'to' => 'required|email',
                        'template_code' => 'required|string'
                    ]
                ],
                'test_connection' => [
                    'method' => 'GET',
                    'url' => '/api/v1/communication/email-test/test-connection',
                    'description' => 'Tester la connexion Brevo'
                ],
                'get_providers' => [
                    'method' => 'GET',
                    'url' => '/api/v1/communication/email-test/providers',
                    'description' => 'Lister les providers disponibles'
                ]
            ],
            'config' => [
                'default_provider' => config('communication.channels.email.default_provider'),
                'brevo_enabled' => config('communication.email_providers.brevo.enabled'),
                'smtp_enabled' => config('communication.email_providers.smtp.enabled')
            ]
        ], 200);
    }

    /**
     * Test d'envoi simple
     *
     * POST /api/v1/communication/email-test/test-simple
     */
    public function testSimple(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'to' => 'required|email',
                'subject' => 'nullable|string',
                'message' => 'nullable|string',
                'provider' => 'nullable|string|in:brevo,smtp'
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse('Validation échouée', $validator->errors(), 422);
            }

            $to = $request->input('to');
            $subject = $request->input('subject', 'Test Email - ASNEC ERP');
            $message = $request->input('message', 'Ceci est un email de test envoyé depuis l\'interface de test ASNEC ERP.');

            $options = [
                'content_type' => 'text',
                'tags' => ['test', 'exploitation'],
                'provider' => $request->input('provider', 'brevo')
            ];

            $result = $this->emailManager->send($to, $subject, $message, $options);

            if ($result['success']) {
                return $this->sendSuccessResponse(
                    'Email de test envoyé avec succès',
                    $result['data'],
                    200
                );
            } else {
                return $this->sendErrorResponse(
                    'Échec de l\'envoi',
                    $result,
                    500
                );
            }

        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Test d'envoi HTML
     *
     * POST /api/v1/communication/email-test/test-html
     */
    public function testHtml(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'to' => 'required|email',
                'provider' => 'nullable|string|in:brevo,smtp'
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse('Validation échouée', $validator->errors(), 422);
            }

            $htmlMessage = '
                <html>
                <body style="font-family: Arial, sans-serif; padding: 20px;">
                    <div style="max-width: 600px; margin: 0 auto; border: 1px solid #ddd; border-radius: 8px; padding: 30px;">
                        <h1 style="color: #3498db; text-align: center;">Email de Test HTML</h1>
                        <p>Bonjour,</p>
                        <p>Ceci est un <strong>email de test HTML</strong> envoyé depuis l\'interface de test ASNEC ERP.</p>

                        <div style="background-color: #ecf0f1; padding: 15px; border-radius: 4px; margin: 20px 0;">
                            <h3 style="color: #2c3e50; margin-top: 0;">Fonctionnalités testées :</h3>
                            <ul>
                                <li>✅ Formatage HTML</li>
                                <li>✅ Styles CSS inline</li>
                                <li>✅ Liens cliquables</li>
                                <li>✅ Images (si ajoutées)</li>
                            </ul>
                        </div>

                        <p style="text-align: center; margin-top: 30px;">
                            <a href="https://asnec.cg" style="background-color: #3498db; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px;">
                                Visiter notre site
                            </a>
                        </p>

                        <p style="margin-top: 30px; font-size: 12px; color: #7f8c8d; text-align: center;">
                            Email généré le ' . now()->format('d/m/Y à H:i:s') . '<br>
                            ASNEC ERP - Module Communication
                        </p>
                    </div>
                </body>
                </html>
            ';

            $options = [
                'content_type' => 'html',
                'tags' => ['test', 'html', 'exploitation'],
                'track_opens' => true,
                'track_clicks' => true,
                'provider' => $request->input('provider', 'brevo')
            ];

            $result = $this->emailManager->send(
                $request->input('to'),
                'Test Email HTML - ASNEC ERP',
                $htmlMessage,
                $options
            );

            if ($result['success']) {
                return $this->sendSuccessResponse(
                    'Email HTML de test envoyé avec succès',
                    $result['data'],
                    200
                );
            } else {
                return $this->sendErrorResponse(
                    'Échec de l\'envoi',
                    $result,
                    500
                );
            }

        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Test d'envoi en masse
     *
     * POST /api/v1/communication/email-test/test-bulk
     */
    public function testBulk(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'recipients' => 'required|array|min:2|max:10',
                'recipients.*' => 'required|email',
                'provider' => 'nullable|string|in:brevo,smtp'
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse('Validation échouée', $validator->errors(), 422);
            }

            $recipients = $request->input('recipients');

            $message = '
                <html>
                <body style="font-family: Arial, sans-serif;">
                    <div style="max-width: 600px; margin: 0 auto; padding: 20px;">
                        <h2 style="color: #3498db;">Test d\'envoi en masse</h2>
                        <p>Ceci est un email de test envoyé à plusieurs destinataires simultanément.</p>
                        <p><strong>Nombre total de destinataires :</strong> ' . count($recipients) . '</p>
                        <p><small>Envoyé le ' . now()->format('d/m/Y à H:i:s') . '</small></p>
                    </div>
                </body>
                </html>
            ';

            $options = [
                'content_type' => 'html',
                'tags' => ['test', 'bulk', 'exploitation'],
                'batch_size' => 5,
                'provider' => $request->input('provider', 'brevo')
            ];

            $result = $this->emailManager->sendBulk(
                $recipients,
                'Test Email en Masse - ASNEC ERP',
                $message,
                $options
            );

            if ($result['success']) {
                return $this->sendSuccessResponse(
                    'Emails en masse envoyés avec succès',
                    $result['data'],
                    200
                );
            } else {
                return $this->sendErrorResponse(
                    'Échec de l\'envoi en masse',
                    $result,
                    500
                );
            }

        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Tester la connexion Brevo
     *
     * GET /api/v1/communication/email-test/test-connection
     */
    public function testConnection(Request $request): JsonResponse
    {
        try {
            $provider = $request->query('provider', 'brevo');

            $result = $this->emailManager->testConnection($provider);

            if ($result['success']) {
                return $this->sendSuccessResponse(
                    'Connexion réussie au provider ' . $provider,
                    $result['data'],
                    200
                );
            } else {
                return $this->sendErrorResponse(
                    'Échec de la connexion',
                    $result,
                    500
                );
            }

        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Lister les providers disponibles
     *
     * GET /api/v1/communication/email-test/providers
     */
    public function getProviders(): JsonResponse
    {
        try {
            $result = $this->emailManager->getAvailableProviders();

            return $this->sendSuccessResponse(
                'Providers email disponibles',
                $result['data'],
                200
            );

        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Test complet de toutes les fonctionnalités
     *
     * GET /api/v1/communication/email-test/test-all
     */
    public function testAll(Request $request): JsonResponse
    {
        try {
            $testEmail = $request->query('email');

            if (!$testEmail || !filter_var($testEmail, FILTER_VALIDATE_EMAIL)) {
                return $this->sendErrorResponse(
                    'Email de test requis',
                    ['message' => 'Ajoutez ?email=votre@email.com à l\'URL'],
                    400
                );
            }

            $results = [];

            // Test 1: Connexion
            $results['test_connection'] = $this->emailManager->testConnection('brevo');

            // Test 2: Email simple
            $results['test_simple'] = $this->emailManager->send(
                $testEmail,
                'Test 1/4 - Email Simple',
                'Test d\'email simple en mode texte',
                ['content_type' => 'text', 'tags' => ['test_complet'], 'provider' => 'brevo']
            );

            // Test 3: Email HTML
            $results['test_html'] = $this->emailManager->send(
                $testEmail,
                'Test 2/4 - Email HTML',
                '<h2>Test HTML</h2><p>Ceci est un <strong>test HTML</strong></p>',
                ['content_type' => 'html', 'tags' => ['test_complet'], 'provider' => 'brevo']
            );

            // Test 4: Email avec tracking
            $results['test_tracking'] = $this->emailManager->send(
                $testEmail,
                'Test 3/4 - Email avec Tracking',
                '<h2>Test avec Tracking</h2><p>Cet email a le tracking activé</p>',
                [
                    'content_type' => 'html',
                    'track_opens' => true,
                    'track_clicks' => true,
                    'tags' => ['test_complet', 'tracking'],
                    'provider' => 'brevo'
                ]
            );

            $successCount = collect($results)->filter(fn($r) => $r['success'] ?? false)->count();
            $totalTests = count($results);

            return $this->sendSuccessResponse(
                "Tests complets terminés: {$successCount}/{$totalTests} réussis",
                [
                    'summary' => [
                        'total_tests' => $totalTests,
                        'successful' => $successCount,
                        'failed' => $totalTests - $successCount,
                        'success_rate' => round(($successCount / $totalTests) * 100, 2) . '%'
                    ],
                    'detailed_results' => $results,
                    'test_email' => $testEmail,
                    'timestamp' => now()->toISOString()
                ],
                200
            );

        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
