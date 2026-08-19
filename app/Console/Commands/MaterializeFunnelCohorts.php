<?php

namespace App\Console\Commands;

use App\Models\TrackingEvent;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * Materializa cohortes de funnel en una tabla de lectura rápida.
 *
 * Para cada `cohort_week` (lunes de la semana de registro) calcula:
 *  - registered_count: usuarios que se registraron esa semana
 *  - trialed_count: que llegaron a tener trial
 *  - paid_count: que pagaron
 *  - conversion_*: ratios
 *
 * Vive en `funnel_cohorts` (tabla separada para no saturar `tracking_events`).
 * Se corre semanalmente (cron domingos).
 */
class MaterializeFunnelCohorts extends Command
{
    protected $signature = 'reina:materialize-funnel-cohorts {--weeks=8}';
    protected $description = 'Materializa cohortes trial→paid en funnel_cohorts.';

    public function handle(): int
    {
        $weeks = (int) $this->option('weeks');
        $since = Carbon::now()->subWeeks($weeks)->startOfWeek();
        $count = 0;

        // Lista cohortes únicas (dentro de la ventana).
        $cohorts = TrackingEvent::where('event_name', 'register_completed')
            ->where('created_at', '>=', $since)
            ->get()
            ->pluck('properties.cohort_week')
            ->filter()
            ->unique()
            ->sort()
            ->values()
            // Filtra cohortes que estén dentro de la ventana --weeks.
            ->filter(function ($cw) use ($since) {
                try {
                    return Carbon::parse($cw)->gte($since);
                } catch (\Throwable) {
                    return false;
                }
            })
            ->values();

        foreach ($cohorts as $cohortWeek) {
            $weekStart = Carbon::parse($cohortWeek);
            $weekEnd = $weekStart->copy()->endOfWeek();

            $registered = TrackingEvent::where('event_name', 'register_completed')
                ->where('properties->cohort_week', $cohortWeek)
                ->distinct('user_id')
                ->count('user_id');

            $userIds = TrackingEvent::where('event_name', 'register_completed')
                ->where('properties->cohort_week', $cohortWeek)
                ->pluck('user_id')
                ->filter()
                ->unique();

            $trialed = TrackingEvent::where('event_name', 'trial_issued')
                ->whereIn('user_id', $userIds)
                ->distinct('user_id')
                ->count('user_id');

            $paid = TrackingEvent::where('event_name', 'payment_succeeded')
                ->whereIn('user_id', $userIds)
                ->distinct('user_id')
                ->count('user_id');

            \DB::table('funnel_cohorts')->updateOrInsert(
                ['cohort_week' => $cohortWeek],
                [
                    'registered_count' => $registered,
                    'trialed_count'    => $trialed,
                    'paid_count'       => $paid,
                    'updated_at'       => now(),
                    'created_at'       => now(),
                ],
            );
            $count++;
        }

        $this->info("Cohortes materializadas: {$count}");
        return self::SUCCESS;
    }
}