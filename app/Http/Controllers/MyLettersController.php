<?php

namespace App\Http\Controllers;

use App\Actions\ConfirmLetter;
use App\Actions\UpdateLetter;
use App\Enums\LetterStatus;
use App\Http\Requests\StoreLetterRequest;
use App\Http\Requests\UpdateLetterRequest;
use App\Models\Capsule;
use App\Models\Letter;
use App\Support\LetterPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Painel "minhas cartas" do usuário logado.
 */
class MyLettersController extends Controller
{
    public function index(Request $request): Response
    {
        $letters = $request->user()->letters()->withCount('attachments')->orderBy('deliver_at')->get();

        $upcoming = [LetterStatus::AwaitingConfirmation, LetterStatus::Scheduled, LetterStatus::Sending];

        [$pending, $past] = $letters->partition(fn (Letter $letter) => in_array($letter->status, $upcoming, true));

        return Inertia::render('Dashboard', [
            // Data surpresa ordena pelo início do intervalo, para a posição não denunciar o dia sorteado.
            'upcoming' => $pending
                ->sortBy(fn (Letter $l) => $l->isDeliveryDateHidden() ? $l->surprise_from->toDateString() : $l->deliver_at->toDateString())
                ->map(LetterPresenter::summary(...))
                ->values(),
            'capsules' => $request->user()->capsules()->latest()->get()->map(fn (Capsule $capsule) => [
                'id' => $capsule->id,
                'title' => $capsule->title,
                'openDate' => $capsule->formattedOpenDate(),
                'statusLabel' => $capsule->status->label(),
                'contributionsCount' => $capsule->contributions()->confirmed()->count(),
            ]),
            'past' => $past->sortByDesc('deliver_at')->map(LetterPresenter::summary(...))->values(),
        ]);
    }

    public function show(Letter $letter): Response
    {
        Gate::authorize('view', $letter);

        $letter->load('attachments');

        return Inertia::render('letters/Show', [
            'letter' => LetterPresenter::detail($letter),
            'canConfirm' => Gate::allows('confirm', $letter),
        ]);
    }

    public function edit(Letter $letter): Response
    {
        Gate::authorize('update', $letter);

        return Inertia::render('letters/Edit', [
            'letterId' => $letter->id,
            'values' => LetterPresenter::formValues($letter),
            'attachments' => LetterPresenter::ownerAttachments($letter),
            'voice' => LetterPresenter::ownerVoice($letter),
            'canReplyToSender' => $letter->parent && ! $letter->parent->is_to_self,
            'replySenderName' => $letter->parent?->sender_name,
            'maxYearsAhead' => StoreLetterRequest::MAX_YEARS_AHEAD,
        ]);
    }

    public function update(UpdateLetterRequest $request, Letter $letter, UpdateLetter $updateLetter): RedirectResponse
    {
        Gate::authorize('update', $letter);

        $updateLetter->handle($letter, $request->validated());

        return to_route('my-letters.show', $letter)->with('status', 'Carta atualizada.');
    }

    public function cancel(Letter $letter): RedirectResponse
    {
        Gate::authorize('cancel', $letter);

        $letter->update(['status' => LetterStatus::Cancelled]);

        return to_route('my-letters.show', $letter)->with('status', 'Envio cancelado.');
    }

    public function confirm(Letter $letter, ConfirmLetter $confirmLetter): RedirectResponse
    {
        Gate::authorize('confirm', $letter);

        $confirmLetter->handle($letter);

        return to_route('my-letters.show', $letter)->with('status', 'Carta agendada.');
    }
}
