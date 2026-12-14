<?php

namespace App\Support;

use App\Models\Letter;

/**
 * Converte cartas para os dados que as páginas Vue recebem.
 * Nunca expõe e-mails do remetente nem o hash do token.
 */
class LetterPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function summary(Letter $letter): array
    {
        return [
            'id' => $letter->id,
            'subject' => $letter->subject,
            'deliveryDate' => $letter->formattedDeliveryDate(),
            'deliverAt' => $letter->deliver_at->toIso8601String(),
            'createdAt' => $letter->created_at->toIso8601String(),
            'status' => $letter->status->value,
            'statusLabel' => $letter->status->label(),
            'isToSelf' => $letter->is_to_self,
            'recipient' => $letter->recipient_name ?: $letter->recipient_email,
            'visibility' => $letter->visibility->value,
            'visibilityLabel' => $letter->visibility->label(),
            'moderationLabel' => $letter->moderation_status?->label(),
            'isChangeable' => $letter->isChangeable(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function detail(Letter $letter): array
    {
        return [
            ...self::summary($letter),
            'body' => $letter->body,
        ];
    }

    /**
     * Valores iniciais do formulário de edição.
     *
     * @return array<string, mixed>
     */
    public static function formValues(Letter $letter): array
    {
        return [
            'subject' => $letter->subject,
            'body' => $letter->body,
            'deliver_on' => $letter->deliver_at->copy()->setTimezone($letter->timezone)->toDateString(),
            'timezone' => $letter->timezone,
            'sender_name' => $letter->sender_name ?? '',
            'recipient_type' => $letter->is_to_self ? 'self' : 'other',
            'recipient_email' => $letter->is_to_self ? '' : $letter->recipient_email,
            'recipient_name' => $letter->recipient_name ?? '',
            'visibility' => $letter->visibility->value,
        ];
    }
}
