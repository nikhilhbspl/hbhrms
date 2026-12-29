<?php

namespace App\Mail;

use App\Models\RecruitmentCandidate;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RecruitmentStageNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<string, mixed>  $details
     */
    public function __construct(
        public RecruitmentCandidate $candidate,
        public string $emailSubject,
        public string $headline,
        public string $summaryMessage,
        public array $details = [],
        public ?string $actionUrl = null,
        public string $actionLabel = 'View Candidate in HighbrowHR',
    ) {}

    public function envelope(): Envelope
    {
        $fromEntry = $this->from[0] ?? null;

        return new Envelope(
            from: $fromEntry ? new Address($fromEntry['address'], $fromEntry['name'] ?? null) : null,
            subject: $this->emailSubject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.recruitment_stage_notification',
        );
    }
}
