<div>
    <div class="mb-5 card p-5 flex flex-col sm:flex-row gap-3">
        <input type="search" wire:model.live.debounce.300ms="search" placeholder="Email, nombre o key…" class="input flex-1" />
        <select wire:model.live="status" class="input sm:max-w-xs">
            <option value="">Todos los estados</option>
            <option value="active">Activa (trial)</option>
            <option value="lifetime">Lifetime</option>
            <option value="revoked">Revocada</option>
            <option value="expired">Expirada</option>
        </select>
    </div>

    <div class="card overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-reina-dark-50 text-reina-dark-700">
                <tr>
                    <th class="text-left px-5 py-3 font-semibold">Usuario</th>
                    <th class="text-left px-5 py-3 font-semibold">Plan</th>
                    <th class="text-left px-5 py-3 font-semibold">Estado</th>
                    <th class="text-left px-5 py-3 font-semibold">Key</th>
                    <th class="text-left px-5 py-3 font-semibold">Expira</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-reina-dark-100">
                @forelse ($this->licenses as $l)
                    <tr class="hover:bg-reina-dark-50">
                        <td class="px-5 py-3">
                            <div class="font-semibold text-reina-primary-900">{{ $l->user?->name ?? '—' }}</div>
                            <div class="text-xs text-reina-dark-500">{{ $l->user?->email }}</div>
                        </td>
                        <td class="px-5 py-3">{{ $l->plan?->name }}</td>
                        <td class="px-5 py-3">
                            <span class="inline-flex px-2 py-1 rounded-full text-xs font-bold uppercase
                                {{ $l->status === 'lifetime' ? 'bg-reina-accent-100 text-reina-accent-700' :
                                   ($l->status === 'revoked' ? 'bg-red-100 text-red-700' :
                                   ($l->status === 'expired' ? 'bg-orange-100 text-orange-700' :
                                   'bg-reina-primary-100 text-reina-primary-700')) }}">
                                {{ $l->status }}
                            </span>
                        </td>
                        <td class="px-5 py-3 font-mono text-xs truncate max-w-[200px]">{{ $l->key }}</td>
                        <td class="px-5 py-3 text-reina-dark-600">
                            {{ $l->expires_at?->format('d/m/Y') ?? 'nunca' }}
                        </td>
                        <td class="px-5 py-3 text-right">
                            <a href="{{ route('admin.licenses.index') }}/{{ $l->id }}" class="btn-secondary text-xs py-1.5 px-3">
                                Ver
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-10 text-center text-reina-dark-500">Sin licencias con esos filtros.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-5 py-4 border-t border-reina-dark-100">
            {{ $this->licenses->links() }}
        </div>
    </div>
</div>