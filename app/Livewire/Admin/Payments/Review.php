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
 * Modal Livewire para revisar (aprobar/rechazar) un pago manual.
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
        $this->authorize(['super_admin', 'finance']);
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
        $this->authorize(['super_admin', 'finance']);

        app(ApproveManualPaymentAction::class)->execute($this->payment, $actor, 'Aprobado por ' . $actor->email);

        $this->flash = 'approved';
        $this->dispatch('payment-reviewed', id: $this->payment->id);
        $this->closeModal();
    }

    public function reject(): void
    {
        /** @var User $actor */
        $actor = Auth::user();
        $this->authorize(['super_admin', 'finance']);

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

    #[On('close-modal')]
    public function closeModal(): void
    {
        $this->dispatch('close-review-modal');
    }

    private function authorize(array $roles): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (!$user || !$user->hasAnyRole($roles)) {
            abort(403, 'No tenés permiso para aprobar o rechazar pagos.');
        }
    }

    public function render(): View
    {
        return view('livewire.admin.payments.review');
    }
}