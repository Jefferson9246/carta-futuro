<?php

namespace App\Actions;

use App\Enums\LetterStatus;
use App\Mail\LetterScheduledMail;
use App\Models\Letter;
use Illuminate\Support\Facades\Mail;

class ConfirmLetter
{
    /**
     * Confirma o e-mail do remetente e agenda a carta.
     * Retorna false se a carta já tinha saído do estado "aguardando confirmação".
     */
    public function handle(Letter $letter): bool
    {
        $updated = Letter::whereKey($letter->id)
            ->where('status', LetterStatus::AwaitingConfirmation)
            ->update([
                'status' => LetterStatus::Scheduled,
                'confirmed_at' => now(),
            ]);

        if ($updated === 0) {
            return false;
        }

        $letter->refresh();
        $token = $letter->issueManageToken();

        Mail::to($letter->sender_email)->send(new LetterScheduledMail($letter, $token));

        return true;
    }
}
