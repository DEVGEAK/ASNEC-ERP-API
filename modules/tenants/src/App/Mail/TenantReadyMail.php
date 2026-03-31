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
        // Si un sous-domaine a été créé via DNS, le lien de connexion pointe dessus.
        // Sinon, on utilise le domaine principal avec le paramètre ?tenant=.
        if ($this->tenant->subdomain && $this->tenant->dns_status === 'created') {
            $scheme   = config('tenants.dns.zone') ? 'https' : 'http';
            $loginUrl = $scheme . '://' . $this->tenant->subdomain . '/auth';
        } else {
            $loginUrl = rtrim(config('app.frontend_url', config('app.url')), '/')
                . '/auth?tenant=' . $this->tenant->slug;
        }

        return new Content(
            markdown: 'emails.tenant-ready',
            with: [
                'tenant'     => $this->tenant,
                'loginUrl'   => $loginUrl,
                'email'      => $this->adminEmail,
                'appName'    => config('app.name', 'ASNEC ERP'),
                'subdomain'  => $this->tenant->subdomain,
                'dnsCreated' => $this->tenant->dns_status === 'created',
            ],
        );
    }
}
