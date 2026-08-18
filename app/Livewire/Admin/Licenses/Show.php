<?php

namespace App\Livewire\Admin\Licenses;

use App\Actions\Licensing\ExtendTrialAction;
use App\Actions\Licensing\RevokeLicenseAction;
use App\Models\License;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use App\Http\Livewire\AdminPage;

class Show extends AdminPage
{
    public License $license;
    public string $mode = 'view';
    public int $extendDays = 14;
    public string $revokeReason = '';

    public function mount(License $license)
    {
        $this->license = $license;
    }

    public function switchToExtend(): void { $this->mode = 'extend'; }
    public function switchToRevoke(): void { $this->mode = 'revoke'; }
    public function cancel(): void { $this->mode = 'view'; }

    public function revoke(): void
    {
        /** @var User $actor */
        $actor = Auth::user();
        try {
            app(RevokeLicenseAction::class)->execute($this->license, $actor, $this->revokeReason);
            session()->flash('flash', 'Licencia revocada.');
        } catch (\App\Domain\Exceptions\AdminActionException $e) {
            $this->addError('revokeReason', $e->getMessage());
            return;
        } catch (\RuntimeException $e) {
            session()->flash('error', $e->getMessage());
            return;
        }
        $this->license = $this->license->fresh();
        $this->mode = 'view';
        $this->revokeReason = '';
    }

    public function extend(): void
    {
        /** @var User $actor */
        $actor = Auth::user();
        try {
            app(ExtendTrialAction::class)->execute($this->license, $actor, $this->extendDays);
            session()->flash('flash', 'Licencia extendida.');
        } catch (\App\Domain\Exceptions\AdminActionException | \RuntimeException | \InvalidArgumentException $e) {
            $this->addError('extendDays', $e->getMessage());
            return;
        }
        $this->license = $this->license->fresh();
        $this->mode = 'view';
    }

    public function render()
    {
        return view('livewire.admin.licenses.show');
    }
}