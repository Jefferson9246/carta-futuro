<?php

namespace App\Actions;

use App\Mail\ConfirmContributionMail;
use App\Models\Capsule;
use App\Models\CapsuleContribution;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

class AddCapsuleContribution
{
    /**
     * Registra a mensagem. Quem está logado com o mesmo e-mail verificado entra direto;
     * os demais confirmam o e-mail. Uma mensagem não confirmada anterior do mesmo e-mail é substituída.
     *
     * @param  array<string, mixed>  $data  Dados validados por StoreContributionRequest
     */
    public function handle(Capsule $capsule, array $data, ?User $user = null): CapsuleContribution
    {
        $email = mb_strtolower($user?->email ?? $data['author_email']);
        $trusted = $user?->hasVerifiedEmail() ?? false;

        $capsule->contributions()->where('author_email', $email)->whereNull('confirmed_at')->delete();

        $contribution = $capsule->contributions()->create([
            'author_email' => $email,
            'author_name' => $data['author_name'],
            'body' => $data['body'],
            'confirmed_at' => $trusted ? now() : null,
        ]);

        if (! $trusted) {
            Mail::to($email)->send(new ConfirmContributionMail($contribution, URL::temporarySignedRoute(
                'capsules.contributions.confirm',
                now()->addHours(CreateLetter::CONFIRMATION_HOURS),
                ['contribution' => $contribution->id],
            )));
        }

        return $contribution;
    }
}
