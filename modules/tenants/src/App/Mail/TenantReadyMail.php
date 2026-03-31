<?php

namespace Asnec\Tenants\App\Mail;

use Asnec\Tenants\App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TenantReadyMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Tenant $tenant,
        public readonly string $adminEmail,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Votre espace ' . config('app.name') . ' est prêt !',
        );
    }

    public function content(): Content
    {
        $loginUrl = rtrim(config('app.frontend_url', config('app.url')), '/')
            . '/auth?tenant=' . $this->tenant->slug;

        return new Content(
            markdown: 'emails.tenant-ready',
            with: [
                'tenant'    => $this->tenant,
                'loginUrl'  => $loginUrl,
                'email'     => $this->adminEmail,
                'appName'   => config('app.name', 'ASNEC ERP'),
            ],
        );
    }
}
