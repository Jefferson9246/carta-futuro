<?php

namespace App\Actions;

use App\Enums\CapsuleStatus;
use App\Mail\ConfirmCapsuleMail;
use App\Models\Capsule;
use App\Models\User;
use App\Support\DeliverySchedule;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

class CreateCapsule
{
    public function __construct(private ConfirmCapsule $confirmCapsule) {}

    /**
     * Cria a cápsula. Organizador com e-mail verificado já recebe o convite;
     * os demais confirmam o e-mail antes.
     *
     * @param  array<string, mixed>  $data  Dados validados por StoreCapsuleRequest
     */
    public function handle(array $data, ?User $user = null): Capsule
    {
        $timezone = $data['timezone'];
        $opensAt = CarbonImmutable::parse($data['opens_on'].' '.DeliverySchedule::DELIVERY_TIME, $timezone)->utc();
        // Recebe mensagens até o fim do dia escolhido, mas nunca depois da abertura.
        $closesAt = CarbonImmutable::parse($data['closes_on'].' 23:59:59', $timezone)->utc();

        $capsule = Capsule::create([
            'user_id' => $user?->id,
            'organizer_email' => mb_strtolower($user?->email ?? $data['organizer_email']),
            'organizer_name' => $data['organizer_name'] ?? $user?->name,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'opens_at' => $opensAt,
            'contributions_close_at' => $closesAt->min($opensAt),
            'timezone' => $timezone,
            'status' => CapsuleStatus::AwaitingConfirmation,
        ]);

        if ($user?->hasVerifiedEmail()) {
            $this->confirmCapsule->handle($capsule);
        } else {
            Mail::to($capsule->organizer_email)->send(new ConfirmCapsuleMail($capsule, URL::temporarySignedRoute(
                'capsules.confirm',
                now()->addHours(CreateLetter::CONFIRMATION_HOURS),
                ['capsule' => $capsule->id],
            )));
        }

        return $capsule;
    }
}
