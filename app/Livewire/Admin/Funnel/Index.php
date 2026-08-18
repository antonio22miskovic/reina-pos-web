<?php

namespace App\Livewire\Admin\Funnel;

use App\Models\License;
use App\Models\Payment;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Http\Livewire\AdminPage;

/**
 * Dashboard de embudo con eventos de tracking + pagos + licencias.
 *
 * Métricas básicas — el embudo completo va en Fase 8 con más granularidad.
 */
class Index extends AdminPage
{
    public function render()
    {
        $since = now()->subDays(7);

        $stats = [
            'visitors'    => TrackingEvent::where('event_name', 'page_view')->where('created_at', '>=', $since)->distinct('anonymous_id')->count('anonymous_id'),
            'registers'   => User::where('created_at', '>=', $since)->count(),
            'trials'      => License::where('status', 'active')->where('created_at', '>=', $since)->count() + License::where('status', 'lifetime')->where('created_at', '>=', $since)->count(),
            'paid'        => Payment::where('status', 'paid')->where('updated_at', '>=', $since)->count(),
        ];

        $paymentsByGateway = Payment::where('status', 'paid')
            ->where('updated_at', '>=', $since)
            ->selectRaw('gateway, COUNT(*) as count, SUM(amount_cents) as total')
            ->groupBy('gateway')
            ->get()
            ->mapWithKeys(fn ($r) => [
                $r->gateway => ['count' => $r->count, 'total_cents' => (int) $r->total],
            ])
            ->all();

        $conversionVisitorToRegister = $stats['visitors'] > 0
            ? round(($stats['registers'] / $stats['visitors']) * 100, 2)
            : 0;
        $conversionRegisterToPaid = $stats['registers'] > 0
            ? round(($stats['paid'] / $stats['registers']) * 100, 2)
            : 0;

        return view('livewire.admin.funnel.index', compact('stats', 'paymentsByGateway', 'conversionVisitorToRegister', 'conversionRegisterToPaid'));
    }
}