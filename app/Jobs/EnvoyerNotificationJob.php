<?php

namespace App\Jobs;

use App\Mail\NotificationMailable;
use Asnec\Notifications\App\Models\Notification;
use Asnec\Tenants\App\Traits\TenantAwareJob;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class EnvoyerNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, TenantAwareJob;

    public int $tries   = 3;
    public int $backoff = 60;

    /**
     * @param array       $userIds        IDs des utilisateurs destinataires
     * @param string      $module         Module source ('crm', 'rh', 'stock'…)
     * @param string      $type           Type de notification ('rappel_activite_j', …)
     * @param string      $titre          Titre court affiché
     * @param string      $message        Corps du message
     * @param string|null $actionUrl      URL relative frontend (ex: /crm/leads/12/show)
     * @param string      $icon           Icône Heroicons
     * @param string      $iconColor      Couleur Tailwind (blue, orange, red…)
     * @param int|null    $referenceId    ID de l'entité source
     * @param string|null $referenceType  Classe Eloquent de l'entité source
     * @param string|null $referenceLabel Nom lisible de l'entité source
     * @param bool        $envoyerEmail   Envoyer un email en plus
     * @param bool        $envoyerSms     Envoyer un SMS en plus
     * @param string|null $sujetEmail     Sujet email (titre par défaut)
     */
    public function __construct(
        public readonly array   $userIds,
        public readonly string  $module,
        public readonly string  $type,
        public readonly string  $titre,
        public readonly string  $message,
        public readonly ?string $actionUrl      = null,
        public readonly string  $icon           = 'i-heroicons-bell-solid',
        public readonly string  $iconColor      = 'blue',
        public readonly ?int    $referenceId    = null,
        public readonly ?string $referenceType  = null,
        public readonly ?string $referenceLabel = null,
        public readonly bool    $envoyerEmail   = false,
        public readonly bool    $envoyerSms     = false,
        public readonly ?string $sujetEmail     = null,
    ) {
        $this->captureTenant();
    }

    public function handle(): void
    {
        $this->bootTenant();

        $users = \Asnec\Users\App\Models\User::with('agent.personne')
            ->whereIn('id', $this->userIds)
            ->get();

        foreach ($users as $user) {
            // 1. Notification in-app ─────────────────────────────
            try {
                Notification::create([
                    'user_id'         => $user->id,
                    'module'          => $this->module,
                    'type'            => $this->type,
                    'titre'           => $this->titre,
                    'message'         => $this->message,
                    'action_url'      => $this->actionUrl,
                    'icon'            => $this->icon,
                    'icon_color'      => $this->iconColor,
                    'reference_id'    => $this->referenceId,
                    'reference_type'  => $this->referenceType,
                    'reference_label' => $this->referenceLabel,
                ]);
            } catch (\Throwable $e) {
                Log::error("[EnvoyerNotificationJob] Erreur in-app pour user {$user->id} : {$e->getMessage()}");
            }

            // 2. Email ───────────────────────────────────────────
            if ($this->envoyerEmail && $user->email) {
                try {
                    // Mail::send() et non queue() — ce job tourne déjà en arrière-plan
                    // avec le bon contexte tenant. Un queue() interne créerait un job
                    // Laravel sans contexte tenant.
                    Mail::to($user->email)->send(
                        new NotificationMailable(
                            notifTitre:     $this->sujetEmail ?? $this->titre,
                            notifMessage:   $this->message,
                            notifActionUrl: $this->actionUrl,
                            notifModule:    $this->module,
                        )
                    );
                } catch (\Throwable $e) {
                    Log::error("[EnvoyerNotificationJob] Erreur email pour user {$user->id} : {$e->getMessage()}");
                }
            }

            // 3. SMS ─────────────────────────────────────────────
            if ($this->envoyerSms) {
                $telephone = $user->agent?->personne?->telephone ?? null;

                if ($telephone) {
                    try {
                        $contenuSms = mb_substr("{$this->titre}: {$this->message}", 0, 160);
                        NotificationSMS::dispatch($telephone, $contenuSms);
                    } catch (\Throwable $e) {
                        Log::error("[EnvoyerNotificationJob] Erreur SMS pour user {$user->id} : {$e->getMessage()}");
                    }
                }
            }
        }
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('[EnvoyerNotificationJob] Job échoué définitivement', [
            'user_ids' => $this->userIds,
            'module'   => $this->module,
            'type'     => $this->type,
            'error'    => $exception->getMessage(),
        ]);
    }
}
