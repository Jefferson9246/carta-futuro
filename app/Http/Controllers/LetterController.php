<?php

namespace App\Http\Controllers;

use App\Actions\CreateLetter;
use App\Enums\LetterStatus;
use App\Http\Requests\StoreLetterRequest;
use App\Support\ConfirmationLinks;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LetterController extends Controller
{
    /**
     * Página inicial com o formulário de escrita.
     */
    public function create(): Response
    {
        return Inertia::render('Home', [
            'maxYearsAhead' => StoreLetterRequest::MAX_YEARS_AHEAD,
        ]);
    }

    public function store(StoreLetterRequest $request, CreateLetter $createLetter): RedirectResponse
    {
        $letter = $createLetter->handle($request->validated(), $request->user(), $request->replyParent());

        return to_route('letters.sent')->with('letterSent', [
            'needsConfirmation' => $letter->status === LetterStatus::AwaitingConfirmation,
            'email' => $letter->sender_email,
            'deliveryDate' => $letter->formattedDeliveryDate(),
            'resendUrl' => ConfirmationLinks::resendUrl($letter),
        ]);
    }

    /**
     * Tela de "carta enviada" logo após o envio do formulário.
     */
    public function sent(Request $request): Response|RedirectResponse
    {
        $data = $request->session()->get('letterSent');

        if (! $data) {
            return to_route('home');
        }

        return Inertia::render('letters/Sent', $data);
    }
}
