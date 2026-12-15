<?php

namespace App\Http\Controllers;

use App\Actions\AddCapsuleContribution;
use App\Http\Requests\StoreContributionRequest;
use App\Models\Capsule;
use App\Models\CapsuleContribution;
use App\Support\ConfirmationLinks;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * Página de convite: quem tem o link deixa uma mensagem na cápsula.
 */
class CapsuleInviteController extends Controller
{
    public function show(string $invite): Response
    {
        $capsule = $this->findOrFail($invite);

        return Inertia::render('capsules/Invite', [
            'invite' => $invite,
            'capsule' => [
                'title' => $capsule->title,
                'description' => $capsule->description,
                'organizerName' => $capsule->organizer_name,
                'openDate' => $capsule->formattedOpenDate(),
                'closeDate' => $capsule->formattedCloseDate(),
                'contributionsCount' => $capsule->contributions()->confirmed()->count(),
                'acceptsContributions' => $capsule->acceptsContributions(),
                'isOpen' => $capsule->isOpen(),
            ],
        ]);
    }

    public function store(StoreContributionRequest $request, string $invite, AddCapsuleContribution $addContribution): RedirectResponse
    {
        $capsule = $this->findOrFail($invite);

        abort_unless($capsule->acceptsContributions(), 403, 'Esta cápsula não recebe mais mensagens.');

        $contribution = $addContribution->handle($capsule, $request->validated(), $request->user());

        if ($contribution->confirmed_at) {
            return NoticeController::redirect('success', 'Sua mensagem está na cápsula!', "Ela será lida por todos em {$capsule->formattedOpenDate()}.");
        }

        return NoticeController::redirect(
            'email',
            'Confira seu e-mail',
            "Enviamos um link para {$contribution->author_email}. Sua mensagem só entra na cápsula depois da confirmação.",
            ConfirmationLinks::resendUrl($contribution),
        );
    }

    /**
     * Link assinado do e-mail de confirmação do participante.
     */
    public function confirm(Request $request, CapsuleContribution $contribution): Response|SymfonyResponse
    {
        if (! $request->hasValidSignature()) {
            $resendUrl = ConfirmationLinks::resendUrlForExpiredLink($request, $contribution);

            return NoticeController::render(
                'error',
                'Link inválido ou expirado',
                $resendUrl
                    ? 'O link de confirmação vale por '.ConfirmationLinks::HOURS.' horas. Peça um novo abaixo.'
                    : 'Este link não vale mais. Se a cápsula ainda recebe mensagens, deixe a sua de novo pelo link de convite.',
                $resendUrl,
            )->toResponse($request)->setStatusCode(403);
        }

        $capsule = $contribution->capsule;

        if (! $contribution->confirmed_at) {
            if (! $capsule->acceptsContributions()) {
                return NoticeController::render('info', 'O prazo acabou', 'Esta cápsula não recebe mais mensagens.');
            }
            $contribution->update(['confirmed_at' => now()]);
        }

        return NoticeController::render('success', 'Sua mensagem está na cápsula!', "“{$capsule->title}” será aberta em {$capsule->formattedOpenDate()}.");
    }

    private function findOrFail(string $invite): Capsule
    {
        return Capsule::findByInviteToken($invite) ?? abort(404);
    }
}
