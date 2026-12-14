<?php

namespace App\Support;

use App\Models\Letter;
use App\Models\LetterAttachment;
use Closure;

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
            // Carta selada a caminho: nem o assunto aparece.
            'subject' => $letter->isContentHidden() ? null : $letter->subject,
            'deliveryDate' => $letter->formattedDeliveryDate(),
            'deliverAt' => $letter->deliver_at->toIso8601String(),
            'createdAt' => $letter->created_at->toIso8601String(),
            'status' => $letter->status->value,
            'statusLabel' => $letter->status->label(),
            'isToSelf' => $letter->is_to_self,
            'recipient' => $letter->recipient_name ?: $letter->recipient_email,
            'isChangeable' => $letter->isChangeable(),
            'canCancel' => $letter->canBeCancelled(),
            'isSealed' => $letter->is_sealed,
            'openedAt' => $letter->opened_at?->toIso8601String(),
            'attachmentsCount' => $letter->attachments_count ?? $letter->attachments()->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function detail(Letter $letter): array
    {
        return [
            ...self::summary($letter),
            'body' => $letter->isContentHidden() ? null : $letter->body,
            'attachments' => $letter->isContentHidden() ? [] : self::ownerAttachments($letter),
        ];
    }

    /**
     * Anexos com URLs para o dono logado.
     *
     * @return list<array<string, mixed>>
     */
    public static function ownerAttachments(Letter $letter): array
    {
        return self::attachments($letter, fn (LetterAttachment $a) => route('my-letters.attachments.show', [$letter, $a]));
    }

    /**
     * Lista de anexos. A URL depende de quem vê: o dono logado ou o link de gerenciamento.
     *
     * @param  Closure(LetterAttachment): string  $url
     * @return list<array<string, mixed>>
     */
    public static function attachments(Letter $letter, Closure $url): array
    {
        return $letter->attachments
            ->sortBy('id')
            ->map(fn (LetterAttachment $a) => [
                'id' => $a->id,
                'name' => $a->original_name,
                'size' => $a->size,
                'url' => $url($a),
            ])
            ->values()
            ->all();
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
            'is_sealed' => $letter->is_sealed,
            'attachments' => [],
            'remove_attachments' => [],
        ];
    }
}
