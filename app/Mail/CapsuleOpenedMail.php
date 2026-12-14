<?php

namespace App\Mail;

use App\Models\Capsule;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Aviso de que a cápsula abriu, com o link pessoal para lê-la.
 * Enviado de dentro do OpenCapsuleJob (sem fila própria).
 */
class CapsuleOpenedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Capsule $capsule,
        public string $openToken,
        public ?string $recipientName = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "A cápsula “{$this->capsule->title}” foi aberta");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.capsules.opened', with: [
            'openUrl' => route('capsules.open', $this->openToken),
            'createdOn' => $this->capsule->formattedCreatedDate(),
        ]);
    }
}
