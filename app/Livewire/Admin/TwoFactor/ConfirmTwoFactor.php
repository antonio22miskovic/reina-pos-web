<?php

namespace App\Livewire\Admin\TwoFactor;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use App\Http\Livewire\AdminPage;
use PragmaRX\Google2FA\Google2FA;

/**
 * Modal que pide el código de 2FA cuando el admin ya tiene 2FA activado pero
 * la sesión actual no fue confirmada (cookie `2fa.remember` expirada o ausente).
 */
class ConfirmTwoFactor extends AdminPage
{
    public string $code = '';
    public string $recoveryCode = '';
    public string $mode = 'totp'; // 'totp' o 'recovery'

    public function mount()
    {
        $user = Auth::user();
        if (!$user->hasTwoFactorEnabled()) {
            return redirect()->route('admin.two-factor.enable');
        }
    }

    public function verify()
    {
        $this->validate(['code' => 'required|string|size:6']);

        $user = Auth::user();
        if (!$user->verifyTwoFactorCode($this->code)) {
            $this->addError('code', 'Código incorrecto.');
            return;
        }
        $this->markConfirmedAndRedirect($user);
    }

    public function verifyRecovery()
    {
        $this->validate(['recoveryCode' => 'required|string']);

        $user = Auth::user();
        if (!$user->verifyRecoveryCode($this->recoveryCode)) {
            $this->addError('recoveryCode', 'Código de recuperación inválido o ya usado.');
            return;
        }
        $this->markConfirmedAndRedirect($user);
    }

    public function switchToRecovery()
    {
        $this->mode = 'recovery';
    }

    public function switchToTotp()
    {
        $this->mode = 'totp';
    }

    private function markConfirmedAndRedirect($user)
    {
        $user->forceFill(['two_factor_confirmed_at' => now()])->save();
        // Marca la sesión como 2FA confirmada por 30 días (cookie persistente).
        session(['2fa_confirmed_at' => time()]);
        return redirect()->intended(route('admin.dashboard'));
    }

    public function render(): View
    {
        return view('livewire.admin.two-factor.confirm');
    }
}