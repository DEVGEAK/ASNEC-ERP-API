<?php
namespace Asnec\Communication\App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Asnec\Communication\App\Jobs\SendSmsJob;
use Illuminate\Support\Facades\Log;

class SmsExampleController extends Controller
{
    /**
     * Exemple d'envoi de SMS direct
     */
    public function sendDirect(Request $request)
    {
        $request->validate([
            'phone' => 'required|string',
            'message' => 'required|string',
        ]);

        SendSmsJob::dispatchSms(
            $request->input('phone'),
            $request->input('message'),
            ['priority' => $request->input('priority', 'normal')],
            auth()->id()
        );

        return response()->json(['success' => true, 'message' => 'SMS en cours d\'envoi']);
    }

    /**
     * Exemple d'envoi de SMS via template
     */
    public function sendTemplate(Request $request)
    {
        $request->validate([
            'phone' => 'required|string',
            'template_code' => 'required|string',
            'variables' => 'array',
        ]);

        SendSmsJob::dispatchTemplate(
            $request->input('phone'),
            $request->input('template_code'),
            $request->input('variables', []),
            ['priority' => $request->input('priority', 'normal')],
            auth()->id()
        );

        return response()->json(['success' => true, 'message' => 'SMS template en cours d\'envoi']);
    }

    /**
     * Index de démo
     */
    public function index()
    {
        return response()->json([
            'message' => 'Bienvenue sur la démo SMS du module communication',
            'routes' => [
                'POST /api/v1/communication/sms/send-direct',
                'POST /api/v1/communication/sms/send-template'
            ],
            'test_data' => [
                'phone_numbers' => [
                    '065700695', // Numéro français de test
                    //'+1234567890',  // Numéro US de test
                    '+242064289839',   // Numéro français sans indicatif
                    //'0123456789'    // Numéro de test générique
                ],
                'templates_available' => [
                    'appointment_reminder' => [
                        'description' => 'Rappel de rendez-vous',
                        'variables' => ['patient_name', 'appointment_date', 'doctor_name']
                    ],
                    'exam_result' => [
                        'description' => 'Résultats d\'examens disponibles',
                        'variables' => ['patient_name', 'exam_type', 'pickup_date']
                    ],
                    'prescription_ready' => [
                        'description' => 'Ordonnance prête',
                        'variables' => ['patient_name', 'pharmacy_name', 'pickup_time']
                    ]
                ],
                'example_requests' => [
                    'send_direct' => [
                        'url' => '/api/v1/communication/sms/send-direct',
                        'method' => 'POST',
                        'body' => [
                            'phone' => '+33612345678',
                            'message' => 'Test SMS direct - Votre rendez-vous est confirmé pour demain à 14h.',
                            'priority' => 'normal'
                        ]
                    ],
                    'send_template' => [
                        'url' => '/api/v1/communication/sms/send-template',
                        'method' => 'POST',
                        'body' => [
                            'phone' => '+33612345678',
                            'template_code' => 'appointment_reminder',
                            'variables' => [
                                'patient_name' => 'Jean Dupont',
                                'appointment_date' => '15/12/2024 à 14h00',
                                'doctor_name' => 'Dr. Martin'
                            ],
                            'priority' => 'high'
                        ]
                    ]
                ]
            ]
        ]);
    }

    /**
     * Test rapide avec données prédéfinies
     */
    public function testQuick()
    {
        // Test SMS direct
        SendSmsJob::dispatchSms(
            '064289839',
            'Test SMS automatique - Module Communication ASNEC HEALTH - ' . now()->format('H:i:s'),
            ['priority' => 'normal'],
            auth()->id()
        );

        // Test SMS template
        SendSmsJob::dispatchTemplate(
            '064289839',
            'appointment_reminder',
            [
                'patient_name' => 'Test Patient',
                'appointment_date' => now()->addDay()->format('d/m/Y à H:i'),
                'doctor_name' => 'Dr. Test'
            ],
            ['priority' => 'normal'],
            auth()->id()
        );

        return response()->json([
            'success' => true,
            'message' => 'Tests SMS envoyés automatiquement',
            'tests_sent' => [
                'SMS direct vers 064289839',
                'SMS template "appointment_reminder" vers 064289839'
            ],
            'note' => 'Vérifiez les logs et la queue pour voir les résultats'
        ]);
    }
}
