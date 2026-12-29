<?php

namespace App\Mail;

use App\Models\Candidate;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OnboardingInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Candidate $candidate,
        public string $companyName,
        public string $onboardingUrl,
    ) {}

    public function envelope(): Envelope
    {
        $fromEntry = $this->from[0] ?? null;

        return new Envelope(
            from: $fromEntry ? new Address($fromEntry['address'], $fromEntry['name'] ?? null) : null,
            subject: "Employee Joining Form – {$this->companyName}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.onboarding_invitation',
        );
    }
}
