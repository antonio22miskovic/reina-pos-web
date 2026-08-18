<?php

namespace App\Livewire\Admin\Payments;

use App\Models\AuditLog;
use App\Models\Payment;
use App\Notifications\NewManualPaymentAdminNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Notification;
use Livewire\Attributes\Computed;
use App\Http\Livewire\AdminPage;
use Livewire\WithPagination;

/**
 * Cola Livewire de pagos MANUALES pendientes de revisión.
 *
 * Lista `pending_review` ordenados por antigüedad. Super admin y finance
 * pueden aprobar/rechazar; support y viewer sólo ven.
 */
class Index extends AdminPage
{
    use WithPagination;

    public ?string $gateway = null;
    public string $search = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingGateway(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function payments()
    {
        $query = Payment::with(['order.user', 'reviewer'])
            ->where('status', Payment::STATUS_PENDING_REVIEW)
            ->orderBy('created_at', 'asc');

        if ($this->gateway) {
            $query->where('gateway', $this->gateway);
        }

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('reference', 'ilike', '%' . $this->search . '%')
                  ->orWhereHas('order.user', fn ($u) => $u->where('email', 'ilike', '%' . $this->search . '%'));
            });
        }

        return $query->paginate(15);
    }

    #[Computed]
    public function stats(): array
    {
        return [
            'pending' => Payment::where('status', Payment::STATUS_PENDING_REVIEW)->count(),
            'pm'      => Payment::where('status', Payment::STATUS_PENDING_REVIEW)->where('gateway', 'pago_movil')->count(),
            'zelle'   => Payment::where('status', Payment::STATUS_PENDING_REVIEW)->where('gateway', 'zelle')->count(),
        ];
    }

    public function render(): View
    {
        return view('livewire.admin.payments.index');
    }
}