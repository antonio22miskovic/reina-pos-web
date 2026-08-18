<?php

namespace App\Livewire\Admin\Payments;

use App\Actions\Payments\ApproveManualPaymentAction;
use App\Actions\Payments\RejectPaymentAction;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Modal Livewire (nested) para revisar (aprobar/rechazar) un pago manual.
 *
 * Permisos:
 *  - super_admin / finance: aprueban y rechazan.
 *  - support / viewer: sólo lectura (botones deshabilitados).
 */
class Review extends Component
{
    public Payment $payment;
    public bool $open = false;
    public string $mode = 'view'; // 'view' | 'reject'
    public string $reviewNote = '';
    public ?string $flash = null;

    public function mount(Payment $payment)
    {
        $this->payment = $payment;
    }

    public function openModal(): void
    {
        $this->open = true;
        $this->mode = 'view';
        $this->reviewNote = '';
    }

    public function closeModal(): void
    {
        $this->open = false;
    }

    public function switchToReject(): void
    {
        $this->checkActorRole(['super_admin', 'finance']);
        $this->mode = 'reject';
        $this->reviewNote = '';
    }

    public function cancelReject(): void
    {
        $this->mode = 'view';
        $this->reviewNote = '';
    }

    public function approve(): void
    {
        /** @var User $actor */
        $actor = Auth::user();
        $this->checkActorRole(['super_admin', 'finance']);

        app(ApproveManualPaymentAction::class)->execute($this->payment, $actor, 'Aprobado por ' . $actor->email);

        $this->flash = 'approved';
        $this->dispatch('payment-reviewed', id: $this->payment->id);
        $this->closeModal();
    }

    public function reject(): void
    {
        /** @var User $actor */
        $actor = Auth::user();
        $this->checkActorRole(['super_admin', 'finance']);

        try {
            app(RejectPaymentAction::class)->execute($this->payment, $actor, $this->reviewNote);
        } catch (\InvalidArgumentException $e) {
            $this->addError('reviewNote', $e->getMessage());
            return;
        }

        $this->flash = 'rejected';
        $this->dispatch('payment-reviewed', id: $this->payment->id);
        $this->closeModal();
    }

    private function checkActorRole(array $roles): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (!$user) {
            abort(403, 'Sin sesión.');
        }
        // Re-fetch desde DB para evitar cache stale de roles en pruebas.
        $user->unsetRelation('roles');
        if (!$user->hasAnyRole($roles)) {
            abort(403, 'No tenés permiso para aprobar o rechazar pagos.');
        }
    }

    public function render(): View
    {
        return view('livewire.admin.payments.review');
    }
}