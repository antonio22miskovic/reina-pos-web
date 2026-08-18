<div>
    <div class="mb-5 card p-5 flex flex-col sm:flex-row gap-3">
        <input type="search" wire:model.live.debounce.300ms="search" placeholder="ID orden o email…" class="input flex-1" />
        <select wire:model.live="status" class="input sm:max-w-xs">
            <option value="">Todos los estados</option>
            <option value="pending">Pending</option>
            <option value="paid">Paid</option>
            <option value="rejected">Rejected</option>
            <option value="expired">Expired</option>
        </select>
        <select wire:model.live="plan" class="input sm:max-w-xs">
            <option value="">Todos los planes</option>
            <option value="lifetime">Lifetime</option>
        </select>
    </div>

    <div class="card overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-reina-dark-50 text-reina-dark-700">
                <tr>
                    <th class="text-left px-5 py-3 font-semibold">#</th>
                    <th class="text-left px-5 py-3 font-semibold">Usuario</th>
                    <th class="text-left px-5 py-3 font-semibold">Plan</th>
                    <th class="text-right px-5 py-3 font-semibold">Monto</th>
                    <th class="text-left px-5 py-3 font-semibold">Pagos</th>
                    <th class="text-left px-5 py-3 font-semibold">Estado</th>
                    <th class="text-left px-5 py-3 font-semibold">Fecha</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-reina-dark-100">
                @forelse ($this->orders as $o)
                    <tr class="hover:bg-reina-dark-50">
                        <td class="px-5 py-3 font-mono text-xs">{{ $o->id }}</td>
                        <td class="px-5 py-3">
                            <div class="font-semibold text-reina-primary-900">{{ $o->user?->name ?? '—' }}</div>
                            <div class="text-xs text-reina-dark-500">{{ $o->user?->email }}</div>
                        </td>
                        <td class="px-5 py-3">{{ $o->plan?->name }}</td>
                        <td class="px-5 py-3 text-right font-mono font-semibold">${{ number_format($o->amount_cents / 100, 2) }}</td>
                        <td class="px-5 py-3">
                            @if ($o->payments->count())
                                @foreach ($o->payments as $p)
                                    <span class="inline-flex px-1.5 py-0.5 rounded text-xs {{ $p->status === 'paid' ? 'bg-green-100 text-green-700' : 'bg-reina-dark-100 text-reina-dark-700' }} mr-1">
                                        {{ $p->gatewayLabel() }}: {{ $p->status }}
                                    </span>
                                @endforeach
                            @else
                                <span class="text-xs text-reina-dark-400">sin pagos</span>
                            @endif
                        </td>
                        <td class="px-5 py-3">
                            <span class="inline-flex px-2 py-1 rounded-full text-xs font-bold uppercase
                                {{ $o->status === 'paid' ? 'bg-green-100 text-green-700' :
                                   ($o->status === 'pending' ? 'bg-yellow-100 text-yellow-700' :
                                   'bg-red-100 text-red-700') }}">
                                {{ $o->status }}
                            </span>
                        </td>
                        <td class="px-5 py-3 text-reina-dark-600 text-xs">{{ $o->created_at->format('d/m/Y H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-5 py-10 text-center text-reina-dark-500">Sin órdenes con esos filtros.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-5 py-4 border-t border-reina-dark-100">
            {{ $this->orders->links() }}
        </div>
    </div>
</div>