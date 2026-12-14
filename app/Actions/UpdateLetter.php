<?php

namespace App\Actions;

use App\Enums\LetterVisibility;
use App\Enums\ModerationStatus;
use App\Models\Letter;
use Carbon\CarbonImmutable;

class UpdateLetter
{
    /**
     * @param  array<string, mixed>  $data  Dados validados por UpdateLetterRequest
     */
    public function handle(Letter $letter, array $data): Letter
    {
        $toSelf = $data['recipient_type'] === 'self';
        $visibility = LetterVisibility::from($data['visibility']);

        $letter->fill([
            'subject' => $data['subject'],
            'body' => $data['body'],
            'sender_name' => $data['sender_name'] ?? null,
            'deliver_at' => CarbonImmutable::parse($data['deliver_on'].' '.CreateLetter::DELIVERY_TIME, $data['timezone'])->utc(),
            'timezone' => $data['timezone'],
            'is_to_self' => $toSelf,
            'recipient_email' => $toSelf ? $letter->sender_email : mb_strtolower($data['recipient_email']),
            'recipient_name' => $toSelf ? null : ($data['recipient_name'] ?? null),
            'visibility' => $visibility,
        ]);

        // Carta pública que mudou de texto (ou acabou de ficar pública)
        // volta para a fila de moderação.
        if ($visibility === LetterVisibility::Private) {
            $letter->moderation_status = null;
            $letter->moderated_at = null;
        } elseif ($letter->isDirty(['subject', 'body', 'visibility'])) {
            $letter->moderation_status = ModerationStatus::Pending;
            $letter->moderated_at = null;
        }

        $letter->save();

        return $letter;
    }
}
