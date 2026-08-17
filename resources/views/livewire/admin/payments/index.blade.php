<div>
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <div class="card p-5">
            <p class="text-xs uppercase tracking-wider text-reina-dark-500 mb-1">Pendientes</p>
            <p class="font-display text-3xl font-bold text-reina-primary-900">{{ $this->stats['pending'] }}</p>
        </div>
        <div class="card p-5">
            <p class="text-xs uppercase tracking-wider text-reina-dark-500 mb-1">Pago Móvil</p>
            <p class="font-display text-3xl font-bold text-reina-primary-900">{{ $this->stats['pm'] }}</p>
        </div>
        <div class="card p-5">
            <p class="text-xs uppercase tracking-wider text-reina-dark-500 mb-1">Zelle</p>
            <p class="font-display text-3xl font-bold text-reina-primary-900">{{ $this->stats['zelle'] }}</p>
        </div>
        <div class="card p-5 flex items-center justify-center text-sm text-reina-dark-500">
            <div class="text-center">
                <p class="font-semibold">Ventana de revisión</p>
                <p>48 horas desde el envío</p>
            </div>
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="px-5 py-4 border-b border-reina-dark-100 flex flex-col sm:flex-row gap-3 sm:items-center justify-between">
            <input
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Buscar por email o referencia…"
                class="input sm:max-w-xs"
            />
            <select wire:model.live="gateway" class="input sm:max-w-xs">
                <option value="">Todos los gateways</option>
                <option value="pago_movil">Pago Móvil</option>
                <option value="zelle">Zelle</option>
            </select>
        </div>

        <table class="w-full text-sm">
            <thead class="bg-reina-dark-50 text-reina-dark-700">
                <tr>
                    <th class="text-left px-5 py-3 font-semibold">Recibido</th>
                    <th class="text-left px-5 py-3 font-semibold">Usuario</th>
                    <th class="text-left px-5 py-3 font-semibold">Gateway</th>
                    <th class="text-left px-5 py-3 font-semibold">Referencia</th>
                    <th class="text-right px-5 py-3 font-semibold">Monto</th>
                    <th class="text-left px-5 py-3 font-semibold">Expira</th>
                    <th class="text-right px-5 py-3 font-semibold">Acción</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-reina-dark-100">
                @forelse ($this->payments as $p)
                    <tr class="hover:bg-reina-dark-50">
                        <td class="px-5 py-3 text-reina-dark-700">{{ $p->created_at?->diffForHumans() }}</td>
                        <td class="px-5 py-3">
                            <div class="font-semibold text-reina-primary-900">{{ $p->order?->user?->name ?? '—' }}</div>
                            <div class="text-xs text-reina-dark-500">{{ $p->order?->user?->email }}</div>
                        </td>
                        <td class="px-5 py-3">
                            <span class="inline-flex px-2 py-1 rounded-full text-xs font-bold uppercase tracking-wider {{ $p->gateway === 'pago_movil' ? 'bg-reina-accent-100 text-reina-accent-700' : 'bg-reina-primary-100 text-reina-primary-700' }}">
                                {{ $p->gatewayLabel() }}
                            </span>
                        </td>
                        <td class="px-5 py-3 font-mono text-xs text-reina-dark-700">{{ $p->reference }}</td>
                        <td class="px-5 py-3 text-right font-mono font-semibold text-reina-primary-900">
                            ${{ number_format($p->amount_cents / 100, 2) }}
                        </td>
                        <td class="px-5 py-3 {{ $p->expires_at && $p->expires_at->isPast() ? 'text-red-600 font-semibold' : 'text-reina-dark-600' }}">
                            {{ $p->expires_at?->diffForHumans() }}
                        </td>
                        <td class="px-5 py-3 text-right">
                            <livewire:admin.payments.review :payment="$p" :key="'review-'.$p->id" />
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-10 text-center text-reina-dark-500">
                            No hay pagos manuales pendientes de revisión.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="px-5 py-4 border-t border-reina-dark-100">
            {{ $this->payments->links() }}
        </div>
    </div>

    @if (session()->has('flash'))
        <div class="fixed bottom-4 right-4 px-5 py-3 rounded-xl shadow-reina-card {{ session('flash') === 'approved' ? 'bg-green-50 text-green-800' : 'bg-red-50 text-red-800' }}">
            {{ session('flash') === 'approved' ? '✓ Pago aprobado y licencia emitida.' : 'Pago rechazado. El usuario fue notificado.' }}
        </div>
    @endif
</div>