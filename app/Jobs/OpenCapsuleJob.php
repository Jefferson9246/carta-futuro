<?php

namespace App\Jobs;

use App\Enums\CapsuleStatus;
use App\Mail\CapsuleOpenedMail;
use App\Models\Capsule;
use App\Models\CapsuleContribution;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Abre a cápsula: manda a cada participante confirmado (e ao organizador)
 * um link pessoal. Quem já foi avisado é pulado, então as novas tentativas
 * não repetem e-mails.
 */
class OpenCapsuleJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public Capsule $capsule) {}

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [60, 300, 900, 3600];
    }

    public function handle(): void
    {
        $capsule = $this->capsule->fresh();

        if ($capsule?->status !== CapsuleStatus::Sending) {
            return;
        }

        $contributions = $capsule->contributions()->confirmed()->get();

        foreach ($contributions->whereNull('notified_at') as $contribution) {
            /** @var CapsuleContribution $contribution */
            $token = $contribution->issueOpenToken();
            Mail::to($contribution->author_email, $contribution->author_name)
                ->send(new CapsuleOpenedMail($capsule, $token, $contribution->author_name));
            $contribution->forceFill(['notified_at' => now()])->save();
        }

        // O organizador recebe o próprio link se não deixou mensagem (aí já foi avisado acima).
        $organizerContributed = $contributions->contains('author_email', $capsule->organizer_email);

        if (! $organizerContributed && ! $capsule->organizer_notified_at) {
            $token = $capsule->issueOpenToken();
            Mail::to($capsule->organizer_email, $capsule->organizer_name)
                ->send(new CapsuleOpenedMail($capsule, $token, $capsule->organizer_name));
            $capsule->forceFill(['organizer_notified_at' => now()])->save();
        }

        $capsule->update(['status' => CapsuleStatus::Opened, 'opened_at' => now()]);
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('Falha ao abrir cápsula', [
            'capsule_id' => $this->capsule->getKey(),
            'error' => $exception?->getMessage(),
        ]);
    }
}
