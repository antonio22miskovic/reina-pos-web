<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Reina: expira pagos manuales que superaron las 48h cada hora.
        $schedule->command('reina:expire-pending-payments')->hourly();

        // Reina: envía D+3 y D+7 de onboarding todos los días a medianoche.
        $schedule->command('reina:send-onboarding-emails')->dailyAt('00:00');

        // Reina: materializa cohortes del funnel semanalmente (domingos 02:00).
        $schedule->command('reina:materialize-funnel-cohorts')->weeklyOn(0, '02:00');
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
