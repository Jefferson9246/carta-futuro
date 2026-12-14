<?php

namespace App\Policies;

use App\Enums\LetterStatus;
use App\Models\Letter;
use App\Models\User;

class LetterPolicy
{
    public function view(User $user, Letter $letter): bool
    {
        return $letter->user_id === $user->id;
    }

    /** Editar ou cancelar: só antes da entrega começar. */
    public function update(User $user, Letter $letter): bool
    {
        return $this->view($user, $letter) && $letter->isChangeable();
    }

    /**
     * Agendar direto pelo painel uma carta que ainda aguardava confirmação.
     * Ter o e-mail verificado na conta já prova a posse do e-mail.
     */
    public function confirm(User $user, Letter $letter): bool
    {
        return $this->view($user, $letter)
            && $user->hasVerifiedEmail()
            && $letter->status === LetterStatus::AwaitingConfirmation;
    }
}
