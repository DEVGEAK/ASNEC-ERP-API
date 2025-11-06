<?php

namespace Asnec\Communication\App\Services;

use Asnec\Communication\App\Models\CommunicationLog;
use Asnec\Communication\App\Jobs\SendEmailJob;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;

class EmailService
{
    protected EmailManager $emailManager;
    protected TemplateService $templateService;

    public function __construct(EmailManager $emailManager, TemplateService $templateService)
    {
        $this->emailManager = $emailManager;
        $this->templateService = $templateService;
    }

    /**
     * Envoyer un email simple
     *
     * @param array $data
     * @return array
     */
    public function sendEmail(array $data): array
    {
        try {
            DB::beginTransaction();

            // Log pour déboguer les pièces jointes
            Log::info('EmailService::sendEmail - Pièces jointes reçues', [
                'has_attachments' => !empty($data['attachments']),
                'attachments_count' => is_array($data['attachments'] ?? []) ? count($data['attachments']) : 0,
                'attachments_type' => !empty($data['attachments']) ? gettype($data['attachments'][0] ?? null) : null,
            ]);

            // Préparer les options d'envoi
            $options = [
                'content_type' => $data['content_type'] ?? 'html',
                'cc' => $data['cc'] ?? [],
                'bcc' => $data['bcc'] ?? [],
                'attachments' => $this->handleAttachments($data['attachments'] ?? []),
            ];

            // Remplacer les variables si un lead_id est fourni
            if (!empty($data['lead_id'])) {
                $variables = $this->getLeadVariables($data['lead_id']);
                $data['subject'] = $this->replaceVariables($data['subject'], $variables);
                $data['body'] = $this->replaceVariables($data['body'], $variables);
            }

            // Créer le log de communication
            $log = $this->createCommunicationLog([
                'type' => 'email',
                'recipient' => $data['to'],
                'subject' => $data['subject'],
                'message' => $data['body'],
                'lead_id' => $data['lead_id'] ?? null,
                'status' => 'pending',
            ]);

            // Dispatcher le job d'envoi asynchrone (comme pour SMS)
            // Utiliser afterResponse() pour exécuter après l'envoi de la réponse HTTP
            // Cela évite de bloquer la requête tout en garantissant l'exécution
            // afterResponse() fonctionne avec sync et peut être utilisé avec database si configuré
            Log::info('EmailService::sendEmail - Dispatch job asynchrone', [
                'email' => $data['to'],
                'subject' => $data['subject'],
                'log_id' => $log->id
            ]);

            // Toujours utiliser afterResponse() pour ne pas bloquer la requête HTTP
            // Le job sera exécuté après l'envoi de la réponse au client
            SendEmailJob::dispatch([
                'email' => $data['to'],
                'subject' => $data['subject'],
                'message' => $data['body'],
                'options' => $options,
                'log_id' => $log->id,
                'lead_id' => $data['lead_id'] ?? null,
            ])->afterResponse();
            
            Log::info('EmailService::sendEmail - Job dispatché avec afterResponse (non-bloquant)');

            DB::commit();

            return [
                'success' => true,
                'message' => 'Email ajouté à la file d\'envoi',
                'log_id' => $log->id,
                'data' => [
                    'to' => $data['to'],
                    'subject' => $data['subject'],
                    'status' => 'queued',
                ],
            ];
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de l\'envoi d\'email: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Envoyer un email avec template
     *
     * @param array $data
     * @return array
     */
    public function sendTemplateEmail(array $data): array
    {
        try {
            // Récupérer le template
            $template = $this->getTemplate($data['template']);

            if (!$template) {
                throw new Exception("Template '{$data['template']}' introuvable");
            }

            // Préparer les variables
            $variables = $data['variables'] ?? [];

            // Ajouter les variables du lead si fourni
            if (!empty($data['lead_id'])) {
                $leadVariables = $this->getLeadVariables($data['lead_id']);
                $variables = array_merge($leadVariables, $variables);
            }

            // Remplacer les variables dans le template
            $subject = $this->replaceVariables($template['subject'], $variables);
            $body = $this->replaceVariables($template['body'], $variables);

            // Appeler sendEmail avec les données du template
            return $this->sendEmail([
                'to' => $data['to'],
                'subject' => $subject,
                'body' => $body,
                'lead_id' => $data['lead_id'] ?? null,
                'content_type' => 'html',
                'cc' => $data['cc'] ?? [],
                'bcc' => $data['bcc'] ?? [],
                'attachments' => $data['attachments'] ?? [],
            ]);
        } catch (Exception $e) {
            Log::error('Erreur lors de l\'envoi d\'email avec template: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Récupérer l'historique des emails
     *
     * @param array $filters
     * @return array
     */
    public function getEmailLogs(array $filters): array
    {
        $query = CommunicationLog::where('type', 'email');

        if (!empty($filters['lead_id'])) {
            $query->where('lead_id', $filters['lead_id']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['from_date'])) {
            $query->where('created_at', '>=', $filters['from_date']);
        }

        if (!empty($filters['to_date'])) {
            $query->where('created_at', '<=', $filters['to_date']);
        }

        $limit = $filters['limit'] ?? 50;

        return $query->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get()
            ->toArray();
    }

    /**
     * Récupérer le statut d'un email
     *
     * @param int $id
     * @return array
     */
    public function getEmailStatus($id): array
    {
        $log = CommunicationLog::findOrFail($id);

        return [
            'id' => $log->id,
            'status' => $log->status,
            'recipient' => $log->recipient,
            'subject' => $log->subject,
            'sent_at' => $log->sent_at,
            'error' => $log->error_message,
            'metadata' => $log->metadata,
        ];
    }

    /**
     * Récupérer les templates disponibles
     *
     * @return array
     */
    public function getAvailableTemplates(): array
    {
        return [
            [
                'id' => 'first_contact',
                'name' => 'Première prise de contact',
                'subject' => 'Prise de contact - {{entreprise}}',
                'category' => 'prospection',
                'description' => 'Email de première prise de contact avec un prospect',
            ],
            [
                'id' => 'follow_up',
                'name' => 'Suivi après réunion',
                'subject' => 'Suite à notre échange - {{entreprise}}',
                'category' => 'suivi',
                'description' => 'Email de suivi après une réunion',
            ],
            [
                'id' => 'proposal',
                'name' => 'Envoi de proposition',
                'subject' => 'Proposition commerciale - {{entreprise}}',
                'category' => 'commercial',
                'description' => 'Email d\'envoi d\'une proposition commerciale',
            ],
            [
                'id' => 'reminder',
                'name' => 'Relance prospect',
                'subject' => 'Relance - {{entreprise}}',
                'category' => 'relance',
                'description' => 'Email de relance d\'un prospect sans réponse',
            ],
            [
                'id' => 'thank_you',
                'name' => 'Remerciement',
                'subject' => 'Merci pour votre confiance',
                'category' => 'relation',
                'description' => 'Email de remerciement après signature',
            ],
        ];
    }

    /**
     * Tester la connexion SMTP
     *
     * @return array
     */
    public function testSmtpConnection(): array
    {
        try {
            // Tester l'envoi d'un email de test
            $testEmail = config('mail.from.address');

            if (!$testEmail) {
                throw new Exception('Adresse email d\'expéditeur non configurée');
            }

            $result = $this->emailManager->send(
                $testEmail,
                'Test de connexion SMTP',
                'Ceci est un email de test pour vérifier la configuration SMTP.',
                ['content_type' => 'text']
            );

            return [
                'success' => $result['success'] ?? false,
                'message' => $result['success']
                    ? 'Connexion SMTP réussie'
                    : 'Échec de la connexion SMTP',
                'details' => $result,
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Erreur de connexion SMTP',
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Créer un log de communication
     *
     * @param array $data
     * @return CommunicationLog
     */
    protected function createCommunicationLog(array $data): CommunicationLog
    {
        return CommunicationLog::create([
            'channel' => 'email',
            'type' => $data['type'] ?? 'email',
            'provider' => 'smtp',
            'recipient' => $data['recipient'],
            'subject' => $data['subject'] ?? null,
            'message' => $data['message'],
            'status' => $data['status'],
            'lead_id' => $data['lead_id'] ?? null,
            'user_id' => Auth::id() ?? 1,
            'created_by' => Auth::id() ?? 1,
            'metadata' => json_encode([
                'user_agent' => request()->userAgent() ?? 'Unknown',
                'ip' => request()->ip() ?? '127.0.0.1',
            ]),
        ]);
    }

    /**
     * Récupérer les variables d'un lead
     *
     * @param int $leadId
     * @return array
     */
    protected function getLeadVariables(int $leadId): array
    {
        try {
            $lead = \Asnec\Crm\App\Models\Lead::with(['agents.personne'])->find($leadId);

            if (!$lead) {
                return [];
            }

            $commercial = $lead->agents->first();

            return [
                'nom' => $lead->nom_complet ?? '',
                'prenom' => $lead->prenom ?? '',
                'nom_complet' => $lead->nom_complet ?? '',
                'email' => $lead->email ?? '',
                'telephone' => $lead->telephone ?? '',
                'entreprise' => $lead->entreprise ?? '',
                'fonction' => $lead->fonction ?? '',
                'commercial' => $commercial ? ($commercial->personne->prenom . ' ' . $commercial->personne->nom) : '',
                'date' => now()->format('d/m/Y'),
                'heure' => now()->format('H:i'),
            ];
        } catch (Exception $e) {
            Log::warning('Impossible de récupérer les variables du lead: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Remplacer les variables dans un texte
     *
     * @param string $text
     * @param array $variables
     * @return string
     */
    protected function replaceVariables(string $text, array $variables): string
    {
        foreach ($variables as $key => $value) {
            $text = str_replace('{{' . $key . '}}', $value, $text);
        }

        return $text;
    }

    /**
     * Gérer les pièces jointes
     *
     * @param array $attachments
     * @return array
     */
    protected function handleAttachments(array $attachments): array
    {
        $processedAttachments = [];

        Log::info('EmailService::handleAttachments - Traitement des pièces jointes', [
            'count' => count($attachments),
        ]);

        foreach ($attachments as $index => $attachment) {
            if ($attachment instanceof \Illuminate\Http\UploadedFile) {
                try {
                    // Stocker le fichier temporairement
                    $path = $attachment->store('email_attachments', 'public');

                    $processedAttachments[] = [
                        'path' => storage_path('app/public/' . $path),
                        'name' => $attachment->getClientOriginalName(),
                        'mime' => $attachment->getMimeType(),
                    ];

                    Log::info("EmailService::handleAttachments - Fichier traité #{$index}", [
                        'name' => $attachment->getClientOriginalName(),
                        'size' => $attachment->getSize(),
                        'mime' => $attachment->getMimeType(),
                        'stored_path' => $path,
                    ]);
                } catch (\Exception $e) {
                    Log::error("EmailService::handleAttachments - Erreur traitement fichier #{$index}", [
                        'error' => $e->getMessage(),
                        'file_name' => $attachment->getClientOriginalName(),
                    ]);
                }
            } else {
                Log::warning("EmailService::handleAttachments - Fichier invalide #{$index}", [
                    'type' => gettype($attachment),
                    'is_array' => is_array($attachment),
                ]);
            }
        }

        Log::info('EmailService::handleAttachments - Pièces jointes traitées', [
            'processed_count' => count($processedAttachments),
        ]);

        return $processedAttachments;
    }

    /**
     * Récupérer un template par son ID
     *
     * @param string $templateId
     * @return array|null
     */
    protected function getTemplate(string $templateId): ?array
    {
        $templates = [
            'first_contact' => [
                'subject' => 'Prise de contact - {{entreprise}}',
                'body' => '<p>Bonjour {{nom}},</p>
<p>Je me permets de vous contacter concernant {{entreprise}}.</p>
<p>Nous proposons des solutions qui pourraient vous intéresser. Seriez-vous disponible pour un échange téléphonique cette semaine ?</p>
<p>Cordialement,<br>{{commercial}}</p>',
            ],
            'follow_up' => [
                'subject' => 'Suite à notre échange - {{entreprise}}',
                'body' => '<p>Bonjour {{nom}},</p>
<p>Suite à notre échange du {{date}}, je reviens vers vous comme convenu.</p>
<p>Avez-vous pu prendre connaissance des éléments que nous avons évoqués ?</p>
<p>Je reste à votre disposition pour toute question.</p>
<p>Cordialement,<br>{{commercial}}</p>',
            ],
            'proposal' => [
                'subject' => 'Proposition commerciale - {{entreprise}}',
                'body' => '<p>Bonjour {{nom}},</p>
<p>Comme convenu, vous trouverez ci-joint notre proposition commerciale adaptée aux besoins de {{entreprise}}.</p>
<p>N\'hésitez pas à me contacter pour toute précision ou question.</p>
<p>Cordialement,<br>{{commercial}}</p>',
            ],
            'reminder' => [
                'subject' => 'Relance - {{entreprise}}',
                'body' => '<p>Bonjour {{nom}},</p>
<p>Je me permets de revenir vers vous concernant notre dernière proposition.</p>
<p>Avez-vous eu l\'occasion d\'en prendre connaissance ? Je reste disponible pour échanger.</p>
<p>Cordialement,<br>{{commercial}}</p>',
            ],
            'thank_you' => [
                'subject' => 'Merci pour votre confiance',
                'body' => '<p>Bonjour {{nom}},</p>
<p>Je tenais à vous remercier pour votre confiance.</p>
<p>Nous sommes ravis de débuter cette collaboration avec {{entreprise}} et mettons tout en œuvre pour votre satisfaction.</p>
<p>Cordialement,<br>{{commercial}}</p>',
            ],
        ];

        return $templates[$templateId] ?? null;
    }
}
