<?php

/**
 * ==========================================================================
 * HELPERS SMS CONSOLIDÉS - ASNEC HEALTH
 * ==========================================================================
 *
 * FICHIER UNIQUE contenant toutes les fonctions SMS
 *
 * @author DevProsper
 * @version 1.1.0
 * @created 2025-06-28
 *
 * ==========================================================================
 */

use Asnec\Communication\App\Jobs\SendSmsJob;
use Asnec\Communication\App\Jobs\SendSmsTemplateJob;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

// ==========================================================================
// CLASSE PRINCIPALE SmsDispatcher
// ==========================================================================

if (!class_exists('SmsDispatcher')) {
    /**
     * Classe principale pour la gestion des envois SMS
     *
     * Cette classe utilise le pattern Builder pour permettre un chaînage fluide
     * des méthodes et une configuration flexible des envois SMS.
     * Elle gère différents types de messages (urgents, rappels, confirmations)
     * avec un système de queues priorisées.
     */
    class SmsDispatcher
    {
        // Propriétés pour le contexte d'envoi
        private ?int $userId = null;        // ID de l'utilisateur qui envoie le SMS (pour logging)
        private ?string $reference = null;  // Référence unique pour traçabilité (ex: RDV_123)
        private array $options = [];        // Options personnalisées (retry, encoding, etc.)

        /**
         * Constructeur - Initialise avec l'utilisateur connecté
         *
         * Récupère automatiquement l'ID de l'utilisateur Laravel connecté
         * pour associer les envois SMS à un utilisateur dans les logs
         */
        public function __construct()
        {
            $this->userId = auth()->id();
        }

        /**
         * Définir l'utilisateur pour le logging
         *
         * Permet de spécifier un utilisateur différent de celui connecté
         * Utile pour les envois automatiques ou administrateurs
         *
         * @param int|null $userId ID de l'utilisateur ou null pour système
         * @return self Pour chaînage des méthodes
         *
         * Exemples:
         * sms()->asUser(1)->send($phone, $message);           // En tant qu'admin
         * sms()->asUser($doctorId)->urgent($phone, $message); // En tant que médecin
         * sms()->asUser(null)->emergency($phone, $message);   // Système automatique
         */
        public function asUser(?int $userId): self
        {
            $this->userId = $userId;
            return $this;
        }

        /**
         * Définir une référence personnalisée
         *
         * Ajoute un identifiant unique pour tracer et regrouper les SMS
         * Très utile pour lier les SMS à des entités métier
         *
         * @param string $reference Identifiant unique
         * @return self Pour chaînage des méthodes
         *
         * Exemples:
         * sms()->withReference('RDV_2025_001234')->appointmentReminder($phone, $data);
         * sms()->withReference('PAY_FACT_5678')->paymentConfirmation($phone, $data);
         * sms()->withReference('CAMPAGNE_COVID_2025')->campaign($phones, $template, $data);
         */
        public function withReference(string $reference): self
        {
            $this->reference = $reference;
            return $this;
        }

        /**
         * Ajouter des options personnalisées
         *
         * Permet d'ajouter des configurations spécifiques :
         * - max_attempts : nombre de tentatives
         * - retry_delay : délai entre tentatives
         * - track_delivery : suivi de livraison
         * - encoding : encodage du message
         *
         * @param array $options Tableau d'options
         * @return self Pour chaînage des méthodes
         *
         * Exemples:
         * sms()->withOptions(['max_attempts' => 5])->urgent($phone, $message);
         * sms()->withOptions(['track_delivery' => true])->send($phone, $message);
         * sms()->withOptions(['encoding' => 'utf8'])->send($phone, $messageAvecAccents);
         */
        public function withOptions(array $options): self
        {
            $this->options = array_merge($this->options, $options);
            return $this;
        }

        /**
         * Envoyer un SMS simple
         *
         * Méthode principale pour l'envoi immédiat de SMS
         * Place le message dans la queue appropriée selon la priorité
         *
         * @param string $recipient Numéro de téléphone (format international recommandé)
         * @param string $message Contenu du SMS
         * @param string $priority Priorité: 'urgent', 'high', 'normal', 'low'
         * @return self Pour chaînage des méthodes
         * @throws Exception Si erreur d'envoi
         *
         * Exemples:
         * sms()->send('+242064289839', 'Votre consultation est confirmée.');
         * sms()->send($phone, 'Résultats disponibles', 'high');
         * sms()->send($phone, 'Newsletter mensuelle', 'low');
         */
        public function send(string $recipient, string $message, string $priority = 'normal'): self
        {
            try {
                // Fusion des options avec la priorité
                $options = array_merge($this->options, ['priority' => $priority]);

                // Création et mise en queue du job SMS
                dispatch(new SendSmsJob(
                    $recipient,
                    $message,
                    $options,
                    $this->userId,
                    $this->reference
                ))->onQueue($this->getQueue($priority)); // Queue selon priorité

                // Logging pour traçabilité (numéro masqué pour confidentialité)
                Log::info('SMS Helper - Envoi dispatché', [
                    'recipient' => $this->maskPhone($recipient),
                    'priority' => $priority,
                    'queue' => $this->getQueue($priority),
                    'user_id' => $this->userId
                ]);

                // Réinitialisation de l'état pour éviter la pollution entre envois
                $this->resetState();
                return $this;

            } catch (Exception $e) {
                // Logging d'erreur avec détails
                Log::error('SMS Helper - Erreur send', [
                    'recipient' => $this->maskPhone($recipient),
                    'error' => $e->getMessage()
                ]);
                throw $e; // Re-lance l'exception pour gestion niveau supérieur
            }
        }

        /**
         * Envoyer un SMS avec délai
         *
         * Programme l'envoi d'un SMS à un moment futur
         * Utilise le système de delayed jobs de Laravel
         *
         * @param string $recipient Numéro de téléphone
         * @param string $message Contenu du SMS
         * @param int $minutes Délai d'envoi en minutes
         * @param string $priority Priorité du message
         * @return self Pour chaînage des méthodes
         *
         * Exemples:
         * sms()->sendLater($phone, 'RDV dans 2h', 120);                    // Rappel 2h avant
         * sms()->sendLater($phone, 'Comment allez-vous ?', 1440, 'low');   // Suivi 24h après
         * sms()->sendLater($phone, 'Prenez vos médicaments', 480, 'high'); // Rappel 8h après
         */
        public function sendLater(string $recipient, string $message, int $minutes, string $priority = 'normal'): self
        {
            try {
                $options = array_merge($this->options, ['priority' => $priority]);

                // Création du job avec délai calculé
                dispatch(new SendSmsJob(
                    $recipient,
                    $message,
                    $options,
                    $this->userId,
                    $this->reference
                ))->delay(now()->addMinutes($minutes))->onQueue($this->getQueue($priority));

                Log::info('SMS Helper - Envoi délayé dispatché', [
                    'recipient' => $this->maskPhone($recipient),
                    'minutes' => $minutes,
                    'priority' => $priority
                ]);

                $this->resetState();
                return $this;

            } catch (Exception $e) {
                Log::error('SMS Helper - Erreur sendLater', [
                    'recipient' => $this->maskPhone($recipient),
                    'error' => $e->getMessage()
                ]);
                throw $e;
            }
        }

        /**
         * Envoyer un SMS urgent
         *
         * Raccourci pour envoyer un message avec priorité maximale
         * Utilise la queue 'sms-urgent' pour traitement immédiat
         *
         * @param string $recipient Numéro de téléphone
         * @param string $message Message urgent
         * @return self Pour chaînage des méthodes
         *
         * Exemples:
         * sms()->urgent($phone, 'URGENT: Contactez votre médecin');
         * sms()->urgent($phone, 'RDV reporté à 16h au lieu de 14h');
         * sms()->urgent($phone, 'Évitez le quartier X - épidémie');
         */
        public function urgent(string $recipient, string $message): self
        {
            return $this->send($recipient, $message, 'urgent');
        }

        /**
         * Envoyer un SMS de faible priorité
         *
         * Raccourci pour messages informatifs non urgents
         * Utilise la queue 'sms-low' pour traitement différé
         *
         * @param string $recipient Numéro de téléphone
         * @param string $message Message informatif
         * @return self Pour chaînage des méthodes
         *
         * Exemples:
         * sms()->low($phone, 'Nouvelles heures: 8h-17h');
         * sms()->low($phone, 'Conseil santé: Buvez 1.5L d\'eau/jour');
         * sms()->low($phone, 'Sondage satisfaction: bit.ly/avis');
         */
        public function low(string $recipient, string $message): self
        {
            return $this->send($recipient, $message, 'low');
        }

        /**
         * Rappel de rendez-vous
         *
         * Envoie un rappel automatique de RDV médical avec template prédéfini
         * Validation stricte des données requises
         *
         * @param string $recipient Numéro du patient
         * @param array $data Données du RDV (date, heure, médecin, structure)
         * @param int $hoursBeforeRdv Heures avant le RDV pour envoyer le rappel
         * @return self Pour chaînage des méthodes
         * @throws InvalidArgumentException Si données manquantes
         *
         * Exemples:
         * // Rappel standard 24h avant
         * sms()->appointmentReminder('+242064289839', [
         *     'date' => '29/06/2025',
         *     'heure' => '10h30',
         *     'medecin' => 'Dr. Martin',
         *     'structure' => 'CSI Central'
         * ]);
         *
         * // Rappel rapproché 2h avant
         * sms()->appointmentReminder($phone, $rdvData, 2);
         *
         * // Rappel immédiat (jour J)
         * sms()->appointmentReminder($phone, $rdvData, 0);
         */
        public function appointmentReminder(string $recipient, array $data, int $hoursBeforeRdv = 24): self
        {
            try {
                // Validation des champs obligatoires
                $this->validateData($data, ['date', 'heure', 'medecin', 'structure']);

                // Calcul du délai d'envoi
                $delay = $hoursBeforeRdv > 0 ? now()->addHours($hoursBeforeRdv) : now();
                $options = array_merge($this->options, ['priority' => 'high']);

                // Utilisation d'un template spécialisé
                dispatch(new SendSmsTemplateJob(
                    $recipient,
                    'appointment_reminder', // Template prédéfini
                    $data,
                    $options,
                    $this->userId,
                    $this->reference ?? 'appointment_reminder' // Référence par défaut
                ))->delay($delay)->onQueue('sms-high');

                Log::info('SMS Helper - Rappel RDV dispatché', [
                    'recipient' => $this->maskPhone($recipient),
                    'hours_before' => $hoursBeforeRdv
                ]);

                $this->resetState();
                return $this;

            } catch (Exception $e) {
                Log::error('SMS Helper - Erreur appointmentReminder', [
                    'recipient' => $this->maskPhone($recipient),
                    'error' => $e->getMessage()
                ]);
                throw $e;
            }
        }

        /**
         * Confirmation de rendez-vous
         *
         * Confirme immédiatement un RDV pris avec toutes les infos
         * Priorité élevée pour assurer réception rapide
         *
         * @param string $recipient Numéro du patient
         * @param array $data Données complètes du RDV + téléphone structure
         * @return self Pour chaînage des méthodes
         *
         * Exemples:
         * sms()->appointmentConfirmation('+242064289839', [
         *     'date' => '30/06/2025',
         *     'heure' => '14h15',
         *     'medecin' => 'Dr. Ange Makaya',
         *     'structure' => 'CSI Bacongo',
         *     'telephone' => '064289840'
         * ]);
         */
        public function appointmentConfirmation(string $recipient, array $data): self
        {
            try {
                // Validation incluant le téléphone de la structure
                $this->validateData($data, ['date', 'heure', 'medecin', 'structure', 'telephone']);

                $options = array_merge($this->options, ['priority' => 'high']);

                dispatch(new SendSmsTemplateJob(
                    $recipient,
                    'appointment_confirmation',
                    $data,
                    $options,
                    $this->userId,
                    $this->reference ?? 'appointment_confirmation'
                ))->onQueue('sms-high');

                Log::info('SMS Helper - Confirmation RDV dispatchée', [
                    'recipient' => $this->maskPhone($recipient)
                ]);

                $this->resetState();
                return $this;

            } catch (Exception $e) {
                Log::error('SMS Helper - Erreur appointmentConfirmation', [
                    'recipient' => $this->maskPhone($recipient),
                    'error' => $e->getMessage()
                ]);
                throw $e;
            }
        }

        /**
         * Rappel de vaccination
         *
         * Rappel spécialisé pour les vaccinations d'enfants
         * Gestion du délai en jours (plus approprié pour vaccinations)
         *
         * @param string $recipient Numéro du parent/tuteur
         * @param array $data Données vaccination (enfant, date, heure, structure)
         * @param int $daysBefore Jours avant vaccination pour envoyer rappel
         * @return self Pour chaînage des méthodes
         *
         * Exemples:
         * sms()->vaccinationReminder('+242064289839', [
         *     'enfant' => 'Grâce MOKOKO',
         *     'date' => '02/07/2025',
         *     'heure' => '08h30',
         *     'structure' => 'CSI Moungali'
         * ], 1); // Rappel 1 jour avant
         */
        public function vaccinationReminder(string $recipient, array $data, int $daysBefore = 1): self
        {
            try {
                $this->validateData($data, ['enfant', 'date', 'heure', 'structure']);

                // Délai en jours plutôt qu'heures
                $delay = $daysBefore > 0 ? now()->addDays($daysBefore) : now();
                $options = array_merge($this->options, ['priority' => 'normal']);

                dispatch(new SendSmsTemplateJob(
                    $recipient,
                    'vaccination_reminder',
                    $data,
                    $options,
                    $this->userId,
                    $this->reference ?? 'vaccination_reminder'
                ))->delay($delay)->onQueue('sms');

                $this->resetState();
                return $this;

            } catch (Exception $e) {
                Log::error('SMS Helper - Erreur vaccinationReminder', [
                    'recipient' => $this->maskPhone($recipient),
                    'error' => $e->getMessage()
                ]);
                throw $e;
            }
        }

        /**
         * Confirmation de paiement
         *
         * Confirme immédiatement un paiement avec référence
         * Priorité élevée pour rassurer le patient rapidement
         *
         * @param string $recipient Numéro du patient
         * @param array $data Données paiement (montant, reference, structure)
         * @return self Pour chaînage des méthodes
         *
         * Exemples:
         * sms()->paymentConfirmation('+242064289839', [
         *     'montant' => '15 000 FCFA',
         *     'reference' => 'PAY001234',
         *     'structure' => 'CSI Central'
         * ]);
         */
        public function paymentConfirmation(string $recipient, array $data): self
        {
            try {
                $this->validateData($data, ['montant', 'reference', 'structure']);

                $options = array_merge($this->options, ['priority' => 'high']);

                dispatch(new SendSmsTemplateJob(
                    $recipient,
                    'payment_confirmation',
                    $data,
                    $options,
                    $this->userId,
                    $this->reference ?? 'payment_confirmation'
                ))->onQueue('sms-high');

                $this->resetState();
                return $this;

            } catch (Exception $e) {
                Log::error('SMS Helper - Erreur paymentConfirmation', [
                    'recipient' => $this->maskPhone($recipient),
                    'error' => $e->getMessage()
                ]);
                throw $e;
            }
        }

        /**
         * Message d'urgence
         *
         * Envoie un message d'urgence médicale avec numéro de contact
         * Priorité maximale et queue urgente pour traitement immédiat
         *
         * @param string $recipient Numéro du patient/contact
         * @param string $message Message d'urgence personnalisé
         * @param string $structure Nom de la structure émettrice
         * @param string|null $telephoneUrgence Numéro d'urgence (défaut: +242999)
         * @return self Pour chaînage des méthodes
         *
         * Exemples:
         * sms()->emergency($phone, 'Contractions fortes, saignements', 'Maternité Centrale');
         * sms()->emergency($phone, 'Fièvre élevée enfant', 'CSI Pédiatrique', '+242064289850');
         * sms()->emergency($phone, 'Résultats critiques', 'Laboratoire', '+242999');
         */
        public function emergency(string $recipient, string $message, string $structure, ?string $telephoneUrgence = null): self
        {
            try {
                // Données standardisées pour template d'urgence
                $data = [
                    'message' => $message,
                    'structure' => $structure,
                    'telephone_urgence' => $telephoneUrgence ?? '+242999' // Numéro d'urgence national
                ];

                $options = array_merge($this->options, ['priority' => 'urgent']);

                dispatch(new SendSmsTemplateJob(
                    $recipient,
                    'maternal_emergency', // Template spécialisé urgence
                    $data,
                    $options,
                    $this->userId,
                    $this->reference ?? 'emergency'
                ))->onQueue('sms-urgent'); // Queue prioritaire

                $this->resetState();
                return $this;

            } catch (Exception $e) {
                Log::error('SMS Helper - Erreur emergency', [
                    'recipient' => $this->maskPhone($recipient),
                    'error' => $e->getMessage()
                ]);
                throw $e;
            }
        }

        /**
         * Campagne SMS
         *
         * Envoie un même message template à plusieurs destinataires
         * Espacement automatique pour éviter la surcharge des queues
         *
         * @param array $recipients Liste des numéros de téléphone
         * @param string $template Nom du template à utiliser
         * @param array $data Données communes pour le template
         * @param string $priority Priorité des messages
         * @param int $delayBetweenSms Délai en secondes entre chaque SMS
         * @return self Pour chaînage des méthodes
         *
         * Exemples:
         * // Campagne prévention paludisme
         * $phones = ['+242064289839', '+242064289840'];
         * sms()->campaign($phones, 'prevention_paludisme', [
         *     'saison' => 'saison des pluies',
         *     'structure' => 'Ministère Santé'
         * ], 'normal', 5);
         *
         * // Alerte épidémie urgente
         * sms()->campaign($allContacts, 'alerte_epidemie', [
         *     'maladie' => 'méningite',
         *     'zone' => 'quartier Bacongo'
         * ], 'urgent', 1);
         */
        public function campaign(array $recipients, string $template, array $data, string $priority = 'normal', int $delayBetweenSms = 2): self
        {
            try {
                // Vérification liste non vide
                if (empty($recipients)) {
                    Log::warning('Campagne SMS : aucun destinataire');
                    return $this;
                }

                $options = array_merge($this->options, ['priority' => $priority]);
                $queue = $this->getQueue($priority);

                // Envoi espacé pour chaque destinataire
                foreach ($recipients as $index => $recipient) {
                    // Délai progressif : 0s, 2s, 4s, 6s...
                    $delay = now()->addSeconds($index * $delayBetweenSms);

                    dispatch(new SendSmsTemplateJob(
                        $recipient,
                        $template,
                        $data,
                        $options,
                        $this->userId,
                        $this->reference ?? "campaign_{$template}" // Référence auto-générée
                    ))->delay($delay)->onQueue($queue);
                }

                Log::info('Campagne SMS dispatchée', [
                    'template' => $template,
                    'recipients_count' => count($recipients),
                    'priority' => $priority
                ]);

                $this->resetState();
                return $this;

            } catch (Exception $e) {
                Log::error('SMS Helper - Erreur campaign', [
                    'template' => $template,
                    'error' => $e->getMessage()
                ]);
                throw $e;
            }
        }

        // ==========================================================================
        // MÉTHODES UTILITAIRES PRIVÉES
        // ==========================================================================

        /**
         * Détermine la queue selon la priorité
         *
         * Mapping priorité → nom de queue Laravel
         * Les queues urgentes sont traitées en premier
         *
         * @param string $priority Niveau de priorité
         * @return string Nom de la queue
         */
        private function getQueue(string $priority): string
        {
            return match($priority) {
                'urgent' => 'sms-urgent',  // Traitement immédiat
                'high' => 'sms-high',      // Priorité élevée
                'normal' => 'sms',         // Queue standard
                'low' => 'sms-low',        // Traitement différé
                default => 'sms'           // Fallback
            };
        }

        /**
         * Valide la présence des champs requis
         *
         * Vérifie que toutes les données obligatoires sont présentes
         * Lance une exception explicite si des champs manquent
         *
         * @param array $data Données à valider
         * @param array $requiredFields Champs obligatoires
         * @throws InvalidArgumentException Si champs manquants
         */
        private function validateData(array $data, array $requiredFields): void
        {
            $missing = array_diff($requiredFields, array_keys($data));
            if (!empty($missing)) {
                throw new \InvalidArgumentException(
                    'Champs requis manquants : ' . implode(', ', $missing)
                );
            }
        }

        /**
         * Masque un numéro de téléphone pour les logs
         *
         * Protège la confidentialité en masquant le milieu du numéro
         * Format : +242****39 au lieu de +242064289839
         *
         * @param string $phone Numéro complet
         * @return string Numéro masqué
         */
        private function maskPhone(string $phone): string
        {
            if (strlen($phone) <= 4) {
                return str_repeat('*', strlen($phone));
            }
            // Garde 4 caractères début + 2 caractères fin, masque le milieu
            return substr($phone, 0, 4) . str_repeat('*', strlen($phone) - 6) . substr($phone, -2);
        }

        /**
         * Remet à zéro l'état de l'instance
         *
         * Nettoie les données temporaires après chaque envoi
         * Évite la pollution entre les appels successifs
         */
        private function resetState(): void
        {
            $this->reference = null;
            $this->options = [];
            // Note: userId n'est pas réinitialisé car il peut être réutilisé
        }
    }
}

