<?php

namespace App\Livewire\Admin\TwoFactor;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use App\Http\Livewire\AdminPage;
use PragmaRX\Google2FA\Google2FA;

/**
 * Wizard para activar 2FA en el primer login admin.
 *
 * Genera secret, muestra QR con la app authenticator, pide confirmación
 * de un código de 6 dígitos, y guarda el secret cifrado + los recovery codes.
 */
class EnableTwoFactor extends AdminPage
{
    public string $secret = '';
    public string $qrUrl = '';
    public string $code = '';
    public ?array $recoveryCodes = null;
    public string $step = 'intro'; // intro | scan | verify | done

    public function mount()
    {
        $google2fa = app(Google2FA::class);
        $user = Auth::user();

        if ($user->hasTwoFactorEnabled()) {
            $this->step = 'done';
            return;
        }

        $this->secret = $google2fa->generateSecretKey();
        $company = config('reina.brand.name', 'Reina POS');
        $holder = $user->email;

        $qr = $google2fa->getQRCodeUrl(
            config('app.url'),
            $holder,
            $this->secret
        );

        $this->qrUrl = 'data:image/svg+xml;base64,' . base64_encode(
            $google2fa->getQRCodeInline($company . ':' . $holder, $this->secret, 0)
        );
    }

    public function activate()
    {
        $this->step = 'scan';
    }

    public function confirmCode()
    {
        $this->validate(['code' => 'required|string|size:6']);

        $google2fa = app(Google2FA::class);
        $valid = $google2fa->verifyKey($this->secret, $this->code);

        if (!$valid) {
            $this->addError('code', 'Código incorrecto. Verificá que coincida con el de tu app.');
            return;
        }

        $user = Auth::user();
        $user->forceFill([
            'two_factor_secret'         => encrypt($this->secret),
            'two_factor_confirmed_at'  => now(),
        ])->save();

        $this->recoveryCodes = $user->generateRecoveryCodes();

        $this->step = 'done';
    }

    public function done()
    {
        return redirect()->route('admin.dashboard');
    }

    public function render(): View
    {
        return view('livewire.admin.two-factor.enable');
    }
}