<?php

namespace App\Livewire\Admin\Users;

use App\Models\User;
use Livewire\Attributes\Computed;
use App\Http\Livewire\AdminPage;
use Livewire\WithPagination;

/**
 * Lista de usuarios admin con búsqueda, filtros y paginación.
 * Roles: super_admin y support ven; finance no (no le compete).
 */
class Index extends AdminPage
{
    use WithPagination;

    public string $search = '';
    public string $role = '';
    public string $status = ''; // '' | 'suspended' | 'active'

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingRole(): void { $this->resetPage(); }
    public function updatingStatus(): void { $this->resetPage(); }

    #[Computed]
    public function users()
    {
        return User::query()
            ->when($this->search, fn ($q) => $q->where(fn ($w) =>
                $w->where('name', 'ilike', "%{$this->search}%")
                  ->orWhere('email', 'ilike', "%{$this->search}%")
            ))
            ->when($this->role, fn ($q) => $q->whereHas('roles', fn ($r) => $r->where('name', $this->role)))
            ->when($this->status === 'suspended', fn ($q) => $q->where('suspended_until', '>', now()))
            ->when($this->status === 'active', fn ($q) => $q->where(fn ($w) =>
                $w->whereNull('suspended_until')->orWhere('suspended_until', '<=', now())
            ))
            ->latest()
            ->paginate(20);
    }

    public function render()
    {
        return view('livewire.admin.users.index');
    }
}