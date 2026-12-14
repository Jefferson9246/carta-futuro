<?php

namespace App\Http\Controllers;

use App\Enums\LetterStatus;
use App\Models\Letter;
use App\Models\LetterAttachment;
use App\Support\LetterPresenter;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Página de abertura da carta entregue, acessada pelo link secreto do e-mail.
 */
class LetterOpenController extends Controller
{
    public function show(string $token): Response
    {
        $letter = $this->findOrFail($token);

        return Inertia::render('letters/Open', [
            'token' => $token,
            'letter' => [
                'subject' => $letter->subject,
                'body' => $letter->body,
                'isToSelf' => $letter->is_to_self,
                'senderName' => $letter->sender_name,
                'recipientName' => $letter->recipient_name,
                'writtenOn' => $letter->formattedWrittenDate(),
                'deliveredOn' => $letter->delivered_at?->copy()->setTimezone($letter->timezone)
                    ->locale('pt_BR')->translatedFormat('j \d\e F \d\e Y'),
                'wasSealed' => $letter->is_sealed,
                'openedAt' => $letter->opened_at?->toIso8601String(),
                'attachments' => LetterPresenter::attachments(
                    $letter,
                    fn (LetterAttachment $a) => route('letters.open.attachment', [$token, $a]),
                ),
            ],
        ]);
    }

    /**
     * Registra a primeira abertura. É um POST disparado pelo clique no envelope,
     * para que robôs que verificam links nos e-mails não contem como leitura.
     */
    public function markOpened(string $token): RedirectResponse
    {
        $letter = $this->findOrFail($token);

        if (! $letter->opened_at) {
            $letter->forceFill(['opened_at' => now()])->save();
        }

        return to_route('letters.open', $token);
    }

    public function attachment(string $token, LetterAttachment $attachment): StreamedResponse
    {
        $letter = $this->findOrFail($token);

        abort_unless($attachment->letter_id === $letter->id, 404);

        return $attachment->inlineResponse();
    }

    private function findOrFail(string $token): Letter
    {
        $letter = Letter::findByOpenToken($token);

        abort_unless($letter && $letter->status === LetterStatus::Delivered, 404);

        return $letter;
    }
}
