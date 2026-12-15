<?php

namespace App\Http\Controllers;

use App\Enums\GoalOutcome;
use App\Enums\LetterStatus;
use App\Http\Requests\StoreLetterRequest;
use App\Models\Letter;
use App\Models\LetterAttachment;
use App\Models\LetterGoal;
use App\Support\LetterPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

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
                'voice' => LetterPresenter::voice(
                    $letter,
                    fn (LetterAttachment $a) => route('letters.open.attachment', [$token, $a]),
                ),
                'goals' => LetterPresenter::goals($letter),
                'inReplyTo' => $this->visibleParent($letter),
            ],
        ]);
    }

    /**
     * Marca (ou desmarca, com outcome vazio) o resultado de uma meta.
     */
    public function markGoal(Request $request, string $token, LetterGoal $goal): RedirectResponse
    {
        $letter = $this->findOrFail($token);
        abort_unless($goal->letter_id === $letter->id, 404);

        $outcome = $request->validate([
            'outcome' => ['nullable', Rule::enum(GoalOutcome::class)],
        ])['outcome'] ?? null;

        $goal->update([
            'outcome' => $outcome,
            'answered_at' => $outcome ? now() : null,
        ]);

        return to_route('letters.open', $token);
    }

    /**
     * Formulário de resposta: uma nova carta para o futuro, ligada a esta.
     */
    public function reply(string $token): Response
    {
        $letter = $this->findOrFail($token);
        $goals = $letter->goals;

        return Inertia::render('Home', [
            'maxYearsAhead' => StoreLetterRequest::MAX_YEARS_AHEAD,
            'replyTo' => [
                'token' => $token,
                'subject' => $letter->subject,
                'writtenOn' => $letter->formattedWrittenDate(),
                'isToSelf' => $letter->is_to_self,
                'senderName' => $letter->sender_name,
                'goalsTotal' => $goals->count(),
                'goalsAchieved' => $goals->where('outcome', GoalOutcome::Achieved)->count(),
                // Quem responde é quem recebeu: o e-mail já é dele.
                'readerEmail' => $letter->recipient_email,
                'readerName' => $letter->is_to_self ? $letter->sender_name : $letter->recipient_name,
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

    public function attachment(string $token, LetterAttachment $attachment): SymfonyResponse
    {
        $letter = $this->findOrFail($token);

        abort_unless($attachment->letter_id === $letter->id, 404);

        return $attachment->inlineResponse();
    }

    /**
     * A carta original aparece junto da resposta só para quem já a conhecia:
     * o autor ou o destinatário dela. Nunca para uma terceira pessoa.
     *
     * @return array<string, mixed>|null
     */
    private function visibleParent(Letter $letter): ?array
    {
        $parent = $letter->parent;

        if (! $parent || ! in_array($letter->recipient_email, [$parent->sender_email, $parent->recipient_email], true)) {
            return null;
        }

        return [
            'subject' => $parent->subject,
            'body' => $parent->body,
            'writtenOn' => $parent->formattedWrittenDate(),
            'senderName' => $parent->is_to_self ? null : $parent->sender_name,
            'goals' => LetterPresenter::goals($parent),
        ];
    }

    private function findOrFail(string $token): Letter
    {
        $letter = Letter::findByOpenToken($token);

        abort_unless($letter && $letter->status === LetterStatus::Delivered, 404);

        return $letter;
    }
}
