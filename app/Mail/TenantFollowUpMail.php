<?php

namespace App\Mail;

use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TenantFollowUpMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Tenant $tenant,
        public string $customNote = '',
    ) {}

    public function envelope(): Envelope
    {
        $subject = match ($this->tenant->status) {
            'trial' => "Masa Trial {$this->tenant->name} di Tak Kasirin - Butuh Bantuan Setup?",
            'expired' => "Perpanjang Akses {$this->tenant->name} di Tak Kasirin",
            default => "Sapaan dari Tim Tak Kasirin untuk {$this->tenant->name}",
        };

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.tenant-follow-up',
        );
    }
}