// ==========================================================================
// FONCTION HELPER PRINCIPALE
// ==========================================================================

if (!function_exists('sms')) {
    /**
     * Point d'entrée principal pour SMS
     *
     * Factory function qui crée une nouvelle instance de SmsDispatcher
     * Permet l'utilisation fluide : sms()->send()
     *
     * @return SmsDispatcher Instance fraîche prête à l'emploi
     *
     * Exemples:
     * sms()->send('+242064289839', 'Hello');
     * sms()->urgent($phone, 'URGENT');
     * sms()->appointmentReminder($phone, $data);
     */
    function sms(): SmsDispatcher
    {
        return new SmsDispatcher();
    }
}

// ==========================================================================
// FONCTIONS HELPER RAPIDES
// ==========================================================================

if (!function_exists('dispatch_sms')) {
    /**
     * Envoyer un SMS simple rapidement
     *
     * Fonction utilitaire pour envoi direct sans instanciation de classe
     * Idéale pour les cas simples sans configuration avancée
     *
     * @param string $recipient Numéro de téléphone
     * @param string $message Contenu du SMS
     * @param string $priority Priorité ('urgent', 'high', 'normal', 'low')
     * @throws Exception Si erreur d'envoi
     *
     * Exemples:
     * dispatch_sms('+242064289839', 'Message simple');
     * dispatch_sms($phone, 'Info importante', 'high');
     * dispatch_sms($phone, 'Newsletter', 'low');
     */
    function dispatch_sms(string $recipient, string $message, string $priority = 'normal'): void
    {
        try {
            // Mapping priorité → queue (identique à la classe)
            $queue = match($priority) {
                'urgent' => 'sms-urgent',
                'high' => 'sms-high',
                'normal' => 'sms',
                'low' => 'sms-low',
                default => 'sms'
            };

            // Dispatch direct sans configuration
            dispatch(new SendSmsJob(
                $recipient,
                $message,
                ['priority' => $priority],
                auth()->id() // Utilisateur connecté
            ))->onQueue($queue);

            // Logging simplifié
            Log::info('dispatch_sms - SMS dispatché', [
                'recipient' => substr($recipient, 0, 4) . '***',
                'priority' => $priority
            ]);

        } catch (Exception $e) {
            Log::error('dispatch_sms - Erreur', [
                'recipient' => substr($recipient, 0, 4) . '***',
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
}

if (!function_exists('dispatch_sms_template')) {
    /**
     * Envoyer un SMS template rapidement
     *
     * Utilise un template prédéfini avec variables
     * Plus simple que la classe pour les cas standards
     *
     * @param string $recipient Numéro de téléphone
     * @param string $template Nom du template
     * @param array $variables Variables pour le template
     * @param string $priority Priorité du message
     * @throws Exception Si erreur d'envoi
     *
     * Exemples:
     * dispatch_sms_template($phone, 'appointment_reminder', [
     *     'date' => '01/07/2025',
     *     'heure' => '10h00',
     *     'medecin' => 'Dr. Congo'
     * ], 'high');
     *
     * dispatch_sms_template($phone, 'welcome_patient', [
     *     'nom' => 'MBONGO Jean',
     *     'structure' => 'CSI Central'
     * ]);
     */
    function dispatch_sms_template(string $recipient, string $template, array $variables, string $priority = 'normal'): void
    {
        try {
            $queue = match($priority) {
                'urgent' => 'sms-urgent',
                'high' => 'sms-high',
                'normal' => 'sms',
                'low' => 'sms-low',
                default => 'sms'
            };

            // Dispatch du job template
            dispatch(new SendSmsTemplateJob(
                $recipient,
                $template,
                $variables,
                ['priority' => $priority],
                auth()->id()
            ))->onQueue($queue);

            Log::info('dispatch_sms_template - SMS dispatché', [
                'recipient' => substr($recipient, 0, 4) . '***',
                'template' => $template,
                'priority' => $priority
            ]);

        } catch (Exception $e) {
            Log::error('dispatch_sms_template - Erreur', [
                'recipient' => substr($recipient, 0, 4) . '***',
                'template' => $template,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
}

if (!function_exists('dispatch_sms_later')) {
    /**
     * Envoyer un SMS avec délai
     *
     * Version simplifiée de sendLater() sans instanciation de classe
     * Utilise le système de delayed jobs de Laravel
     *
     * @param string $recipient Numéro de téléphone
     * @param string $message Contenu du SMS
     * @param int $minutes Délai d'envoi en minutes
     * @param string $priority Priorité du message
     * @throws Exception Si erreur de programmation
     *
     * Exemples:
     * dispatch_sms_later($phone, 'RDV dans 30 min', 30);
     * dispatch_sms_later($phone, 'Suivi post-consultation', 1440, 'low'); // 24h
     * dispatch_sms_later($phone, 'Rappel médicament', 480, 'high'); // 8h
     */
    function dispatch_sms_later(string $recipient, string $message, int $minutes, string $priority = 'normal'): void
    {
        try {
            $queue = match($priority) {
                'urgent' => 'sms-urgent',
                'high' => 'sms-high',
                'normal' => 'sms',
                'low' => 'sms-low',
                default => 'sms'
            };

            // Job avec délai calculé
            dispatch(new SendSmsJob(
                $recipient,
                $message,
                ['priority' => $priority],
                auth()->id()
            ))->delay(now()->addMinutes($minutes))->onQueue($queue);

            Log::info('dispatch_sms_later - SMS délayé dispatché', [
                'recipient' => substr($recipient, 0, 4) . '***',
                'minutes' => $minutes,
                'priority' => $priority
            ]);

        } catch (Exception $e) {
            Log::error('dispatch_sms_later - Erreur', [
                'recipient' => substr($recipient, 0, 4) . '***',
                'minutes' => $minutes,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
}

if (!function_exists('dispatch_sms_urgent')) {
    /**
     * Envoyer un SMS urgent
     *
     * Raccourci pour les messages d'urgence absolue
     * Force la priorité urgent et queue sms-urgent
     *
     * @param string $recipient Numéro de téléphone
     * @param string $message Message urgent
     * @throws Exception Si erreur d'envoi
     *
     * Exemples:
     * dispatch_sms_urgent($phone, 'URGENT: Présentez-vous aux urgences');
     * dispatch_sms_urgent($staff, 'Code rouge - tous au poste');
     * dispatch_sms_urgent($patient, 'Résultats critiques - contactez Dr. Martin');
     */
    function dispatch_sms_urgent(string $recipient, string $message): void
    {
        try {
            // Envoi direct en queue urgente
            dispatch(new SendSmsJob(
                $recipient,
                $message,
                ['priority' => 'urgent'],
                auth()->id()
            ))->onQueue('sms-urgent');

            Log::info('dispatch_sms_urgent - SMS urgent dispatché', [
                'recipient' => substr($recipient, 0, 4) . '***'
            ]);

        } catch (Exception $e) {
            Log::error('dispatch_sms_urgent - Erreur', [
                'recipient' => substr($recipient, 0, 4) . '***',
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
}

/**
 * ==========================================================================
 * EXEMPLES D'USAGE DÉTAILLÉS
 * ==========================================================================
 *
 * ========== USAGE SIMPLE ==========
 *
 * // Envoi immédiat basique
 * sms()->send('+242064289839', 'Hello World');
 *
 * // Messages avec priorité
 * sms()->urgent('+242064289839', 'Message urgent');
 * sms()->low('+242064289839', 'Info générale');
 *
 * // Envoi différé
 * sms()->sendLater('+242064289839', 'Message dans 1h', 60);
 * sms()->sendLater($phone, 'Rappel demain', 1440, 'high');
 *
 * ========== USAGE MÉDICAL SPÉCIALISÉ ==========
 *
 * // Rappel de rendez-vous (24h avant par défaut)
 * sms()->appointmentReminder('+242064289839', [
 *     'date' => '29/06/2025',
 *     'heure' => '10h30',
 *     'medecin' => 'Dr. Martin NKEOUA',
 *     'structure' => 'CSI Central'
 * ], 24);
 *
 * // Rappel rapproché (2h avant)
 * sms()->appointmentReminder($phone, $rdvData, 2);
 *
 * // Confirmation immédiate de RDV
 * sms()->appointmentConfirmation('+242064289839', [
 *     'date' => '30/06/2025',
 *     'heure' => '14h15',
 *     'medecin' => 'Dr. Ange MAKAYA',
 *     'structure' => 'CSI Bacongo',
 *     'telephone' => '064289840'
 * ]);
 *
 * // Rappel de vaccination (1 jour avant par défaut)
 * sms()->vaccinationReminder('+242064289839', [
 *     'enfant' => 'Grâce MOKOKO',
 *     'date' => '02/07/2025',
 *     'heure' => '08h30',
 *     'structure' => 'CSI Moungali'
 * ], 1);
 *
 * // Confirmation de paiement
 * sms()->paymentConfirmation('+242064289839', [
 *     'montant' => '15 000 FCFA',
 *     'reference' => 'PAY001234',
 *     'structure' => 'CSI Central'
 * ]);
 *
 * // Message d'urgence médicale
 * sms()->emergency('+242064289839', 'Contractions fortes, saignements', 'Maternité Centrale');
 * sms()->emergency($phone, 'Fièvre élevée enfant', 'CSI Pédiatrique', '+242064289850');
 *
 * ========== USAGE AVEC CONFIGURATION AVANCÉE ==========
 *
 * // Envoi en tant qu'utilisateur spécifique avec référence
 * sms()->asUser(1)
 *      ->withReference('rdv_123')
 *      ->appointmentReminder('+242064289839', $data);
 *
 * // Avec options personnalisées (retry, tracking, etc.)
 * sms()->withOptions(['max_attempts' => 5, 'track_delivery' => true])
 *      ->urgent($phone, 'Message critique avec suivi');
 *
 * // Configuration complète
 * sms()->asUser($doctorId)
 *      ->withReference('PATIENT_' . $patientId)
 *      ->withOptions(['retry_delay' => 300])
 *      ->appointmentConfirmation($phone, $rdvData);
 *
 * ========== CAMPAGNES SMS ==========
 *
 * // Campagne de prévention
 * $phones = ['+242064289839', '+242064289840', '+242064289841'];
 * sms()->campaign($phones, 'prevention_paludisme', [
 *     'saison' => 'saison des pluies',
 *     'structure' => 'Ministère de la Santé'
 * ], 'normal', 5); // 5 secondes entre chaque SMS
 *
 * // Campagne vaccination urgente
 * $patientsRisque = getPatientsPrioritaires();
 * sms()->withReference('COVID_BOOST_2025')
 *      ->campaign($patientsRisque, 'covid_reminder', [
 *          'lieu' => 'Palais des Sports',
 *          'dates' => 'du 1er au 15 juillet'
 *      ], 'high', 10);
 *
 * // Alerte épidémie (envoi rapide)
 * sms()->campaign($allContacts, 'alerte_epidemie', [
 *     'maladie' => 'méningite',
 *     'zone' => 'quartier Bacongo'
 * ], 'urgent', 1); // 1 seconde entre SMS
 *
 * ========== FONCTIONS HELPER RAPIDES ==========
 *
 * // Pour usage simple sans configuration
 * dispatch_sms('+242064289839', 'Message rapide');
 * dispatch_sms($phone, 'Info importante', 'high');
 *
 * // Template prédéfini
 * dispatch_sms_template('+242064289839', 'appointment_reminder', [
 *     'date' => '01/07/2025',
 *     'heure' => '10h00',
 *     'medecin' => 'Dr. CONGO'
 * ], 'high');
 *
 * // Envoi différé simple
 * dispatch_sms_later('+242064289839', 'Message délayé', 30);
 * dispatch_sms_later($phone, 'Suivi 24h', 1440, 'low');
 *
 * // Urgence absolue
 * dispatch_sms_urgent('+242064289839', 'URGENCE: Contact médecin');
 * dispatch_sms_urgent($staff, 'Alerte code rouge');
 *
 * ========== CAS D'USAGE COMPLETS ==========
 *
 * // 1. Workflow complet rendez-vous
 * $rdvId = 12345;
 * $rdvData = [
 *     'date' => '15/07/2025',
 *     'heure' => '14h30',
 *     'medecin' => 'Dr. MOUKALA',
 *     'structure' => 'CHU Brazzaville',
 *     'telephone' => '064289850'
 * ];
 *
 * // Confirmation immédiate
 * sms()->withReference("RDV_CARDIO_" . $rdvId)
 *      ->appointmentConfirmation($patientPhone, $rdvData);
 *
 * // Rappel automatique 24h avant
 * sms()->withReference("RAPPEL_RDV_" . $rdvId)
 *      ->appointmentReminder($patientPhone, $rdvData, 24);
 *
 * // Rappel rapproché 2h avant
 * sms()->appointmentReminder($patientPhone, $rdvData, 2);
 *
 * // 2. Gestion urgence maternelle
 * // Alerte patiente
 * sms()->emergency($patientPhone,
 *     'Contractions rapprochées - dirigez-vous vers maternité',
 *     'Maternité CHU', '+242064289999');
 *
 * // Notification équipe
 * sms()->urgent($equipePhone, 'Patiente en route - préparer salle accouchement');
 *
 * // Suivi post-accouchement
 * sms()->sendLater($patientPhone,
 *     'Félicitations ! Questions ? Contactez-nous 064289850', 60);
 *
 * // 3. Campagne vaccination massive
 * // Phase 1: Annonce générale
 * sms()->campaign($allParents, 'annonce_vaccination', [
 *     'vaccin' => 'Rougeole-Rubéole',
 *     'periode' => 'du 1er au 30 juillet'
 * ], 'normal', 10);
 *
 * // Phase 2: Rappels ciblés
 * sms()->campaign($enfants6_15mois, 'rappel_vaccination_urgent', [
 *     'vaccin' => 'RR',
 *     'deadline' => '30 juillet'
 * ], 'high', 5);
 *
 * // Phase 3: Dernière chance
 * sms()->campaign($nonVaccines, 'dernier_appel_vaccination', [
 *     'vaccin' => 'RR',
 *     'dernier_jour' => '30 juillet'
 * ], 'urgent', 2);
 *
 * // 4. Gestion laboratoire
 * // Prélèvement effectué
 * sms()->send($patientPhone, 'Prélèvement OK. Résultats dans 48h.');
 *
 * // Résultats prêts (48h après)
 * sms()->sendLater($patientPhone,
 *     'Résultats disponibles. Contact: 064289850', 2880, 'high');
 *
 * // Résultats anormaux (urgent)
 * if ($resultatsAnormaux) {
 *     sms()->urgent($patientPhone,
 *         'Résultats importants. Dr. NZOUSSI 064289851 RAPIDEMENT');
 * }
 *
 * // 5. Gestion paiements
 * // Confirmation immédiate
 * sms()->paymentConfirmation($patientPhone, [
 *     'montant' => '25 000 FCFA',
 *     'reference' => 'PAY_' . $factureId,
 *     'structure' => 'CSI Central'
 * ]);
 *
 * // Rappel paiement (3 jours)
 * sms()->sendLater($patientPhone,
 *     'Rappel: Facture en attente. Réglez avant 31/07', 4320, 'low');
 *
 * // Relance urgente (5 jours)
 * sms()->sendLater($patientPhone,
 *     'URGENT: Réglez facture ou contactez 064289850', 7200, 'high');
 *
 * ========== GESTION D'ERREURS ==========
 *
 * try {
 *     sms()->appointmentReminder($phone, $data);
 * } catch (InvalidArgumentException $e) {
 *     Log::error('Données RDV invalides: ' . $e->getMessage());
 *     // Gestion erreur validation
 * } catch (Exception $e) {
 *     Log::error('Erreur SMS: ' . $e->getMessage());
 *     // Gestion erreur générale
 * }
 *
 * ========== BONNES PRATIQUES ==========
 *
 * 1. Utilisez des références uniques pour traçabilité:
 *    sms()->withReference('PATIENT_' . $id . '_RDV_' . $rdvId)
 *
 * 2. Respectez les priorités:
 *    - urgent: Urgences médicales uniquement
 *    - high: Confirmations, rappels importants
 *    - normal: Communication standard
 *    - low: Informations générales
 *
 * 3. Gérez les erreurs appropriément:
 *    - InvalidArgumentException pour données manquantes
 *    - Exception générale pour erreurs système
 *
 * 4. Protégez la vie privée:
 *    - Numéros automatiquement masqués dans logs
 *    - Évitez infos sensibles dans messages
 *    - Utilisez templates standardisés
 *
 * 5. Optimisez les campagnes:
 *    - Espacez les envois (delayBetweenSms)
 *    - Utilisez priorités appropriées
 *    - Segmentez selon urgence
 *
 * ==========================================================================
 */
