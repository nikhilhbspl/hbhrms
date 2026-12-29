<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TenantResetPasswordMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public string $resetUrl,
        public int $expireMinutes = 60,
    ) {}

    public function envelope(): Envelope
    {
        $fromEntry = $this->from[0] ?? null;

        return new Envelope(
            from: $fromEntry ? new Address($fromEntry['address'], $fromEntry['name'] ?? null) : null,
            subject: 'Password Reset Request — '.($this->user->tenant?->name ?? 'HighbrowHR'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.tenant_reset_password',
        );
    }
}
