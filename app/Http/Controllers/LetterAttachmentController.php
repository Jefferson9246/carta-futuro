<?php

namespace App\Http\Controllers;

use App\Models\Letter;
use App\Models\LetterAttachment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Exibe e remove as imagens anexadas. Os arquivos ficam no disco privado e só
 * saem por aqui: para o dono logado ou para quem tem o link de gerenciamento.
 */
class LetterAttachmentController extends Controller
{
    /** Dono logado (a rota usa scoped bindings: o anexo pertence à carta). */
    public function show(Letter $letter, LetterAttachment $attachment): StreamedResponse
    {
        Gate::authorize('view', $letter);
        abort_if($letter->isContentHidden(), 403);

        return $attachment->inlineResponse();
    }

    /** Visitante com o link secreto de gerenciamento. */
    public function showForToken(string $token, LetterAttachment $attachment): StreamedResponse
    {
        $letter = $this->letterForToken($token, $attachment);
        abort_if($letter->isContentHidden(), 403);

        return $attachment->inlineResponse();
    }

    public function destroyForToken(string $token, LetterAttachment $attachment): RedirectResponse
    {
        $letter = $this->letterForToken($token, $attachment);

        abort_unless($letter->isChangeable(), 403);

        $attachment->delete();

        return to_route('letters.manage', $token);
    }

    private function letterForToken(string $token, LetterAttachment $attachment): Letter
    {
        $letter = Letter::findByManageToken($token);

        abort_unless($letter && $attachment->letter_id === $letter->id, 404);

        return $letter;
    }
}
