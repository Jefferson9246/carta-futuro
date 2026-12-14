<?php

namespace App\Console\Commands;

use App\Enums\LetterStatus;
use App\Jobs\DeliverLetterJob;
use App\Models\Letter;
use Illuminate\Console\Command;

class DispatchDueLetters extends Command
{
    /** Cartas "enviando" há mais tempo que isso são consideradas travadas. */
    public const STUCK_AFTER_HOURS = 6;

    protected $signature = 'letters:dispatch-due';

    protected $description = 'Coloca na fila a entrega das cartas cuja data já chegou';

    public function handle(): int
    {
        $dispatched = 0;

        Letter::due()
            ->orderBy('deliver_at')
            ->select('id')
            ->chunkById(200, function ($letters) use (&$dispatched) {
                foreach ($letters as $letter) {
                    // Marca como "enviando" de forma atômica: se outra execução
                    // já pegou esta carta, o update afeta 0 linhas e pulamos.
                    $claimed = Letter::whereKey($letter->id)
                        ->where('status', LetterStatus::Scheduled)
                        ->update(['status' => LetterStatus::Sending]);

                    if ($claimed) {
                        DeliverLetterJob::dispatch($letter);
                        $dispatched++;
                    }
                }
            });

        $requeued = $this->requeueStuckLetters();

        $this->info("{$dispatched} carta(s) colocadas na fila; {$requeued} reenfileirada(s).");

        return self::SUCCESS;
    }

    /**
     * Recupera cartas que ficaram em "enviando" (ex.: fila perdida ou limpa).
     * O job ignora cartas que já saíram de "enviando", então não há envio duplicado.
     */
    private function requeueStuckLetters(): int
    {
        $stuck = Letter::where('status', LetterStatus::Sending)
            ->where('updated_at', '<', now()->subHours(self::STUCK_AFTER_HOURS))
            ->get();

        foreach ($stuck as $letter) {
            $letter->touch();
            DeliverLetterJob::dispatch($letter);
        }

        return $stuck->count();
    }
}
