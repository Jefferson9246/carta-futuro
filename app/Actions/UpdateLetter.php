<?php

namespace App\Actions;

use App\Models\Letter;
use Carbon\CarbonImmutable;

class UpdateLetter
{
    public function __construct(
        private AttachLetterImages $attachImages,
        private SyncLetterGoals $syncGoals,
    ) {}

    /**
     * @param  array<string, mixed>  $data  Dados validados por UpdateLetterRequest
     */
    public function handle(Letter $letter, array $data): Letter
    {
        [$recipientEmail, $recipientName] = CreateLetter::recipient($data, $letter->sender_email, $letter->parent);

        $letter->fill([
            'subject' => $data['subject'],
            'body' => $data['body'],
            // Dá para selar na edição; o contrário não, porque carta selada não é editável.
            'is_sealed' => (bool) ($data['is_sealed'] ?? false),
            'sender_name' => $data['sender_name'] ?? null,
            'deliver_at' => CarbonImmutable::parse($data['deliver_on'].' '.CreateLetter::DELIVERY_TIME, $data['timezone'])->utc(),
            'timezone' => $data['timezone'],
            'is_to_self' => $data['recipient_type'] === 'self',
            'recipient_email' => $recipientEmail,
            'recipient_name' => $recipientName,
        ]);

        $letter->save();

        // Apaga um a um para que os arquivos também saiam do disco.
        if (! empty($data['remove_attachments'])) {
            $letter->attachments()->whereIn('id', $data['remove_attachments'])->get()->each->delete();
        }

        $this->attachImages->handle($letter, $data['attachments'] ?? []);
        $this->syncGoals->handle($letter, $data['goals'] ?? []);

        return $letter;
    }
}
