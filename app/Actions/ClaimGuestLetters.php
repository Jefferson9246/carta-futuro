<?php

namespace App\Actions;

use App\Models\Capsule;
use App\Models\Letter;
use App\Models\User;

class ClaimGuestLetters
{
    /**
     * Vincula à conta as cartas escritas (e as cápsulas criadas) como visitante com o mesmo e-mail.
     * Só deve ser chamado depois que o usuário provou ser dono do e-mail.
     *
     * @return int Quantidade de cartas vinculadas
     */
    public function handle(User $user): int
    {
        if (! $user->hasVerifiedEmail()) {
            return 0;
        }

        Capsule::whereNull('user_id')
            ->where('organizer_email', mb_strtolower($user->email))
            ->update(['user_id' => $user->id]);

        return Letter::whereNull('user_id')
            ->where('sender_email', mb_strtolower($user->email))
            ->update(['user_id' => $user->id]);
    }
}
