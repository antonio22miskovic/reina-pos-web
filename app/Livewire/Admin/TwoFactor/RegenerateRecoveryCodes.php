<?php

namespace App\Livewire\Admin\TwoFactor;

use App\Models\User;
use App\Notifications\RecoveryCodesRegeneratedNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Regenera los recovery codes de 2FA del admin actual.
 *
 * Flujo:
 *  - Click en "Regenerar"
 *  - Genera 8 códigos nuevos hasheados (invalida los anteriores)
 *  - Envía email notificando al admin
 *  - Muestra los códigos nuevos (única vez)
 */
class RegenerateRecoveryCodes extends Component
{
    public bool $open = false;
    public ?array $newCodes = null;

    public function openModal(): void
    {
        $this->open = true;
        $this->newCodes = null;
    }

    public function closeModal(): void
    {
        $this->open = false;
        $this->newCodes = null;
    }

    public function regenerate(): void
    {
        /** @var User $user */
        $user = Auth::user();
        $codes = $user->generateRecoveryCodes();

        $user->notify(new RecoveryCodesRegeneratedNotification($user->id, request()->ip()));

        $this->newCodes = $codes;
        $this->dispatch('recovery-codes-regenerated');
    }

    public function render(): View
    {
        return view('livewire.admin.two-factor.regenerate');
    }
}