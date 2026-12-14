<?php

namespace App\Actions;

use App\Enums\LetterStatus;
use App\Mail\ConfirmLetterMail;
use App\Mail\LetterScheduledMail;
use App\Models\Letter;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

class CreateLetter
{
    public function __construct(
        private AttachLetterImages $attachImages,
        private SyncLetterGoals $syncGoals,
    ) {}

    /** Horário local em que as cartas são entregues. */
    public const DELIVERY_TIME = '09:00';

    /** Validade do link de confirmação enviado a visitantes. */
    public const CONFIRMATION_HOURS = 48;

    /**
     * Cria a carta. Usuários com e-mail verificado têm a carta agendada na hora;
     * os demais recebem um link de confirmação por e-mail.
     *
     * @param  array<string, mixed>  $data  Dados já validados por StoreLetterRequest
     */
    public function handle(array $data, ?User $user = null, ?Letter $parent = null): Letter
    {
        $senderEmail = mb_strtolower($user?->email ?? $data['sender_email']);
        $trusted = $user?->hasVerifiedEmail() ?? false;
        [$recipientEmail, $recipientName] = self::recipient($data, $senderEmail, $parent);

        $letter = Letter::create([
            'user_id' => $user?->id,
            'parent_letter_id' => $parent?->id,
            'sender_email' => $senderEmail,
            'sender_name' => $data['sender_name'] ?? $user?->name,
            'recipient_email' => $recipientEmail,
            'recipient_name' => $recipientName,
            'is_to_self' => $data['recipient_type'] === 'self',
            'subject' => $data['subject'],
            'body' => $data['body'],
            'is_sealed' => (bool) ($data['is_sealed'] ?? false),
            'deliver_at' => CarbonImmutable::parse($data['deliver_on'].' '.self::DELIVERY_TIME, $data['timezone'])->utc(),
            'timezone' => $data['timezone'],
            'status' => $trusted ? LetterStatus::Scheduled : LetterStatus::AwaitingConfirmation,
            'confirmed_at' => $trusted ? now() : null,
        ]);

        $this->attachImages->handle($letter, $data['attachments'] ?? []);
        $this->syncGoals->handle($letter, $data['goals'] ?? []);

        if ($trusted) {
            $token = $letter->issueManageToken();
            Mail::to($letter->sender_email)->send(new LetterScheduledMail($letter, $token));
        } else {
            Mail::to($letter->sender_email)->send(new ConfirmLetterMail($letter, $this->confirmationUrl($letter)));
        }

        return $letter;
    }

    /**
     * E-mail e nome de quem recebe, conforme a escolha "para mim", "para outra pessoa"
     * ou "para quem me escreveu" (resposta a uma carta recebida).
     *
     * @param  array<string, mixed>  $data
     * @return array{0: string, 1: string|null}
     */
    public static function recipient(array $data, string $senderEmail, ?Letter $parent): array
    {
        return match ($data['recipient_type']) {
            'self' => [$senderEmail, null],
            'sender' => [$parent->sender_email, $parent->sender_name],
            default => [mb_strtolower($data['recipient_email']), $data['recipient_name'] ?? null],
        };
    }

    public function confirmationUrl(Letter $letter): string
    {
        return URL::temporarySignedRoute(
            'letters.confirm',
            now()->addHours(self::CONFIRMATION_HOURS),
            ['letter' => $letter->id],
        );
    }
}
