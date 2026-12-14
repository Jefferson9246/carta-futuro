<?php

namespace App\Http\Controllers;

use App\Enums\LetterStatus;
use App\Models\Letter;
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
                'subject' => $letter->subject,
                'body' => $letter->body,
                'deliveryDate' => $letter->formattedDeliveryDate(),
                'status' => $letter->status->value,
                'statusLabel' => $letter->status->label(),
                'isToSelf' => $letter->is_to_self,
                'recipient' => $letter->recipient_name ?: $letter->recipient_email,
                'visibilityLabel' => $letter->visibility->label(),
                'isChangeable' => $letter->isChangeable(),
            ],
        ]);
    }

    public function cancel(string $token): RedirectResponse
    {
        $letter = $this->findOrFail($token);

        if ($letter->isChangeable()) {
            $letter->update(['status' => LetterStatus::Cancelled]);
        }

        return to_route('letters.manage', $token);
    }

    private function findOrFail(string $token): Letter
    {
        return Letter::findByManageToken($token) ?? abort(404);
    }
}
