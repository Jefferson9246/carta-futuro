<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Página curta de aviso (confirmações, e-mail enviado, links expirados).
 */
class NoticeController extends Controller
{
    /**
     * Aviso vindo de um redirect (depois de um POST), guardado em flash.
     */
    public function show(Request $request): Response|RedirectResponse
    {
        $notice = $request->session()->get('notice');

        return $notice ? self::render(...$notice) : to_route('home');
    }

    /**
     * @param  'success'|'info'|'email'|'error'  $kind
     * @param  string|null  $resendUrl  Link assinado para pedir um novo e-mail de confirmação
     */
    public static function render(string $kind, string $title, string $text, ?string $resendUrl = null): Response
    {
        return Inertia::render('Notice', compact('kind', 'title', 'text', 'resendUrl'));
    }

    /**
     * Redireciona para a página de aviso.
     *
     * @param  'success'|'info'|'email'|'error'  $kind
     */
    public static function redirect(string $kind, string $title, string $text, ?string $resendUrl = null): RedirectResponse
    {
        return to_route('notice')->with('notice', compact('kind', 'title', 'text', 'resendUrl'));
    }
}
