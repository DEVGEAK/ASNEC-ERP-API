<?php
namespace Asnec\Communication\App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Asnec\Communication\App\Jobs\SendCampaignJob;
use Asnec\Communication\App\Models\CommunicationCampaign;
use Illuminate\Support\Facades\Log;

class CampaignExampleController extends Controller
{
    /**
     * Lancer une campagne d'exemple
     */
    public function launch(Request $request)
    {
        $request->validate([
            'campaign_id' => 'required|integer|exists:communication_campaigns,id',
        ]);

        $campaign = CommunicationCampaign::findOrFail($request->input('campaign_id'));
        $recipients = $campaign->recipients ?? [];
        $batchSize = $campaign->batch_size ?? 50;
        $delay = $campaign->delay_between_batches ?? 30;

        SendCampaignJob::dispatchCampaign(
            $campaign->id,
            $recipients,
            $batchSize,
            $delay
        );

        return response()->json(['success' => true, 'message' => 'Campagne en cours de lancement']);
    }

    /**
     * Statistiques d'une campagne
     */
    public function stats(Request $request)
    {
        $request->validate([
            'campaign_id' => 'required|integer|exists:communication_campaigns,id',
        ]);

        $stats = SendCampaignJob::getCampaignStatistics($request->input('campaign_id'));
        return response()->json($stats);
    }

    /**
     * Index de démo
     */
    public function index()
    {
        return response()->json([
            'message' => 'Bienvenue sur la démo Campagne du module communication',
            'routes' => [
                'POST /api/v1/communication/campaign/launch',
                'GET /api/v1/communication/campaign/stats',
                'GET /api/v1/communication/campaign/test-quick'
            ],
            'test_data' => [
                'sample_campaigns' => [
                    'campaign_1' => [
                        'id' => 1,
                        'name' => 'Rappel Vaccination COVID-19',
                        'description' => 'Campagne de rappel pour la 3ème dose',
                        'channel' => 'sms',
                        'template_code' => 'vaccination_reminder',
                        'total_recipients' => 150,
                        'status' => 'scheduled'
                    ],
                    'campaign_2' => [
                        'id' => 2,
                        'name' => 'Résultats Examens Disponibles',
                        'description' => 'Notification des résultats d\'examens',
                        'channel' => 'email',
                        'template_code' => 'exam_result_ready',
                        'total_recipients' => 75,
                        'status' => 'draft'
                    ]
                ],
                'test_recipients' => [
                    'sms' => [
                        '+33612345678',
                        '+33687654321',
                        '+33611223344',
                        '+33699887766'
                    ],
                    'email' => [
                        'test1@example.com',
                        'test2@example.com',
                        'patient.test@asnec-health.com',
                        'demo@hospital.local'
                    ]
                ],
                'example_requests' => [
                    'launch_campaign' => [
                        'url' => '/api/v1/communication/campaign/launch',
                        'method' => 'POST',
                        'body' => [
                            'campaign_id' => 1
                        ]
                    ],
                    'get_stats' => [
                        'url' => '/api/v1/communication/campaign/stats?campaign_id=1',
                        'method' => 'GET'
                    ]
                ]
            ]
        ]);
    }

    /**
     * Test rapide avec création d'une campagne de test
     */
    public function testQuick()
    {
        try {
            // Créer une campagne de test
            $campaign = CommunicationCampaign::create([
                'name' => 'Test Campagne SMS - ' . now()->format('Y-m-d H:i:s'),
                'description' => 'Campagne de test automatique pour démo',
                'channel' => 'sms',
                'template_code' => 'appointment_reminder',
                'template_variables' => [
                    'patient_name' => 'Patient Test',
                    'appointment_date' => now()->addDay()->format('d/m/Y à 14h00'),
                    'doctor_name' => 'Dr. Test'
                ],
                'recipients' => [
                    '+33612345678',
                    '+33687654321',
                    '+33611223344'
                ],
                'total_recipients' => 3,
                'status' => 'scheduled',
                'batch_size' => 2,
                'delay_between_batches' => 10,
                'requires_approval' => false,
                'created_by' => auth()->id()
            ]);

            // Lancer la campagne
            SendCampaignJob::dispatchCampaign(
                $campaign->id,
                $campaign->recipients,
                $campaign->batch_size,
                $campaign->delay_between_batches
            );

            return response()->json([
                'success' => true,
                'message' => 'Campagne de test créée et lancée automatiquement',
                'campaign' => [
                    'id' => $campaign->id,
                    'name' => $campaign->name,
                    'recipients_count' => $campaign->total_recipients,
                    'recipients' => $campaign->recipients,
                    'status' => $campaign->status
                ],
                'note' => 'Vérifiez les logs et la queue pour voir les résultats. Utilisez /campaign/stats?campaign_id=' . $campaign->id . ' pour les statistiques.'
            ]);

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'message' => 'Erreur lors de la création de la campagne de test'
            ], 500);
        }
    }
} 