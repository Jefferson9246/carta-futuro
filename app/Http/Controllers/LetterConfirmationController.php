<?php

namespace App\Http\Controllers;

use App\Actions\ConfirmLetter;
use App\Enums\LetterStatus;
use App\Models\Letter;
use App\Support\ConfirmationLinks;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class LetterConfirmationController extends Controller
{
    /**
     * Link assinado enviado por e-mail. Validamos a assinatura aqui (em vez do
     * middleware "signed") para mostrar uma página amigável quando o link expira.
     */
    public function __invoke(Request $request, Letter $letter, ConfirmLetter $confirmLetter): Response|SymfonyResponse
    {
        $isValid = $request->hasValidSignature();
        $isAuthentic = $isValid || URL::hasCorrectSignature($request);

        // Link adulterado, ou expirado com a carta ainda pendente: oferece o reenvio só no segundo caso.
        // Um link expirado de uma carta já confirmada ou cancelada apenas mostra a situação atual.
        if (! $isAuthentic || (! $isValid && ConfirmationLinks::isPending($letter))) {
            return Inertia::render('letters/Confirmed', [
                'result' => 'invalid',
                'resendUrl' => $isAuthentic ? ConfirmationLinks::resendUrl($letter) : null,
            ])->toResponse($request)->setStatusCode(403);
        }

        if ($confirmLetter->handle($letter)) {
            $result = 'confirmed';
        } elseif ($letter->status === LetterStatus::Cancelled) {
            $result = 'cancelled';
        } else {
            $result = 'already';
        }

        return Inertia::render('letters/Confirmed', [
            'result' => $result,
            'deliveryDate' => $letter->formattedDeliveryDate(),
            'email' => $letter->sender_email,
        ]);
    }
}
