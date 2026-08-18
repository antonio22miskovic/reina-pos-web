<?php

namespace App\Livewire\Admin\Audit;

use App\Models\AuditLog;
use Livewire\Attributes\Computed;
use App\Http\Livewire\AdminPage;
use Livewire\WithPagination;

class Index extends AdminPage
{
    use WithPagination;

    public string $action = '';
    public string $actor_email = '';

    #[Computed]
    public function logs()
    {
        return AuditLog::with('actor')
            ->when($this->action, fn ($q) => $q->where('action', 'ilike', "%{$this->action}%"))
            ->when($this->actor_email, fn ($q) => $q->whereHas('actor', fn ($u) =>
                $u->where('email', 'ilike', "%{$this->actor_email}%")
            ))
            ->latest()
            ->paginate(30);
    }

    public function render() { return view('livewire.admin.audit.index'); }
}