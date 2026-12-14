<?php

namespace App\Mail;

use App\Models\Letter;
use App\Models\LetterAttachment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * A carta em si, entregue na data escolhida.
 * Não implementa ShouldQueue: é enviada de dentro do DeliverLetterJob,
 * que controla as novas tentativas e o status da carta.
 */
class FutureLetterMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Letter $letter) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->letter->is_to_self
                ? "Uma carta do seu passado: {$this->letter->subject}"
                : "{$this->senderLabel()} escreveu para você: {$this->letter->subject}",
        );
    }

    public function content(): Content
    {
        $data = [
            'writtenOn' => $this->letter->created_at->copy()->setTimezone($this->letter->timezone)
                ->locale('pt_BR')->translatedFormat('j \d\e F \d\e Y'),
            'senderLabel' => $this->senderLabel(),
        ];

        // Views HTML/texto próprias (não Markdown) para que o texto da carta
        // nunca seja interpretado como Markdown ou HTML.
        return new Content(
            view: 'mail.letters.delivered',
            text: 'mail.letters.delivered-text',
            with: $data,
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return $this->letter->attachments
            ->map(fn (LetterAttachment $file) => Attachment::fromStorageDisk($file->disk, $file->path)
                ->as($file->original_name)
                ->withMime($file->mime))
            ->all();
    }

    private function senderLabel(): string
    {
        return $this->letter->sender_name ?: 'Alguém';
    }
}
