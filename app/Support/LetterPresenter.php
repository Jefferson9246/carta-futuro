<?php

namespace App\Support;

use App\Models\Letter;
use App\Models\LetterAttachment;
use App\Models\LetterGoal;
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
            'isSurpriseDate' => $letter->is_surprise_date,
            'createdAt' => $letter->created_at->toIso8601String(),
            'status' => $letter->status->value,
            'statusLabel' => $letter->status->label(),
            'isToSelf' => $letter->is_to_self,
            'recipient' => $letter->recipientLabel(),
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
            'voice' => $letter->isContentHidden() ? null : self::ownerVoice($letter),
            'goals' => $letter->isContentHidden() ? [] : self::goals($letter),
            'parent' => self::ownLinkedLetter($letter, $letter->parent),
            'replies' => $letter->replies()->orderBy('deliver_at')->get()
                ->map(fn (Letter $reply) => self::ownLinkedLetter($letter, $reply))
                ->filter()
                ->values()
                ->all(),
        ];
    }

    /**
     * Metas e previsões, com o resultado marcado na abertura (se houver).
     *
     * @return list<array<string, mixed>>
     */
    public static function goals(Letter $letter): array
    {
        return $letter->goals
            ->map(fn (LetterGoal $goal) => [
                'id' => $goal->id,
                'text' => $goal->text,
                'outcome' => $goal->outcome?->value,
                'outcomeLabel' => $goal->outcome?->label(),
            ])
            ->values()
            ->all();
    }

    /**
     * Carta ligada (original ou resposta) que o mesmo usuário pode abrir no painel.
     *
     * @return array<string, mixed>|null
     */
    private static function ownLinkedLetter(Letter $letter, ?Letter $linked): ?array
    {
        if (! $linked || $letter->user_id === null || $linked->user_id !== $letter->user_id) {
            return null;
        }

        return [
            'id' => $linked->id,
            'subject' => $linked->isContentHidden() ? null : $linked->subject,
            'writtenOn' => $linked->formattedWrittenDate(),
            'deliveryDate' => $linked->formattedDeliveryDate(),
            'status' => $linked->status->value,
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
            ->where('kind', LetterAttachment::KIND_IMAGE)
            ->sortBy('id')
            ->map(fn (LetterAttachment $a) => self::attachmentItem($a, $url))
            ->values()
            ->all();
    }

    /**
     * Mensagem de voz da carta (no máximo uma).
     *
     * @param  Closure(LetterAttachment): string  $url
     * @return array<string, mixed>|null
     */
    public static function voice(Letter $letter, Closure $url): ?array
    {
        $voice = $letter->attachments->firstWhere('kind', LetterAttachment::KIND_AUDIO);

        return $voice ? self::attachmentItem($voice, $url) : null;
    }

    /**
     * Mensagem de voz com URL para o dono logado.
     *
     * @return array<string, mixed>|null
     */
    public static function ownerVoice(Letter $letter): ?array
    {
        return self::voice($letter, fn (LetterAttachment $a) => route('my-letters.attachments.show', [$letter, $a]));
    }

    /**
     * @param  Closure(LetterAttachment): string  $url
     * @return array<string, mixed>
     */
    private static function attachmentItem(LetterAttachment $attachment, Closure $url): array
    {
        return [
            'id' => $attachment->id,
            'name' => $attachment->original_name,
            'size' => $attachment->size,
            'mime' => $attachment->mime,
            'url' => $url($attachment),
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
            'date_mode' => $letter->is_surprise_date ? 'surprise' : 'exact',
            // Na data surpresa, o dia sorteado não vai para o formulário.
            'deliver_on' => $letter->is_surprise_date ? '' : $letter->deliver_at->copy()->setTimezone($letter->timezone)->toDateString(),
            'deliver_from' => $letter->surprise_from?->toDateString() ?? '',
            'deliver_until' => $letter->surprise_until?->toDateString() ?? '',
            'timezone' => $letter->timezone,
            'sender_name' => $letter->sender_name ?? '',
            'recipient_type' => match (true) {
                $letter->is_to_self => 'self',
                $letter->isReplyToParentSender() => 'sender',
                default => 'other',
            },
            'recipient_email' => $letter->is_to_self || $letter->isReplyToParentSender() ? '' : $letter->recipient_email,
            'recipient_name' => $letter->recipient_name ?? '',
            'is_sealed' => $letter->is_sealed,
            'goals' => $letter->goals->pluck('text')->all(),
            'attachments' => [],
            'voice' => null,
            'remove_attachments' => [],
        ];
    }
}
