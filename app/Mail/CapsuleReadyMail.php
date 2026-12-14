<?php

namespace App\Mail;

use App\Models\Capsule;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Para o organizador: link de convite (para compartilhar) e link de gerenciamento (pessoal). */
class CapsuleReadyMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Capsule $capsule, public string $manageToken) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Sua cápsula está pronta para receber mensagens');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.capsules.ready', with: [
            'inviteUrl' => $this->capsule->inviteUrl(),
            'manageUrl' => route('capsules.manage', $this->manageToken),
        ]);
    }
}
