<?php

namespace App\Jobs;

use App\Enums\LetterStatus;
use App\Mail\FutureLetterMail;
use App\Models\Letter;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class DeliverLetterJob implements ShouldQueue
{
    use Queueable;

    /** Total de tentativas antes de marcar a carta como "falhou". */
    public int $tries = 5;

    /** Se a carta for apagada antes da entrega, o job é descartado. */
    public bool $deleteWhenMissingModels = true;

    public function __construct(public Letter $letter) {}

    /**
     * Espera entre as tentativas: 1 min, 5 min, 15 min, 1 h.
     *
     * @return list<int>
     */
    public function backoff(): array
    {
        return [60, 300, 900, 3600];
    }

    public function handle(): void
    {
        $letter = $this->letter->fresh();

        // Só entrega cartas que o comando marcou como "enviando".
        // Protege contra jobs duplicados e cartas canceladas no meio do caminho.
        if ($letter?->status !== LetterStatus::Sending) {
            return;
        }

        $letter->increment('attempts');

        // Um token novo a cada tentativa: vale o link do e-mail que de fato saiu.
        $openToken = $letter->issueOpenToken();

        Mail::to($letter->recipient_email, $letter->recipient_name)->send(new FutureLetterMail($letter, $openToken));

        $letter->update([
            'status' => LetterStatus::Delivered,
            'delivered_at' => now(),
            'failure_reason' => null,
        ]);
    }

    /**
     * Chamado quando todas as tentativas se esgotam.
     */
    public function failed(?Throwable $exception): void
    {
        Letter::whereKey($this->letter->getKey())
            ->where('status', LetterStatus::Sending)
            ->update([
                'status' => LetterStatus::Failed,
                'failure_reason' => Str::limit($exception?->getMessage() ?? 'Erro desconhecido', 1000),
            ]);

        Log::error('Falha ao entregar carta', [
            'letter_id' => $this->letter->getKey(),
            'error' => $exception?->getMessage(),
        ]);
    }
}
