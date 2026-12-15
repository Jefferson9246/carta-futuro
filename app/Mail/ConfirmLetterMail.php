<?php

namespace App\Mail;

use App\Models\Letter;
use App\Support\ConfirmationLinks;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ConfirmLetterMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Letter $letter,
        public string $confirmationUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Confirme sua carta para o futuro',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.letters.confirm',
            with: [
                'deliveryDate' => $this->letter->formattedDeliveryDate(),
                'hours' => ConfirmationLinks::HOURS,
            ],
        );
    }
}
