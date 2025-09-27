<?php

namespace Asnec\Raa\App\Console\Commands;

use Illuminate\Console\Command;
use Asnec\Raa\App\Models\RendezVous;
use Illuminate\Support\Facades\Log;

class SendDayOfAppointmentSmsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'rdv:send-day-reminders {--test : Mode test pour afficher les messages sans les envoyer}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Envoyer des rappels SMS pour les rendez-vous du jour (à exécuter à 07h00)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $isTestMode = $this->option('test');
        $today = now()->format('Y-m-d');

        $this->info("🌅 Recherche des rendez-vous du jour $today...");

        // Récupérer tous les rendez-vous programmés pour aujourd'hui
        $rendezVous = RendezVous::with(['patient.personne', 'agent.personne', 'department'])
            ->whereDate('date_programme', $today)
            ->whereIn('statut', ['Prévu'])
            ->get();

        if ($rendezVous->isEmpty()) {
            $this->info("✅ Aucun rendez-vous programmé pour aujourd'hui.");
            return 0;
        }

        $this->info("📋 {$rendezVous->count()} rendez-vous trouvé(s) pour aujourd'hui.");

        $successCount = 0;
        $errorCount = 0;

        foreach ($rendezVous as $rdv) {
            try {
                $result = $this->sendDayOfAppointmentSms($rdv, $isTestMode);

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

                Log::error('Erreur envoi rappel jour J SMS', [
                    'rdv_id' => $rdv->id,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
            }
        }

        $this->info("\n📊 Résumé des rappels du jour :");
        $this->line("✅ Succès : $successCount");
        $this->line("❌ Échecs : $errorCount");
        $this->line("📱 Total : " . ($successCount + $errorCount));

        return 0;
    }

    /**
     * Envoyer un SMS de rappel pour un rendez-vous du jour
     */
    private function sendDayOfAppointmentSms(RendezVous $rdv, bool $isTestMode = false): array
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
        $heure_rdv = $rdv->heure_debut ?? '';
        $service = $rdv->department?->name ?? '';

        // Message du jour J
        $message = "Bonjour {$personne->prenom}, votre RDV avec {$nom_medecin} est aujourd'hui à {$heure_rdv}";
        if ($service) {
            $message .= " au service {$service}";
        }
        $message .= ". N'oubliez pas ! Bonne journée.";

        if ($isTestMode) {
            return [
                'success' => true,
                'message' => "RDV #{$rdv->id} - {$telephone} : {$message}"
            ];
        }

        try {
            // Envoyer le SMS avec priorité haute (jour J)
            sms()->send($telephone, $message, ['priority' => 'high']);

            // Log du succès
            Log::info('Rappel jour J SMS envoyé', [
                'rdv_id' => $rdv->id,
                'patient_id' => $patient->id,
                'telephone' => $this->maskPhone($telephone),
                'heure_rdv' => $heure_rdv,
                'message_length' => strlen($message)
            ]);

            return [
                'success' => true,
                'message' => "RDV #{$rdv->id} - {$this->maskPhone($telephone)} : Rappel jour J envoyé"
            ];

        } catch (\Exception $e) {
            Log::error('Erreur envoi rappel jour J SMS', [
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