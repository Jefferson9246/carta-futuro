<?php

namespace App\Listeners;

use App\Actions\ClaimGuestLetters;
use App\Models\User;
use Illuminate\Auth\Events\Verified;

class ClaimGuestLettersOnVerification
{
    public function __construct(private ClaimGuestLetters $claim) {}

    public function handle(Verified $event): void
    {
        if ($event->user instanceof User) {
            $this->claim->handle($event->user);
        }
    }
}
