<?php

namespace App\Http\Controllers;

use App\Actions\ConfirmCapsule;
use App\Actions\CreateCapsule;
use App\Enums\CapsuleStatus;
use App\Http\Requests\StoreCapsuleRequest;
use App\Http\Requests\StoreLetterRequest;
use App\Models\Capsule;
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

        return to_route('capsules.message')->with('capsuleMessage', [
            'kind' => 'email',
            'title' => 'Confira seu e-mail',
            'text' => "Enviamos um link para {$capsule->organizer_email}. Depois de confirmar, você recebe o link de convite da cápsula.",
        ]);
    }

    /**
     * Link assinado do e-mail de confirmação do organizador.
     */
    public function confirm(Request $request, Capsule $capsule, ConfirmCapsule $confirmCapsule): Response|SymfonyResponse
    {
        if (! $request->hasValidSignature()) {
            return self::message('error', 'Link inválido ou expirado', 'O link de confirmação vale por 48 horas. Crie a cápsula de novo para receber um novo link.')
                ->toResponse($request)->setStatusCode(403);
        }

        if ($confirmCapsule->handle($capsule)) {
            return self::message('success', 'Cápsula confirmada!', "Mandamos para {$capsule->organizer_email} o link de convite e o link para gerenciar a cápsula.");
        }

        return $capsule->status === CapsuleStatus::Cancelled
            ? self::message('info', 'Esta cápsula foi cancelada', 'Se quiser, crie uma nova.')
            : self::message('info', 'Esta cápsula já estava confirmada', 'O link de convite está no e-mail que enviamos.');
    }

    /**
     * Página simples de aviso, alimentada por flash (depois de um POST).
     */
    public function flashMessage(Request $request): Response|RedirectResponse
    {
        $data = $request->session()->get('capsuleMessage');

        return $data ? self::message($data['kind'], $data['title'], $data['text']) : to_route('home');
    }

    /**
     * @param  'success'|'info'|'email'|'error'  $kind
     */
    public static function message(string $kind, string $title, string $text): Response
    {
        return Inertia::render('capsules/Message', compact('kind', 'title', 'text'));
    }
}
