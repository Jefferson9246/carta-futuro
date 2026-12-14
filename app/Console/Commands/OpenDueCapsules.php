<?php

namespace App\Console\Commands;

use App\Enums\CapsuleStatus;
use App\Jobs\OpenCapsuleJob;
use App\Models\Capsule;
use Illuminate\Console\Command;

class OpenDueCapsules extends Command
{
    protected $signature = 'capsules:open-due';

    protected $description = 'Coloca na fila a abertura das cápsulas cuja data chegou';

    public function handle(): int
    {
        $opened = 0;

        foreach (Capsule::due()->select('id')->cursor() as $capsule) {
            // Mesmo esquema das cartas: marca "abrindo" de forma atômica.
            $claimed = Capsule::whereKey($capsule->id)
                ->where('status', CapsuleStatus::Collecting)
                ->update(['status' => CapsuleStatus::Sending]);

            if ($claimed) {
                OpenCapsuleJob::dispatch($capsule);
                $opened++;
            }
        }

        // Cápsulas travadas em "abrindo" (fila perdida): o job pula quem já foi avisado.
        $stuck = Capsule::where('status', CapsuleStatus::Sending)
            ->where('updated_at', '<', now()->subHours(DispatchDueLetters::STUCK_AFTER_HOURS))
            ->get();

        foreach ($stuck as $capsule) {
            $capsule->touch();
            OpenCapsuleJob::dispatch($capsule);
        }

        $this->info("{$opened} cápsula(s) colocadas na fila; {$stuck->count()} reenfileirada(s).");

        return self::SUCCESS;
    }
}
