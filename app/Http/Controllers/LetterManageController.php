<?php

namespace App\Http\Controllers;

use App\Enums\LetterStatus;
use App\Models\Letter;
use App\Models\LetterAttachment;
use App\Support\LetterPresenter;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class LetterManageController extends Controller
{
    /**
     * Página de gerenciamento acessada pelo link secreto do e-mail.
     */
    public function show(string $token): Response
    {
        $letter = $this->findOrFail($token);

        return Inertia::render('letters/Manage', [
            'token' => $token,
            'letter' => [
                'subject' => $letter->isContentHidden() ? null : $letter->subject,
                'body' => $letter->isContentHidden() ? null : $letter->body,
                'isSealed' => $letter->is_sealed,
                'deliveryDate' => $letter->formattedDeliveryDate(),
                'status' => $letter->status->value,
                'statusLabel' => $letter->status->label(),
                'isToSelf' => $letter->is_to_self,
                'recipient' => $letter->recipientLabel(),
                'isChangeable' => $letter->isChangeable(),
                'canCancel' => $letter->canBeCancelled(),
                'goals' => $letter->isContentHidden() ? [] : LetterPresenter::goals($letter),
                'voice' => $letter->isContentHidden() ? null : LetterPresenter::voice(
                    $letter,
                    fn (LetterAttachment $a) => route('letters.attachments.show', [$token, $a]),
                ),
                'attachments' => $letter->isContentHidden() ? [] : LetterPresenter::attachments(
                    $letter,
                    fn (LetterAttachment $a) => route('letters.attachments.show', [$token, $a]),
                ),
            ],
        ]);
    }

    public function cancel(string $token): RedirectResponse
    {
        $letter = $this->findOrFail($token);

        if ($letter->canBeCancelled()) {
            $letter->update(['status' => LetterStatus::Cancelled]);
        }

        return to_route('letters.manage', $token);
    }

    private function findOrFail(string $token): Letter
    {
        return Letter::findByManageToken($token) ?? abort(404);
    }
}
