<?php

namespace Asnec\Communication\App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Asnec\Communication\App\Jobs\WirepickSmsJob;
use Asnec\Communication\App\Services\Providers\Sms\WirepickProvider;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Exception;

class WirepickTestController extends Controller
{
    /**
     * Page d'accueil des tests WirePick
     */
    public function index()
    {
        return view('communication::wirepick-test', [
            'templates' => config('asnec-communication.templates', []),
            'provider_info' => (new WirepickProvider())->getProviderInfo()
        ]);
    }

    /**
     * Test d'envoi SMS simple via WirePick
     */
    public function testSimpleSms(Request $request)
    {
        $request->validate([
            'phone' => 'required|string',
            'message' => 'required|string|max:160',
        ]);

        try {
            WirepickSmsJob::dispatchSms(
                $request->input('phone'),
                $request->input('message'),
                ['priority' => $request->input('priority', 'normal')],
                auth()->id()
            );

            return response()->json([
                'success' => true,
                'message' => 'SMS simple envoyé en queue via WirePick',
                'phone' => $this->maskPhone($request->input('phone')),
                'message_length' => strlen($request->input('message'))
            ]);

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Test d'envoi SMS template via WirePick
     */
    public function testTemplateSms(Request $request)
    {
        $request->validate([
            'phone' => 'required|string',
            'template_code' => 'required|string',
            'variables' => 'array',
        ]);

        try {
            WirepickSmsJob::dispatchTemplate(
                $request->input('phone'),
                $request->input('template_code'),
                $request->input('variables', []),
                ['priority' => $request->input('priority', 'normal')],
                auth()->id()
            );

            return response()->json([
                'success' => true,
                'message' => 'SMS template envoyé en queue via WirePick',
                'phone' => $this->maskPhone($request->input('phone')),
                'template_code' => $request->input('template_code'),
                'variables' => $request->input('variables', [])
            ]);

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Test d'envoi SMS Flash (urgent) via WirePick
     */
    public function testFlashSms(Request $request)
    {
        $request->validate([
            'phone' => 'required|string',
            'message' => 'required|string|max:160',
        ]);

        try {
            WirepickSmsJob::dispatchFlash(
                $request->input('phone'),
                $request->input('message'),
                auth()->id()
            );

            return response()->json([
                'success' => true,
                'message' => 'SMS Flash envoyé en queue via WirePick',
                'phone' => $this->maskPhone($request->input('phone')),
                'message_length' => strlen($request->input('message')),
                'type' => 'flash_sms'
            ]);

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Test d'envoi SMS planifié via WirePick
     */
    public function testScheduledSms(Request $request)
    {
        $request->validate([
            'phone' => 'required|string',
            'template_code' => 'required|string',
            'variables' => 'array',
            'scheduled_at' => 'required|date|after:now',
        ]);

        try {
            $scheduledAt = Carbon::parse($request->input('scheduled_at'));

            WirepickSmsJob::dispatchScheduled(
                $request->input('phone'),
                $request->input('template_code'),
                $request->input('variables', []),
                $scheduledAt,
                ['priority' => $request->input('priority', 'normal')],
                auth()->id()
            );

            return response()->json([
                'success' => true,
                'message' => 'SMS planifié envoyé en queue via WirePick',
                'phone' => $this->maskPhone($request->input('phone')),
                'template_code' => $request->input('template_code'),
                'scheduled_at' => $scheduledAt->toISOString(),
                'variables' => $request->input('variables', [])
            ]);

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Test d'envoi SMS urgent via WirePick
     */
    public function testUrgentSms(Request $request)
    {
        $request->validate([
            'phone' => 'required|string',
            'template_code' => 'required|string',
            'variables' => 'array',
        ]);

        try {
            WirepickSmsJob::dispatchUrgent(
                $request->input('phone'),
                $request->input('template_code'),
                $request->input('variables', []),
                auth()->id()
            );

            return response()->json([
                'success' => true,
                'message' => 'SMS urgent envoyé en queue via WirePick',
                'phone' => $this->maskPhone($request->input('phone')),
                'template_code' => $request->input('template_code'),
                'priority' => 'urgent',
                'variables' => $request->input('variables', [])
            ]);

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Test de connexion WirePick
     */
    public function testConnection()
    {
        try {
            $provider = new WirepickProvider();
            $result = $provider->testConnection();

            return response()->json([
                'success' => true,
                'message' => 'Test de connexion WirePick',
                'result' => $result
            ]);

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Test de solde WirePick
     */
    public function testBalance()
    {
        try {
            $provider = new WirepickProvider();
            $result = $provider->getBalance();

            return response()->json([
                'success' => true,
                'message' => 'Solde WirePick',
                'result' => $result
            ]);

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Test complet avec tous les types d'envoi
     */
    public function testAllTypes()
    {
        try {
            $testPhone = '237612345678'; // Numéro de test
            $userId = auth()->id();

            // 1. SMS simple
            WirepickSmsJob::dispatchSms(
                $testPhone,
                'Test SMS simple ASNEC Health - ' . now()->format('H:i:s'),
                ['priority' => 'normal'],
                $userId
            );

            // 2. SMS template
            WirepickSmsJob::dispatchTemplate(
                $testPhone,
                'appointment_reminder',
                [
                    'date' => now()->addDay()->format('d/m/Y'),
                    'heure' => '14:30',
                    'medecin' => 'Dr. Test',
                    'structure' => 'CSI Akwa',
                    'telephone' => '237612345678'
                ],
                ['priority' => 'normal'],
                $userId
            );

            // 3. SMS Flash
            WirepickSmsJob::dispatchFlash(
                $testPhone,
                'URGENCE: Test message flash ASNEC Health',
                $userId
            );

            // 4. SMS planifié (dans 2 minutes)
            WirepickSmsJob::dispatchScheduled(
                $testPhone,
                'vaccination_reminder',
                [
                    'enfant' => 'Marie',
                    'date' => now()->addDay()->format('d/m/Y'),
                    'heure' => '09:00',
                    'structure' => 'CSI Akwa'
                ],
                now()->addMinutes(2),
                ['priority' => 'normal'],
                $userId
            );

            // 5. SMS urgent
            WirepickSmsJob::dispatchUrgent(
                $testPhone,
                'emergency_alert',
                [
                    'message_urgence' => 'Test urgence ASNEC Health',
                    'structure' => 'CSI Akwa',
                    'telephone_urgence' => '237612345678'
                ],
                $userId
            );

            return response()->json([
                'success' => true,
                'message' => 'Tests WirePick envoyés en queue',
                'tests_sent' => [
                    'SMS simple vers ' . $this->maskPhone($testPhone),
                    'SMS template "appointment_reminder" vers ' . $this->maskPhone($testPhone),
                    'SMS Flash vers ' . $this->maskPhone($testPhone),
                    'SMS planifié "vaccination_reminder" vers ' . $this->maskPhone($testPhone) . ' (dans 2 min)',
                    'SMS urgent "emergency_alert" vers ' . $this->maskPhone($testPhone)
                ],
                'note' => 'Vérifiez les logs et la queue pour voir les résultats'
            ]);

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Exemples d'utilisation pour différents scénarios ASNEC Health
     */
    public function examples()
    {
        $examples = [
            'rendez_vous' => [
                'title' => 'Rendez-vous et Consultations',
                'examples' => [
                    [
                        'name' => 'Confirmation RDV',
                        'template' => 'appointment_confirmation',
                        'variables' => [
                            'date' => '15/12/2024',
                            'heure' => '14:30',
                            'medecin' => 'Dr. Mbarga',
                            'structure' => 'CSI Akwa',
                            'telephone' => '237612345678'
                        ]
                    ],
                    [
                        'name' => 'Rappel RDV',
                        'template' => 'appointment_reminder',
                        'variables' => [
                            'date' => '16/12/2024',
                            'heure' => '09:00',
                            'medecin' => 'Dr. Mbarga',
                            'structure' => 'CSI Akwa'
                        ]
                    ]
                ]
            ],
            'vaccination' => [
                'title' => 'Vaccinations',
                'examples' => [
                    [
                        'name' => 'Rappel Vaccination',
                        'template' => 'vaccination_reminder',
                        'variables' => [
                            'enfant' => 'Marie',
                            'date' => '20/12/2024',
                            'heure' => '09:00',
                            'structure' => 'CSI Akwa'
                        ]
                    ],
                    [
                        'name' => 'Campagne Vaccination',
                        'template' => 'vaccination_campaign',
                        'variables' => [
                            'type_vaccin' => 'COVID-19',
                            'date_debut' => '20/12/2024',
                            'date_fin' => '25/12/2024',
                            'structure' => 'CSI Akwa'
                        ]
                    ]
                ]
            ],
            'urgences' => [
                'title' => 'Urgences et Alertes',
                'examples' => [
                    [
                        'name' => 'Alerte Urgence',
                        'template' => 'emergency_alert',
                        'variables' => [
                            'message_urgence' => 'Patient en détresse respiratoire',
                            'structure' => 'CSI Akwa',
                            'telephone_urgence' => '237612345678'
                        ]
                    ],
                    [
                        'name' => 'Alerte Épidémie',
                        'template' => 'outbreak_alert',
                        'variables' => [
                            'maladie' => 'Choléra',
                            'symptomes' => 'Diarrhée, vomissements, déshydratation',
                            'structure' => 'CSI Akwa'
                        ]
                    ]
                ]
            ],
            'campagnes' => [
                'title' => 'Campagnes de Santé',
                'examples' => [
                    [
                        'name' => 'Dépistage VIH',
                        'template' => 'screening_campaign',
                        'variables' => [
                            'maladie' => 'VIH',
                            'date_debut' => '20/12/2024',
                            'date_fin' => '25/12/2024',
                            'structure' => 'CSI Akwa',
                            'telephone' => '237612345678'
                        ]
                    ],
                    [
                        'name' => 'Vaccination Enfants',
                        'template' => 'vaccination_campaign_children',
                        'variables' => [
                            'date_debut' => '20/12/2024',
                            'date_fin' => '25/12/2024',
                            'structure' => 'CSI Akwa'
                        ]
                    ]
                ]
            ]
        ];

        return response()->json([
            'success' => true,
            'message' => 'Exemples d\'utilisation WirePick ASNEC Health',
            'examples' => $examples
        ]);
    }

    /**
     * Masquer le numéro de téléphone
     */
    private function maskPhone(string $phone): string
    {
        if (strlen($phone) <= 4) {
            return str_repeat('*', strlen($phone));
        }
        return substr($phone, 0, 2) . str_repeat('*', strlen($phone) - 4) . substr($phone, -2);
    }
} 