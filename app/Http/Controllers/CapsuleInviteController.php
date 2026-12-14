<?php

namespace App\Http\Controllers;

use App\Actions\AddCapsuleContribution;
use App\Http\Requests\StoreContributionRequest;
use App\Models\Capsule;
use App\Models\CapsuleContribution;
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

        $message = $contribution->confirmed_at
            ? ['kind' => 'success', 'title' => 'Sua mensagem está na cápsula!', 'text' => "Ela será lida por todos em {$capsule->formattedOpenDate()}."]
            : ['kind' => 'email', 'title' => 'Confira seu e-mail', 'text' => "Enviamos um link para {$contribution->author_email}. Sua mensagem só entra na cápsula depois da confirmação."];

        return to_route('capsules.message')->with('capsuleMessage', $message);
    }

    /**
     * Link assinado do e-mail de confirmação do participante.
     */
    public function confirm(Request $request, CapsuleContribution $contribution): Response|SymfonyResponse
    {
        if (! $request->hasValidSignature()) {
            return CapsuleController::message('error', 'Link inválido ou expirado', 'O link vale por 48 horas. Deixe a mensagem de novo pelo link de convite.')
                ->toResponse($request)->setStatusCode(403);
        }

        $capsule = $contribution->capsule;

        if (! $contribution->confirmed_at) {
            if (! $capsule->acceptsContributions()) {
                return CapsuleController::message('info', 'O prazo acabou', 'Esta cápsula não recebe mais mensagens.');
            }
            $contribution->update(['confirmed_at' => now()]);
        }

        return CapsuleController::message('success', 'Sua mensagem está na cápsula!', "“{$capsule->title}” será aberta em {$capsule->formattedOpenDate()}.");
    }

    private function findOrFail(string $invite): Capsule
    {
        return Capsule::findByInviteToken($invite) ?? abort(404);
    }
}
