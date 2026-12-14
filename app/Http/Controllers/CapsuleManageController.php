<?php

namespace App\Http\Controllers;

use App\Enums\CapsuleStatus;
use App\Models\Capsule;
use App\Models\CapsuleContribution;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Gerenciamento da cápsula pelo organizador: pelo link secreto do e-mail
 * ou pelo painel, quando está logado. O conteúdo das mensagens nunca aparece
 * antes da abertura; o organizador vê quem participou e pode remover mensagens.
 */
class CapsuleManageController extends Controller
{
    public function show(string $token): Response
    {
        $capsule = $this->byToken($token);

        return $this->render($capsule, [
            'remove' => fn (CapsuleContribution $c) => route('capsules.manage.remove', [$token, $c]),
            'cancel' => route('capsules.manage.cancel', $token),
        ]);
    }

    public function remove(string $token, CapsuleContribution $contribution): RedirectResponse
    {
        $capsule = $this->byToken($token);
        $this->removeFrom($capsule, $contribution);

        return to_route('capsules.manage', $token)->with('status', 'Mensagem removida.');
    }

    public function cancel(string $token): RedirectResponse
    {
        $this->cancelCapsule($this->byToken($token));

        return to_route('capsules.manage', $token)->with('status', 'Cápsula cancelada.');
    }

    public function showOwned(Request $request, Capsule $capsule): Response
    {
        $this->authorizeOwner($request, $capsule);

        return $this->render($capsule, [
            'remove' => fn (CapsuleContribution $c) => route('my-capsules.remove', [$capsule, $c]),
            'cancel' => route('my-capsules.cancel', $capsule),
        ], inLayout: true);
    }

    public function removeOwned(Request $request, Capsule $capsule, CapsuleContribution $contribution): RedirectResponse
    {
        $this->authorizeOwner($request, $capsule);
        $this->removeFrom($capsule, $contribution);

        return to_route('my-capsules.show', $capsule)->with('status', 'Mensagem removida.');
    }

    public function cancelOwned(Request $request, Capsule $capsule): RedirectResponse
    {
        $this->authorizeOwner($request, $capsule);
        $this->cancelCapsule($capsule);

        return to_route('my-capsules.show', $capsule)->with('status', 'Cápsula cancelada.');
    }

    /**
     * @param  array{remove: \Closure(CapsuleContribution): string, cancel: string}  $urls
     */
    private function render(Capsule $capsule, array $urls, bool $inLayout = false): Response
    {
        $canEdit = $capsule->canBeCancelled();

        return Inertia::render('capsules/Manage', [
            'inLayout' => $inLayout,
            'capsule' => [
                'title' => $capsule->title,
                'description' => $capsule->description,
                'status' => $capsule->status->value,
                'statusLabel' => $capsule->status->label(),
                'openDate' => $capsule->formattedOpenDate(),
                'closeDate' => $capsule->formattedCloseDate(),
                'inviteUrl' => $capsule->status === CapsuleStatus::Collecting ? $capsule->inviteUrl() : null,
                'acceptsContributions' => $capsule->acceptsContributions(),
                'canCancel' => $canEdit,
                'cancelUrl' => $urls['cancel'],
            ],
            'contributions' => $capsule->contributions()->confirmed()->orderBy('confirmed_at')->orderBy('id')->get()
                ->map(fn (CapsuleContribution $c) => [
                    'id' => $c->id,
                    'authorName' => $c->author_name,
                    'confirmedAt' => $c->confirmed_at->toIso8601String(),
                    'removeUrl' => $canEdit ? $urls['remove']($c) : null,
                ]),
        ]);
    }

    private function removeFrom(Capsule $capsule, CapsuleContribution $contribution): void
    {
        abort_unless($contribution->capsule_id === $capsule->id, 404);
        abort_unless($capsule->canBeCancelled(), 403);

        $contribution->delete();
    }

    private function cancelCapsule(Capsule $capsule): void
    {
        if ($capsule->canBeCancelled()) {
            $capsule->update(['status' => CapsuleStatus::Cancelled]);
        }
    }

    private function byToken(string $token): Capsule
    {
        return Capsule::findByManageToken($token) ?? abort(404);
    }

    private function authorizeOwner(Request $request, Capsule $capsule): void
    {
        abort_unless($capsule->user_id !== null && $capsule->user_id === $request->user()->id, 403);
    }
}
