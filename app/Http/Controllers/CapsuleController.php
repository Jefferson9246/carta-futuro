<?php

namespace App\Http\Controllers;

use App\Actions\ConfirmCapsule;
use App\Actions\CreateCapsule;
use App\Enums\CapsuleStatus;
use App\Http\Requests\StoreCapsuleRequest;
use App\Http\Requests\StoreLetterRequest;
use App\Models\Capsule;
use App\Support\ConfirmationLinks;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * Criação e confirmação de cápsulas em grupo.
 */
class CapsuleController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('capsules/Create', [
            'maxYearsAhead' => StoreLetterRequest::MAX_YEARS_AHEAD,
        ]);
    }

    public function store(StoreCapsuleRequest $request, CreateCapsule $createCapsule): RedirectResponse
    {
        $capsule = $createCapsule->handle($request->validated(), $request->user());

        if ($capsule->status === CapsuleStatus::Collecting) {
            return to_route('my-capsules.show', $capsule)->with('status', 'Cápsula criada! Compartilhe o link de convite.');
        }

        return NoticeController::redirect(
            'email',
            'Confira seu e-mail',
            "Enviamos um link para {$capsule->organizer_email}. Depois de confirmar, você recebe o link de convite da cápsula.",
            ConfirmationLinks::resendUrl($capsule),
        );
    }

    /**
     * Link assinado do e-mail de confirmação do organizador.
     */
    public function confirm(Request $request, Capsule $capsule, ConfirmCapsule $confirmCapsule): Response|SymfonyResponse
    {
        if (! $request->hasValidSignature()) {
            $resendUrl = ConfirmationLinks::resendUrlForExpiredLink($request, $capsule);

            return NoticeController::render(
                'error',
                'Link inválido ou expirado',
                $resendUrl
                    ? 'O link de confirmação vale por '.ConfirmationLinks::HOURS.' horas. Peça um novo abaixo.'
                    : 'Este link não é válido. Se a cápsula ainda não foi confirmada, crie de novo.',
                $resendUrl,
            )->toResponse($request)->setStatusCode(403);
        }

        if ($confirmCapsule->handle($capsule)) {
            return NoticeController::render('success', 'Cápsula confirmada!', "Mandamos para {$capsule->organizer_email} o link de convite e o link para gerenciar a cápsula.");
        }

        return $capsule->status === CapsuleStatus::Cancelled
            ? NoticeController::render('info', 'Esta cápsula foi cancelada', 'Se quiser, crie uma nova.')
            : NoticeController::render('info', 'Esta cápsula já estava confirmada', 'O link de convite está no e-mail que enviamos.');
    }
}
