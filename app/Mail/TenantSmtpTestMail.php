<?php

namespace App\Mail;

use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TenantSmtpTestMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $tenantName,
        public string $fromAddress,
        public string $fromName,
        public Carbon $testedAt,
    ) {}

    public function envelope(): Envelope
    {
        $fromEntry = $this->from[0] ?? null;

        return new Envelope(
            from: $fromEntry ? new Address($fromEntry['address'], $fromEntry['name'] ?? null) : new Address($this->fromAddress, $this->fromName),
            subject: "SMTP Test Email — {$this->tenantName} ({$this->fromName})",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.tenant_smtp_test',
        );
    }
}
