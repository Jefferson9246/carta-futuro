<?php

namespace App\Actions;

use App\Enums\CapsuleStatus;
use App\Mail\CapsuleReadyMail;
use App\Models\Capsule;
use Illuminate\Support\Facades\Mail;

class ConfirmCapsule
{
    /**
     * Abre a cápsula para mensagens e manda ao organizador o link de convite
     * e o link de gerenciamento. Devolve false se ela não aguardava confirmação.
     */
    public function handle(Capsule $capsule): bool
    {
        $confirmed = Capsule::whereKey($capsule->id)
            ->where('status', CapsuleStatus::AwaitingConfirmation)
            ->update(['status' => CapsuleStatus::Collecting, 'confirmed_at' => now()]);

        if (! $confirmed) {
            return false;
        }

        $capsule->refresh();
        $capsule->issueInviteToken();
        $manageToken = $capsule->issueManageToken();

        Mail::to($capsule->organizer_email)->send(new CapsuleReadyMail($capsule, $manageToken));

        return true;
    }
}
