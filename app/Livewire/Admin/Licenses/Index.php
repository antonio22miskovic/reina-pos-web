<?php

namespace App\Livewire\Admin\Licenses;

use App\Models\License;
use App\Models\Plan;
use Livewire\Attributes\Computed;
use App\Http\Livewire\AdminPage;
use Livewire\WithPagination;

class Index extends AdminPage
{
    use WithPagination;

    public string $search = '';
    public string $status = '';

    #[Computed]
    public function licenses()
    {
        return License::with(['user', 'plan'])
            ->when($this->search, fn ($q) => $q->where(fn ($w) =>
                $w->where('key', 'ilike', "%{$this->search}%")
                  ->orWhereHas('user', fn ($u) =>
                      $u->where('email', 'ilike', "%{$this->search}%")
                        ->orWhere('name', 'ilike', "%{$this->search}%")
                  )
            ))
            ->when($this->status, fn ($q) => $q->where('status', $this->status))
            ->latest('issued_at')
            ->paginate(20);
    }

    public function render()
    {
        return view('livewire.admin.licenses.index');
    }
}