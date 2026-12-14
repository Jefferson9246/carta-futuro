<?php

namespace App\Mail;

use App\Actions\CreateLetter;
use App\Models\CapsuleContribution;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ConfirmContributionMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public CapsuleContribution $contribution, public string $confirmationUrl) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Confirme sua mensagem na cápsula');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.capsules.contribution-confirm', with: [
            'capsule' => $this->contribution->capsule,
            'hours' => CreateLetter::CONFIRMATION_HOURS,
        ]);
    }
}
