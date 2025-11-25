<?php

namespace Asnec\Communication\App\Services;

use Asnec\Communication\App\Models\CommunicationLog;
use Asnec\Communication\App\Models\EmailConfiguration;
use Asnec\Communication\App\Models\EmailTemplate;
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
            $attachments = $data['attachments'] ?? [];
            Log::info('EmailService::sendEmail - Pièces jointes reçues', [
                'has_attachments' => !empty($attachments),
                'attachments_count' => is_array($attachments) ? count($attachments) : 0,
                'attachments_type' => !empty($attachments) && is_array($attachments) ? gettype($attachments[0] ?? null) : null,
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

            // Wrapper le body avec header et footer de la configuration
            $data['body'] = $this->wrapEmailBody($data['body']);

            // Créer le log de communication
            $log = $this->createCommunicationLog([
                'type' => 'email',
                'recipient' => $data['to'],
                'subject' => $data['subject'],
                'message' => $data['body'],
                'lead_id' => $data['lead_id'] ?? null,
                'opportunite_id' => $data['opportunite_id'] ?? null,
                'status' => 'pending',
            ]);

            // Enregistrer dans l'historique du lead si applicable
            if (!empty($data['lead_id'])) {
                $lead = \Asnec\Crm\App\Models\Lead::find($data['lead_id']);
                if ($lead) {
                    $lead->date_derniere_interaction = now();
                    $lead->saveQuietly();
                }

                \Asnec\Crm\App\Models\HistoriqueLead::log(
                    $data['lead_id'],
                    'email_sent',
                    "Email envoyé : " . $data['subject'],
                    [
                        'entity_type' => 'email',
                        'recipient' => $data['to'],
                        'subject' => $data['subject'],
                        'log_id' => $log->id,
                    ]
                );
            }

            // Enregistrer dans l'historique de l'opportunité si applicable
            if (!empty($data['opportunite_id'])) {
                $description = "Email envoyé : " . $data['subject'];
                
                \Asnec\Crm\App\Models\HistoriqueOpportunite::log(
                    $data['opportunite_id'],
                    'email_sent',
                    null,
                    null,
                    null,
                    [
                        'entity_type' => 'email',
                        'recipient' => $data['to'],
                        'subject' => $data['subject'],
                        'description' => $description,
                        'log_id' => $log->id,
                    ]
                );
            }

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
                'opportunite_id' => $data['opportunite_id'] ?? null,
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

        if (!empty($filters['opportunite_id'])) {
            $query->where('opportunite_id', $filters['opportunite_id']);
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
        $templates = [];
        
        // Récupérer les modèles depuis la base de données
        $dbTemplates = EmailTemplate::where('is_active', true)
            ->orderBy('is_default', 'desc')
            ->orderBy('name', 'asc')
            ->get();
        
        foreach ($dbTemplates as $template) {
            $templates[] = [
                'id' => $template->id,
                'name' => $template->name,
                'subject' => $template->subject,
                'category' => $template->category ?? 'general',
                'description' => $template->description ?? '',
                'is_default' => $template->is_default,
                'usage_count' => $template->usage_count ?? 0,
            ];
        }
        
        // Ajouter les templates codés en dur (pour compatibilité)
        $hardcodedTemplates = [
            [
                'id' => 'first_contact',
                'name' => 'Première prise de contact',
                'subject' => 'Prise de contact - {{entreprise}}',
                'category' => 'prospection',
                'description' => 'Email de première prise de contact avec un prospect',
                'is_default' => false,
                'usage_count' => 0,
            ],
            [
                'id' => 'follow_up',
                'name' => 'Suivi après réunion',
                'subject' => 'Suite à notre échange - {{entreprise}}',
                'category' => 'suivi',
                'description' => 'Email de suivi après une réunion',
                'is_default' => false,
                'usage_count' => 0,
            ],
            [
                'id' => 'proposal',
                'name' => 'Envoi de proposition',
                'subject' => 'Proposition commerciale - {{entreprise}}',
                'category' => 'commercial',
                'description' => 'Email d\'envoi d\'une proposition commerciale',
                'is_default' => false,
                'usage_count' => 0,
            ],
            [
                'id' => 'reminder',
                'name' => 'Relance prospect',
                'subject' => 'Relance - {{entreprise}}',
                'category' => 'relance',
                'description' => 'Email de relance d\'un prospect sans réponse',
                'is_default' => false,
                'usage_count' => 0,
            ],
            [
                'id' => 'thank_you',
                'name' => 'Remerciement',
                'subject' => 'Merci pour votre confiance',
                'category' => 'relation',
                'description' => 'Email de remerciement après signature',
                'is_default' => false,
                'usage_count' => 0,
            ],
        ];
        
        // Fusionner les templates de la base de données avec les templates codés en dur
        $templates = array_merge($templates, $hardcodedTemplates);
        
        return $templates;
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
            'opportunite_id' => $data['opportunite_id'] ?? null,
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
     * Récupérer un template par son ID ou code
     *
     * @param string|int $templateId
     * @return array|null
     */
    protected function getTemplate($templateId): ?array
    {
        // Si c'est un ID numérique, chercher dans la base de données
        if (is_numeric($templateId)) {
            $template = EmailTemplate::find($templateId);
            if ($template && $template->is_active) {
                // Incrémenter le compteur d'utilisation
                $template->incrementUsage();
                
                return [
                    'subject' => $template->subject,
                    'body' => $template->content,
                ];
            }
        }
        
        // Sinon, chercher par nom dans la base de données
        $template = EmailTemplate::where('name', $templateId)
            ->where('is_active', true)
            ->first();
        
        if ($template) {
            // Incrémenter le compteur d'utilisation
            $template->incrementUsage();
            
            return [
                'subject' => $template->subject,
                'body' => $template->content,
            ];
        }
        
        // Fallback vers les templates codés en dur (pour compatibilité)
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

    /**
     * Wrapper le body de l'email avec header et footer de la configuration
     *
     * @param string $body
     * @return string
     */
    protected function wrapEmailBody(string $body): string
    {
        $config = EmailConfiguration::getActive();
        
        if (!$config) {
            // Si aucune configuration, retourner le body tel quel
            return $body;
        }

        // Construire le header
        $header = $this->buildEmailHeader($config);
        
        // Construire le footer
        $footer = $this->buildEmailFooter($config);
        
        // Déterminer la largeur de la page
        $pageWidthType = $config->page_width_type ?? 'centered';
        $pageWidth = $config->page_width ?? 600;
        
        $tableWidth = '100%';
        $tableStyle = 'width: 100%;';
        
        if ($pageWidthType === 'centered') {
            $tableWidth = $pageWidth . 'px';
            $tableStyle = 'width: ' . $pageWidth . 'px; max-width: 100%;';
        } elseif ($pageWidthType === 'full_width') {
            $tableWidth = '100%';
            $tableStyle = 'width: 100%;';
        } elseif ($pageWidthType === 'custom' && $pageWidth) {
            $tableWidth = $pageWidth . 'px';
            $tableStyle = 'width: ' . $pageWidth . 'px; max-width: 100%;';
        }
        
        // Alignement du contenu
        $contentTextAlign = $config->content_text_align ?? 'left';
        $contentPaddingTop = $config->content_padding_top ?? 30;
        $contentPaddingBottom = $config->content_padding_bottom ?? 30;
        $contentPaddingLeft = $config->content_padding_left ?? 30;
        $contentPaddingRight = $config->content_padding_right ?? 30;
        
        $contentStyle = sprintf(
            'padding: %dpx %dpx %dpx %dpx; background-color: #ffffff; text-align: %s;',
            $contentPaddingTop,
            $contentPaddingRight,
            $contentPaddingBottom,
            $contentPaddingLeft,
            $contentTextAlign
        );
        
        // Wrapper le body dans une structure HTML complète
        $html = '<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email</title>
</head>
<body style="margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f5f5f5;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f5f5f5; padding: 20px 0;">
        <tr>
            <td align="center">
                <table width="' . $tableWidth . '" cellpadding="0" cellspacing="0" style="' . $tableStyle . ' background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    ' . $header . '
                    <tr>
                        <td style="' . $contentStyle . '">
                            ' . $body . '
                        </td>
                    </tr>
                    ' . $footer . '
                </table>
            </td>
        </tr>
    </table>
</body>
</html>';

        return $html;
    }

    /**
     * Construire le header de l'email
     *
     * @param EmailConfiguration $config
     * @return string
     */
    protected function buildEmailHeader(EmailConfiguration $config): string
    {
        $bgColor = $config->header_background_color ?? '#7F1D1D';
        $textColor = $config->header_text_color ?? '#FFFFFF';
        $logoUrl = $config->logo_url;
        $logoAlt = $config->logo_alt ?? 'Logo';
        $headerContent = $config->header_content;
        
        // Padding du header
        $headerPaddingTop = $config->header_padding_top ?? 30;
        $headerPaddingBottom = $config->header_padding_bottom ?? 30;
        $headerPaddingLeft = $config->header_padding_left ?? 30;
        $headerPaddingRight = $config->header_padding_right ?? 30;
        
        // Hauteur du header (optionnel)
        $headerHeight = $config->header_height ? 'height: ' . $config->header_height . 'px;' : '';
        
        $headerStyle = sprintf(
            'background-color: %s; color: %s; padding: %dpx %dpx %dpx %dpx; text-align: center; %s',
            $bgColor,
            $textColor,
            $headerPaddingTop,
            $headerPaddingRight,
            $headerPaddingBottom,
            $headerPaddingLeft,
            $headerHeight
        );

        $html = '<tr>
            <td style="' . $headerStyle . '">';
        
        if ($logoUrl) {
            $html .= '<img src="' . htmlspecialchars($logoUrl) . '" alt="' . htmlspecialchars($logoAlt) . '" style="max-width: 200px; height: auto; margin-bottom: 20px;">';
        }
        
        if ($headerContent) {
            $html .= '<div style="color: ' . $textColor . ';">' . $headerContent . '</div>';
        } elseif ($config->company_name) {
            $html .= '<h1 style="margin: 0; color: ' . $textColor . '; font-size: 24px; font-weight: bold;">' . htmlspecialchars($config->company_name) . '</h1>';
        }
        
        $html .= '</td>
        </tr>';

        return $html;
    }

    /**
     * Construire le footer de l'email
     *
     * @param EmailConfiguration $config
     * @return string
     */
    protected function buildEmailFooter(EmailConfiguration $config): string
    {
        $bgColor = $config->footer_background_color ?? '#F3F4F6';
        $textColor = $config->footer_text_color ?? '#6B7280';
        $footerContent = $config->footer_content;
        
        // Padding du footer
        $footerPaddingTop = $config->footer_padding_top ?? 30;
        $footerPaddingBottom = $config->footer_padding_bottom ?? 30;
        $footerPaddingLeft = $config->footer_padding_left ?? 30;
        $footerPaddingRight = $config->footer_padding_right ?? 30;
        
        // Hauteur du footer (optionnel)
        $footerHeight = $config->footer_height ? 'height: ' . $config->footer_height . 'px;' : '';
        
        $footerStyle = sprintf(
            'background-color: %s; color: %s; padding: %dpx %dpx %dpx %dpx; font-size: 12px; %s',
            $bgColor,
            $textColor,
            $footerPaddingTop,
            $footerPaddingRight,
            $footerPaddingBottom,
            $footerPaddingLeft,
            $footerHeight
        );

        $html = '<tr>
            <td style="' . $footerStyle . '">';
        
        if ($footerContent) {
            $html .= '<div style="color: ' . $textColor . ';">' . $footerContent . '</div>';
        } else {
            // Footer par défaut avec les informations de l'entreprise
            $html .= '<div style="text-align: center; color: ' . $textColor . ';">';
            
            if ($config->company_name) {
                $html .= '<p style="margin: 0 0 10px 0; font-weight: bold; color: ' . $textColor . ';">' . htmlspecialchars($config->company_name) . '</p>';
            }
            
            $companyInfo = [];
            if ($config->company_address) {
                $companyInfo[] = htmlspecialchars($config->company_address);
            }
            if ($config->company_phone) {
                $companyInfo[] = 'Tél: ' . htmlspecialchars($config->company_phone);
            }
            if ($config->company_email) {
                $companyInfo[] = 'Email: ' . htmlspecialchars($config->company_email);
            }
            if ($config->company_website) {
                $companyInfo[] = '<a href="' . htmlspecialchars($config->company_website) . '" style="color: ' . $textColor . ';">' . htmlspecialchars($config->company_website) . '</a>';
            }
            
            if (!empty($companyInfo)) {
                $html .= '<p style="margin: 0 0 10px 0; color: ' . $textColor . ';">' . implode(' | ', $companyInfo) . '</p>';
            }
            
            // Réseaux sociaux
            $socialLinks = [];
            if ($config->social_facebook) {
                $socialLinks[] = '<a href="' . htmlspecialchars($config->social_facebook) . '" style="color: ' . $textColor . '; text-decoration: none; margin: 0 5px;">Facebook</a>';
            }
            if ($config->social_twitter) {
                $socialLinks[] = '<a href="' . htmlspecialchars($config->social_twitter) . '" style="color: ' . $textColor . '; text-decoration: none; margin: 0 5px;">Twitter</a>';
            }
            if ($config->social_linkedin) {
                $socialLinks[] = '<a href="' . htmlspecialchars($config->social_linkedin) . '" style="color: ' . $textColor . '; text-decoration: none; margin: 0 5px;">LinkedIn</a>';
            }
            if ($config->social_instagram) {
                $socialLinks[] = '<a href="' . htmlspecialchars($config->social_instagram) . '" style="color: ' . $textColor . '; text-decoration: none; margin: 0 5px;">Instagram</a>';
            }
            
            if (!empty($socialLinks)) {
                $html .= '<p style="margin: 10px 0 0 0; color: ' . $textColor . ';">' . implode(' | ', $socialLinks) . '</p>';
            }
            
            $html .= '</div>';
        }
        
        $html .= '</td>
        </tr>';

        return $html;
    }

    /**
     * Récupérer les templates de proposition commerciale depuis la configuration active
     */
    public function getPropositionTemplates(): array
    {
        $config = EmailConfiguration::getActive();

        if (!$config) {
            return [
                'subject' => 'Proposition Commerciale - {code_opportunite}{code_tiers}',
                'body' => "Bonjour {nom_complet}{raison_sociale},\n\nVeuillez trouver ci-joint notre proposition commerciale.\n\nCordialement"
            ];
        }

        return [
            'subject' => $config->proposition_email_subject ?: 'Proposition Commerciale - {code_opportunite}{code_tiers}',
            'body' => $config->proposition_email_body ?: "Bonjour {nom_complet}{raison_sociale},\n\nVeuillez trouver ci-joint notre proposition commerciale.\n\nCordialement"
        ];
    }

    /**
     * Remplacer les variables dans un template
     */
    public function replaceTemplateVariables(string $template, array $variables): string
    {
        foreach ($variables as $key => $value) {
            $template = str_replace('{' . $key . '}', $value ?? '', $template);
        }

        return $template;
    }
}
