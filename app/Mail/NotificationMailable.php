<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NotificationMailable extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string  $notifTitre,
        public readonly string  $notifMessage,
        public readonly ?string $notifActionUrl = null,
        public readonly string  $notifModule = '',
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->notifTitre,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.notification',
            with: [
                'titre'     => $this->notifTitre,
                'message'   => $this->notifMessage,
                'actionUrl' => $this->notifActionUrl
                    ? rtrim(config('app.frontend_url', ''), '/') . $this->notifActionUrl
                    : null,
                'appName'   => config('app.name', 'ASNEC ERP'),
            ],
        );
    }
}
