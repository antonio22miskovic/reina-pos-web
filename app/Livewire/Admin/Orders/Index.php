<?php

namespace App\Livewire\Admin\Orders;

use App\Models\Order;
use Livewire\Attributes\Computed;
use App\Http\Livewire\AdminPage;
use Livewire\WithPagination;

class Index extends AdminPage
{
    use WithPagination;

    public string $search = '';
    public string $status = '';
    public string $plan = '';

    #[Computed]
    public function orders()
    {
        return Order::with(['user', 'plan', 'payments'])
            ->when($this->search, fn ($q) => $q->where(fn ($w) =>
                $w->where('id', (int) $this->search ?: 0)
                  ->orWhereHas('user', fn ($u) => $u->where('email', 'ilike', "%{$this->search}%"))
            ))
            ->when($this->status, fn ($q) => $q->where('status', $this->status))
            ->when($this->plan, fn ($q) => $q->whereHas('plan', fn ($p) => $p->where('code', $this->plan)))
            ->latest()
            ->paginate(20);
    }

    public function render() { return view('livewire.admin.orders.index'); }
}