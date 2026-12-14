<?php

namespace App\Mail;

use App\Actions\CreateLetter;
use App\Models\Capsule;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ConfirmCapsuleMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Capsule $capsule, public string $confirmationUrl) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Confirme sua cápsula do tempo');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.capsules.confirm', with: ['hours' => CreateLetter::CONFIRMATION_HOURS]);
    }
}
