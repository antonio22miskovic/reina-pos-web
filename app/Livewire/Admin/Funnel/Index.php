<?php

namespace App\Livewire\Admin\Funnel;

use App\Models\License;
use App\Models\Order;
use App\Models\Payment;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Support\Carbon;
use Livewire\Component;

/**
 * Dashboard completo del funnel de conversión + cohortes.
 *
 * Datos:
 *  - Embudo en vivo: agregados de `tracking_events` (últimos 30d).
 *  - Cohortes: tabla `funnel_cohorts` (materializada por el comando).
 *  - Pagos por gateway/día: agregados en vivo (últimos 30d).
 */
class Index extends Component
{
    public function render()
    {
        $since = Carbon::now()->subDays(30);

        // 1) Embudo en vivo (visitantes únicos por evento).
        $funnel = [
            'visitors'     => TrackingEvent::where('event_name', 'page_view')->where('created_at', '>=', $since)->distinct('anonymous_id')->count('anonymous_id'),
            'registered'   => TrackingEvent::where('event_name', 'register_completed')->where('created_at', '>=', $since)->distinct('user_id')->count('user_id'),
            'trialed'      => License::where('status', 'active')->where('created_at', '>=', $since)->count() + License::where('status', 'lifetime')->where('created_at', '>=', $since)->count(),
            'paid'         => Payment::where('status', 'paid')->where('updated_at', '>=', $since)->count(),
        ];

        $conversionRates = [];
        $steps = [
            ['key' => 'visitors', 'label' => 'Visitantes'],
            ['key' => 'registered', 'label' => 'Registros'],
            ['key' => 'trialed', 'label' => 'Trials emitidos'],
            ['key' => 'paid', 'label' => 'Pagos completados'],
        ];
        for ($i = 1; $i < count($steps); $i++) {
            $prev = $funnel[$steps[$i - 1]['key']];
            $curr = $funnel[$steps[$i]['key']];
            $conversionRates[$steps[$i]['key']] = $prev > 0 ? round(($curr / $prev) * 100, 1) : 0;
        }

        // 2) Cohortes (últimas 8).
        $cohorts = \DB::table('funnel_cohorts')
            ->orderBy('cohort_week', 'desc')
            ->limit(8)
            ->get();

        // 3) Pagos por gateway/día (últimos 30d, array para SVG line chart).
        $byDay = Payment::where('status', 'paid')
            ->where('updated_at', '>=', $since)
            ->selectRaw('DATE(updated_at) as day, gateway, COUNT(*) as count, SUM(amount_cents) as total_cents')
            ->groupBy('day', 'gateway')
            ->orderBy('day')
            ->get()
            ->groupBy('gateway');

        return view('livewire.admin.funnel.index', compact(
            'funnel',
            'steps',
            'conversionRates',
            'cohorts',
            'byDay',
        ));
    }
}