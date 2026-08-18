<div>
    <div class="mb-5 card p-5 flex flex-col sm:flex-row gap-3 sm:items-end">
        <div class="flex-1">
            <label class="label">Buscar</label>
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Email o nombre…" class="input" />
        </div>
        <div>
            <label class="label">Rol</label>
            <select wire:model.live="role" class="input">
                <option value="">Todos</option>
                <option value="super_admin">super_admin</option>
                <option value="finance">finance</option>
                <option value="support">support</option>
                <option value="viewer">viewer</option>
            </select>
        </div>
        <div>
            <label class="label">Estado</label>
            <select wire:model.live="status" class="input">
                <option value="">Todos</option>
                <option value="active">Activos</option>
                <option value="suspended">Suspendidos</option>
            </select>
        </div>
    </div>

    <div class="card overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-reina-dark-50 text-reina-dark-700">
                <tr>
                    <th class="text-left px-5 py-3 font-semibold">Usuario</th>
                    <th class="text-left px-5 py-3 font-semibold">Rol</th>
                    <th class="text-left px-5 py-3 font-semibold">Estado</th>
                    <th class="text-left px-5 py-3 font-semibold">Registro</th>
                    <th class="text-right px-5 py-3 font-semibold">Acción</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-reina-dark-100">
                @forelse ($this->users as $u)
                    <tr class="hover:bg-reina-dark-50">
                        <td class="px-5 py-3">
                            <div class="font-semibold text-reina-primary-900">{{ $u->name }}</div>
                            <div class="text-xs text-reina-dark-500">{{ $u->email }}</div>
                        </td>
                        <td class="px-5 py-3">
                            @foreach ($u->roles as $r)
                                <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-bold uppercase bg-reina-accent-100 text-reina-accent-700 mr-1">
                                    {{ $r->name }}
                                </span>
                            @endforeach
                        </td>
                        <td class="px-5 py-3">
                            @if ($u->isSuspended())
                                <span class="inline-flex px-2 py-1 rounded-full text-xs font-bold uppercase bg-red-100 text-red-700">
                                    Suspendido · {{ $u->suspended_until->diffForHumans(null, true) }}
                                </span>
                            @else
                                <span class="inline-flex px-2 py-1 rounded-full text-xs font-bold uppercase bg-green-100 text-green-700">
                                    Activo
                                </span>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-reina-dark-600">{{ $u->created_at?->diffForHumans() }}</td>
                        <td class="px-5 py-3 text-right">
                            <a href="{{ route('admin.users.index') }}/{{ $u->id }}" class="btn-secondary text-xs py-1.5 px-3">
                                Ver
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-10 text-center text-reina-dark-500">Sin usuarios con esos filtros.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-5 py-4 border-t border-reina-dark-100">
            {{ $this->users->links() }}
        </div>
    </div>
</div>