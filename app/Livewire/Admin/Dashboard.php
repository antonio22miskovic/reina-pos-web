<?php

namespace App\Livewire\Admin;

use App\Models\AuditLog;
use App\Models\License;
use App\Models\Payment;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Http\Livewire\AdminPage;

/**
 * Widgets principales del panel admin.
 *
 * Hoy delega a la blade directo (vía la vista dashboard.blade.php) — este
 * componente existe como ancla para que las pruebas Livewire tengan dónde apuntar.
 */
class Dashboard extends AdminPage
{
    public function render()
    {
        $since = now()->subDays(7);

        $stats = [
            'visitors'  => TrackingEvent::where('event_name', 'page_view')->where('created_at', '>=', $since)->distinct('anonymous_id')->count('anonymous_id'),
            'registers' => User::where('created_at', '>=', $since)->count(),
            'trials'    => License::whereIn('status', ['active', 'lifetime'])->where('created_at', '>=', $since)->count(),
            'paid'      => Payment::where('status', 'paid')->where('updated_at', '>=', $since)->count(),
            'active_users'      => User::count(),
            'active_licenses'   => License::whereIn('status', ['active', 'lifetime'])->count(),
            'total_billed_cents' => (int) Payment::where('status', 'paid')->sum('amount_cents'),
            'pending_payments'  => Payment::where('status', 'pending_review')->count(),
        ];

        $recentAudits = AuditLog::with('actor')->latest()->limit(8)->get();

        return view('admin.dashboard', compact('stats', 'recentAudits'));
    }
}