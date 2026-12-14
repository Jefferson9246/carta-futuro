<?php

namespace App\Mail;

use App\Models\Letter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LetterScheduledMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Letter $letter,
        public string $manageToken,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Sua carta foi agendada ✉️',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.letters.scheduled',
            with: [
                'deliveryDate' => $this->letter->formattedDeliveryDate(),
                'manageUrl' => route('letters.manage', $this->manageToken),
            ],
        );
    }
}
