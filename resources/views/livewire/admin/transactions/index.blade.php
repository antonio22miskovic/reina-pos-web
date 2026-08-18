<div>
    <div class="mb-5 flex flex-col sm:flex-row gap-3 justify-between sm:items-center">
        <div class="flex flex-col sm:flex-row gap-3">
            <select wire:model.live="gateway" class="input sm:max-w-xs">
                <option value="">Todos los gateways</option>
                <option value="stripe">Stripe</option>
                <option value="binance">Binance</option>
                <option value="pago_movil">Pago Móvil</option>
                <option value="zelle">Zelle</option>
            </select>
            <select wire:model.live="type" class="input sm:max-w-xs">
                <option value="">Todos los tipos</option>
                <option value="charge">Cobros</option>
                <option value="refund">Reembolsos</option>
            </select>
        </div>
        <a :href="`{{ route('admin.transactions.export') }}?gateway=${$wire.gateway}&type=${$wire.type}`"
           class="btn-primary text-sm py-2 px-5">
            Descargar CSV
        </a>
    </div>

    <div class="card overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-reina-dark-50 text-reina-dark-700">
                <tr>
                    <th class="text-left px-5 py-3 font-semibold">Fecha</th>
                    <th class="text-left px-5 py-3 font-semibold">Usuario</th>
                    <th class="text-left px-5 py-3 font-semibold">Tipo</th>
                    <th class="text-left px-5 py-3 font-semibold">Gateway</th>
                    <th class="text-right px-5 py-3 font-semibold">Monto</th>
                    <th class="text-left px-5 py-3 font-semibold">Tx ID</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-reina-dark-100">
                @forelse ($this->transactions as $t)
                    <tr class="hover:bg-reina-dark-50">
                        <td class="px-5 py-3 text-reina-dark-600 text-xs">{{ $t->created_at->format('d/m/Y H:i') }}</td>
                        <td class="px-5 py-3">
                            <div class="font-semibold text-reina-primary-900 text-sm">{{ $t->user?->name }}</div>
                            <div class="text-xs text-reina-dark-500">{{ $t->user?->email }}</div>
                        </td>
                        <td class="px-5 py-3">
                            <span class="inline-flex px-2 py-1 rounded-full text-xs font-bold uppercase {{ $t->type === 'charge' ? 'bg-green-100 text-green-700' : 'bg-orange-100 text-orange-700' }}">
                                {{ $t->type }}
                            </span>
                        </td>
                        <td class="px-5 py-3">{{ $t->gateway }}</td>
                        <td class="px-5 py-3 text-right font-mono font-semibold {{ $t->type === 'charge' ? 'text-green-700' : 'text-orange-700' }}">
                            {{ $t->type === 'refund' ? '-' : '' }}${{ number_format(abs($t->amount_cents) / 100, 2) }} {{ $t->currency }}
                        </td>
                        <td class="px-5 py-3 font-mono text-xs truncate max-w-[150px]">{{ $t->gateway_tx_id ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-10 text-center text-reina-dark-500">Sin transacciones con esos filtros.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-5 py-4 border-t border-reina-dark-100">{{ $this->transactions->links() }}</div>
    </div>
</div>