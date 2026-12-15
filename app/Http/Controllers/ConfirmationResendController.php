<?php

namespace App\Http\Controllers;

use App\Support\ConfirmationLinks;
use Illuminate\Http\RedirectResponse;

/**
 * Envia de novo o e-mail de confirmação de uma carta, cápsula ou mensagem de cápsula.
 * O link desta ação é assinado e só é oferecido a quem acabou de enviar o formulário
 * ou abriu um link de confirmação autêntico que expirou.
 */
class ConfirmationResendController extends Controller
{
    public function __invoke(string $type, string $id): RedirectResponse
    {
        $item = ConfirmationLinks::TYPES[$type]::findOrFail($id);

        if (! ConfirmationLinks::isPending($item)) {
            return NoticeController::redirect('info', 'Não há nada para confirmar', 'Este envio já foi confirmado, cancelado ou não aceita mais confirmação.');
        }

        if (! ConfirmationLinks::attemptResend($item)) {
            return NoticeController::redirect(
                'error',
                'Muitos pedidos de reenvio',
                'Já mandamos alguns e-mails de confirmação na última hora. Confira a caixa de spam ou tente de novo mais tarde.',
                ConfirmationLinks::resendUrl($item),
            );
        }

        ConfirmationLinks::send($item);

        return NoticeController::redirect(
            'email',
            'Enviamos um novo link',
            'Mandamos outro e-mail de confirmação para '.ConfirmationLinks::email($item).'. O link vale por '.ConfirmationLinks::HOURS.' horas.',
            ConfirmationLinks::resendUrl($item),
        );
    }
}
