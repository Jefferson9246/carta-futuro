<?php

namespace App\Actions;

use App\Enums\LetterStatus;
use App\Enums\LetterVisibility;
use App\Enums\ModerationStatus;
use App\Mail\ConfirmLetterMail;
use App\Mail\LetterScheduledMail;
use App\Models\Letter;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

class CreateLetter
{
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
    public function handle(array $data, ?User $user = null): Letter
    {
        $senderEmail = mb_strtolower($user?->email ?? $data['sender_email']);
        $toSelf = $data['recipient_type'] === 'self';
        $visibility = LetterVisibility::from($data['visibility']);
        $trusted = $user?->hasVerifiedEmail() ?? false;

        $letter = Letter::create([
            'user_id' => $user?->id,
            'sender_email' => $senderEmail,
            'sender_name' => $data['sender_name'] ?? $user?->name,
            'recipient_email' => $toSelf ? $senderEmail : mb_strtolower($data['recipient_email']),
            'recipient_name' => $toSelf ? null : ($data['recipient_name'] ?? null),
            'is_to_self' => $toSelf,
            'subject' => $data['subject'],
            'body' => $data['body'],
            'deliver_at' => CarbonImmutable::parse($data['deliver_on'].' '.self::DELIVERY_TIME, $data['timezone'])->utc(),
            'timezone' => $data['timezone'],
            'status' => $trusted ? LetterStatus::Scheduled : LetterStatus::AwaitingConfirmation,
            'confirmed_at' => $trusted ? now() : null,
            'visibility' => $visibility,
            'moderation_status' => $visibility === LetterVisibility::PublicAnonymous ? ModerationStatus::Pending : null,
        ]);

        if ($trusted) {
            $token = $letter->issueManageToken();
            Mail::to($letter->sender_email)->send(new LetterScheduledMail($letter, $token));
        } else {
            Mail::to($letter->sender_email)->send(new ConfirmLetterMail($letter, $this->confirmationUrl($letter)));
        }

        return $letter;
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
