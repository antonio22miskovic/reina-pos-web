<?php

namespace App\Livewire\Admin\Users;

use App\Actions\Admin\SuspendUserAction;
use App\Actions\Admin\UnsuspendUserAction;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use App\Http\Livewire\AdminPage;

/**
 * Vista de detalle de un usuario. Permite suspender / reactivar.
 */
class Show extends AdminPage
{
    public User $user;
    public string $mode = 'view'; // view | suspend
    public int $days = 7;
    public string $reason = '';

    public function mount(User $user)
    {
        $this->user = $user;
    }

    public function switchToSuspend(): void
    {
        $this->authorizeRoles(['super_admin', 'finance', 'support']);
        $this->mode = 'suspend';
    }

    public function cancelSuspend(): void
    {
        $this->mode = 'view';
        $this->reason = '';
    }

    public function suspend(): void
    {
        $this->authorizeRoles(['super_admin', 'finance', 'support']);
        /** @var User $actor */
        $actor = Auth::user();
        try {
            app(SuspendUserAction::class)->execute($this->user, $actor, $this->days, $this->reason);
        } catch (\App\Domain\Exceptions\AdminActionException $e) {
            $this->addError('reason', $e->getMessage());
            return;
        }
        $this->dispatch('user-updated');
        $this->mode = 'view';
        $this->reason = '';
    }

    public function unsuspend(): void
    {
        $this->authorizeRoles(['super_admin', 'finance', 'support']);
        /** @var User $actor */
        $actor = Auth::user();
        try {
            app(UnsuspendUserAction::class)->execute($this->user, $actor);
        } catch (\App\Domain\Exceptions\AdminActionException $e) {
            session()->flash('error', $e->getMessage());
            return;
        }
        $this->dispatch('user-updated');
    }

    protected function authorizeRoles(array $roles): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (!$user || !$user->hasAnyRole($roles)) {
            abort(403, 'No tenés permiso para suspender usuarios.');
        }
    }

    public function render()
    {
        return view('livewire.admin.users.show');
    }
}