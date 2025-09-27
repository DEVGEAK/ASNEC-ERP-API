<?php

namespace Asnec\Raa\App\Console\Commands;

use Illuminate\Console\Command;
use Asnec\Raa\App\Models\RendezVous;
use Illuminate\Support\Facades\Log;

class SendReminderSmsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'rdv:send-reminders {--test : Mode test pour afficher les messages sans les envoyer}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Envoyer des rappels SMS pour les rendez-vous dont la date de rappel est aujourd\'hui (à exécuter à 12h00)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $isTestMode = $this->option('test');
        $today = now()->format('Y-m-d');

        $this->info("🔔 Recherche des rappels de rendez-vous pour le $today...");

        // Récupérer tous les rendez-vous dont la date de rappel est aujourd'hui
        $rendezVous = RendezVous::with(['patient.personne', 'agent.personne', 'department'])
            ->whereDate('date_rappel', $today)
            ->whereIn('statut', ['Prévu'])
            ->get();

        if ($rendezVous->isEmpty()) {
            $this->info("✅ Aucun rappel de rendez-vous programmé pour aujourd'hui.");
            return 0;
        }

        $this->info("📋 {$rendezVous->count()} rappel(s) de rendez-vous trouvé(s).");

        $successCount = 0;
        $errorCount = 0;

        foreach ($rendezVous as $rdv) {
            try {
                $result = $this->sendReminderSms($rdv, 'rappel', $isTestMode);

                if ($result['success']) {
                    $successCount++;
                    $this->line("✅ Rappel envoyé : {$result['message']}");
                } else {
                    $errorCount++;
                    $this->error("❌ Échec rappel : {$result['message']}");
                }

            } catch (\Exception $e) {
                $errorCount++;
                $this->error("❌ Erreur pour RDV #{$rdv->id} : " . $e->getMessage());

                Log::error('Erreur envoi rappel SMS', [
                    'rdv_id' => $rdv->id,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
            }
        }

        $this->info("\n📊 Résumé des rappels :");
        $this->line("✅ Succès : $successCount");
        $this->line("❌ Échecs : $errorCount");
        $this->line("📱 Total : " . ($successCount + $errorCount));

        return 0;
    }

    /**
     * Envoyer un SMS de rappel pour un rendez-vous
     */
    private function sendReminderSms(RendezVous $rdv, string $type, bool $isTestMode = false): array
    {
        $patient = $rdv->patient;
        $personne = $patient?->personne;
        $agent = $rdv->agent;
        $medecin = $agent?->personne;
        $telephone = $patient?->telephone;

        if (!$telephone) {
            return [
                'success' => false,
                'message' => "RDV #{$rdv->id} : Aucun numéro de téléphone pour le patient"
            ];
        }

        if (!$personne) {
            return [
                'success' => false,
                'message' => "RDV #{$rdv->id} : Informations patient manquantes"
            ];
        }

        // Préparer les données pour le message
        $nom_patient = $personne->prenom . ' ' . $personne->nom;
        $nom_medecin = $medecin ? ($medecin->prenom . ' ' . $medecin->nom) : 'votre médecin';
        $date_rdv = $rdv->date_programme ?? $rdv->date ?? '';
        $heure_rdv = $rdv->heure_debut ?? '';
        $service = $rdv->department?->name ?? '';

        // Message selon le type de rappel
        if ($type === 'rappel') {
            $message = "Bonjour {$personne->prenom}, rappel de votre RDV avec {$nom_medecin} le {$date_rdv} à {$heure_rdv}";
            if ($service) {
                $message .= " au service {$service}";
            }
            $message .= ". Merci de confirmer votre présence.";
        } else {
            $message = "Bonjour {$personne->prenom}, votre RDV avec {$nom_medecin} est aujourd'hui à {$heure_rdv}";
            if ($service) {
                $message .= " au service {$service}";
            }
            $message .= ". Bonne journée !";
        }

        if ($isTestMode) {
            return [
                'success' => true,
                'message' => "RDV #{$rdv->id} - {$telephone} : {$message}"
            ];
        }

        try {
            // Envoyer le SMS
            sms()->send($telephone, $message);

            // Log du succès
            Log::info('Rappel SMS envoyé', [
                'rdv_id' => $rdv->id,
                'patient_id' => $patient->id,
                'telephone' => $this->maskPhone($telephone),
                'type' => $type,
                'message_length' => strlen($message)
            ]);

            return [
                'success' => true,
                'message' => "RDV #{$rdv->id} - {$this->maskPhone($telephone)} : Rappel envoyé"
            ];

        } catch (\Exception $e) {
            Log::error('Erreur envoi rappel SMS', [
                'rdv_id' => $rdv->id,
                'telephone' => $this->maskPhone($telephone),
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'message' => "RDV #{$rdv->id} - Erreur SMS : " . $e->getMessage()
            ];
        }
    }

    /**
     * Masquer un numéro de téléphone pour les logs
     */
    private function maskPhone(string $phone): string
    {
        if (strlen($phone) <= 4) {
            return str_repeat('*', strlen($phone));
        }
        return substr($phone, 0, 4) . str_repeat('*', strlen($phone) - 6) . substr($phone, -2);
    }
}