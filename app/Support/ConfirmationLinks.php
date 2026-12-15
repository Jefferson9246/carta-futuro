<?php

namespace App\Support;

use App\Enums\CapsuleStatus;
use App\Enums\LetterStatus;
use App\Mail\ConfirmCapsuleMail;
use App\Mail\ConfirmContributionMail;
use App\Mail\ConfirmLetterMail;
use App\Models\Capsule;
use App\Models\CapsuleContribution;
use App\Models\Letter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;

/**
 * Links de confirmação de e-mail enviados a visitantes (cartas, cápsulas e mensagens de cápsula)
 * e o pedido de reenvio quando o e-mail não chega ou o link expira.
 */
class ConfirmationLinks
{
    /** Validade do link de confirmação. */
    public const HOURS = 48;

    /** Validade do link (interno) que permite pedir um novo e-mail. */
    public const RESEND_LINK_HOURS = 24;

    /** Reenvios permitidos por item a cada hora. */
    public const RESENDS_PER_HOUR = 3;

    /**
     * Tipo usado na URL de reenvio => classe do item.
     *
     * @var array<string, class-string<Letter|Capsule|CapsuleContribution>>
     */
    public const TYPES = [
        'carta' => Letter::class,
        'capsula' => Capsule::class,
        'mensagem' => CapsuleContribution::class,
    ];

    public static function send(Letter|Capsule|CapsuleContribution $item): void
    {
        $url = URL::temporarySignedRoute(
            match (true) {
                $item instanceof Letter => 'letters.confirm',
                $item instanceof Capsule => 'capsules.confirm',
                default => 'capsules.contributions.confirm',
            },
            now()->addHours(self::HOURS),
            [self::routeParameter($item) => $item->getKey()],
        );

        $mail = match (true) {
            $item instanceof Letter => new ConfirmLetterMail($item, $url),
            $item instanceof Capsule => new ConfirmCapsuleMail($item, $url),
            default => new ConfirmContributionMail($item, $url),
        };

        Mail::to(self::email($item))->send($mail);
    }

    /**
     * Ainda dá para confirmar? (não confirmado, não cancelado e, nas mensagens, com a cápsula aberta a contribuições)
     */
    public static function isPending(Letter|Capsule|CapsuleContribution $item): bool
    {
        return match (true) {
            $item instanceof Letter => $item->status === LetterStatus::AwaitingConfirmation,
            $item instanceof Capsule => $item->status === CapsuleStatus::AwaitingConfirmation,
            default => $item->confirmed_at === null && $item->capsule->acceptsContributions(),
        };
    }

    public static function email(Letter|Capsule|CapsuleContribution $item): string
    {
        return match (true) {
            $item instanceof Letter => $item->sender_email,
            $item instanceof Capsule => $item->organizer_email,
            default => $item->author_email,
        };
    }

    /**
     * Link assinado para pedir um novo e-mail de confirmação, ou null se não houver o que confirmar.
     */
    public static function resendUrl(Letter|Capsule|CapsuleContribution $item): ?string
    {
        if (! self::isPending($item)) {
            return null;
        }

        return URL::temporarySignedRoute('confirmations.resend', now()->addHours(self::RESEND_LINK_HOURS), [
            'type' => array_search($item::class, self::TYPES, true),
            'id' => $item->getKey(),
        ]);
    }

    /**
     * Para um link de confirmação que falhou: se ele é autêntico mas expirou, oferece o reenvio.
     * Um link adulterado não ganha nada.
     */
    public static function resendUrlForExpiredLink(Request $request, Letter|Capsule|CapsuleContribution $item): ?string
    {
        return URL::hasCorrectSignature($request) ? self::resendUrl($item) : null;
    }

    /**
     * Conta um pedido de reenvio. Retorna false quando o limite por item foi atingido.
     */
    public static function attemptResend(Letter|Capsule|CapsuleContribution $item): bool
    {
        $key = 'confirmation-resend:'.$item::class.':'.$item->getKey();

        if (RateLimiter::tooManyAttempts($key, self::RESENDS_PER_HOUR)) {
            return false;
        }

        RateLimiter::hit($key, 3600);

        return true;
    }

    private static function routeParameter(Letter|Capsule|CapsuleContribution $item): string
    {
        return match (true) {
            $item instanceof Letter => 'letter',
            $item instanceof Capsule => 'capsule',
            default => 'contribution',
        };
    }
}
