<?php

namespace Asnec\Tenants\App\Mail;

use Asnec\Tenants\App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TenantProvisioningFailedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Tenant $tenant,
        public readonly string $adminEmail,
        public readonly string $errorMessage,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Erreur lors de la création de votre espace ' . config('app.name'),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.tenant-provisioning-failed',
            with: [
                'tenant'       => $this->tenant,
                'errorMessage' => $this->errorMessage,
                'appName'      => config('app.name', 'ASNEC ERP'),
                'supportEmail' => config('mail.from.address'),
            ],
        );
    }
}
