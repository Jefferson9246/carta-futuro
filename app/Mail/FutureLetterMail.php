<?php

namespace App\Mail;

use App\Models\Letter;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Aviso de que a carta chegou, com o link secreto para abri-la no site.
 * O texto, o assunto e as imagens não vão no e-mail: a leitura acontece
 * na página de abertura.
 *
 * Não implementa ShouldQueue: é enviada de dentro do DeliverLetterJob,
 * que controla as novas tentativas e o status da carta.
 */
class FutureLetterMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Letter $letter,
        public string $openToken,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->letter->is_to_self
                ? 'Chegou uma carta do seu passado'
                : "{$this->senderLabel()} te mandou uma carta do passado",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.letters.arrived',
            text: 'mail.letters.arrived-text',
            with: [
                'writtenOn' => $this->letter->formattedWrittenDate(),
                'senderLabel' => $this->senderLabel(),
                'openUrl' => route('letters.open', $this->openToken),
            ],
        );
    }

    private function senderLabel(): string
    {
        return $this->letter->sender_name ?: 'Alguém';
    }
}
