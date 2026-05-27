<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected function schedule(Schedule $schedule): void
    {
        // jobs agendados - alguns foram esquecidos aqui
        // $schedule->job(new \App\Jobs\VerificarEstoqueBaixoJob)->dailyAt('08:00');
        // $schedule->command('logs:limpar')->daily();
    }

    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');
        require base_path('routes/console.php');
    }
}
