<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Entrega das cartas: verifica a cada minuto se alguma data chegou.
// Em produção, um cron deve rodar `php artisan schedule:run` a cada minuto.
Schedule::command('letters:dispatch-due')->everyMinute()->withoutOverlapping();

// Abertura das cápsulas em grupo.
Schedule::command('capsules:open-due')->everyMinute()->withoutOverlapping();
