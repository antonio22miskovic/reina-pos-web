<?php

namespace App\Livewire\Admin\Transactions;

use App\Models\Transaction;
use Livewire\Attributes\Computed;
use App\Http\Livewire\AdminPage;
use Livewire\WithPagination;

class Index extends AdminPage
{
    use WithPagination;

    public string $gateway = '';
    public string $type = '';

    #[Computed]
    public function transactions()
    {
        return Transaction::with(['user', 'payment.order'])
            ->when($this->gateway, fn ($q) => $q->where('gateway', $this->gateway))
            ->when($this->type, fn ($q) => $q->where('type', $this->type))
            ->latest('created_at')
            ->paginate(25);
    }

    public function render() { return view('livewire.admin.transactions.index'); }
}