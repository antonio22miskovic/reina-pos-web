<div wire:key="user-{{ $user->id }}">
    <div class="mb-6 flex items-start justify-between gap-4">
        <div>
            <a href="{{ route('admin.users.index') }}" class="text-sm text-reina-dark-500 hover:text-reina-primary-700">← Usuarios</a>
            <h1 class="font-display text-3xl font-bold text-reina-primary-900 mt-2">{{ $user->name }}</h1>
            <p class="text-reina-dark-600">{{ $user->email }}</p>
        </div>
        <div class="flex gap-2">
            @if ($user->isSuspended())
                <button wire:click="unsuspend" class="btn-primary text-sm py-2 px-4" wire:loading.attr="disabled">
                    Reactivar usuario
                </button>
            @else
                <button wire:click="switchToSuspend" class="btn-secondary text-sm py-2 px-4 border-red-500 text-red-700 hover:bg-red-500 hover:text-white">
                    Suspender
                </button>
            @endif
        </div>
    </div>

    @if ($user->isSuspended())
        <div class="card p-5 bg-red-50 border-red-200 mb-6">
            <p class="font-bold text-red-700 mb-1">Usuario suspendido</p>
            <p class="text-sm text-red-700">
                Hasta el <strong>{{ $user->suspended_until->format('d/m/Y H:i') }}</strong>
                — {{ $user->suspended_reason }}
            </p>
        </div>
    @endif

    @if ($mode === 'suspend')
        <div class="card p-6 mb-6">
            <h2 class="font-display text-xl font-bold text-reina-primary-900 mb-4">Suspender usuario</h2>
            <form wire:submit.prevent="suspend" class="space-y-4">
                <div>
                    <label for="days" class="label">Días de suspensión</label>
                    <input id="days" type="number" wire:model.defer="days" min="1" max="365" class="input" required />
                </div>
                <div>
                    <label for="reason" class="label">Motivo (visible en email al usuario)</label>
                    <textarea id="reason" wire:model.defer="reason" class="input min-h-[100px]" minlength="10" required></textarea>
                    @error('reason') <p class="text-red-600 text-sm mt-2">{{ $message }}</p> @enderror
                </div>
                <div class="flex gap-3">
                    <button type="submit" class="btn-primary bg-red-600 hover:bg-red-700">Confirmar suspensión</button>
                    <button type="button" wire:click="cancelSuspend" class="btn-ghost">Cancelar</button>
                </div>
            </form>
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div class="card p-6">
            <h3 class="font-display font-bold text-reina-primary-900 mb-3">Licencia activa</h3>
            @php $lic = $user->activeLicense; @endphp
            @if ($lic)
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between"><span class="text-reina-dark-500">Plan</span><strong>{{ $lic->plan->name ?? '—' }}</strong></div>
                    <div class="flex justify-between"><span class="text-reina-dark-500">Estado</span>
                        <span class="font-mono text-xs {{ $lic->status === 'lifetime' ? 'text-reina-accent-700' : 'text-reina-primary-700' }}">
                            {{ $lic->status }}
                        </span>
                    </div>
                    <div class="flex justify-between"><span class="text-reina-dark-500">Key</span>
                        <code class="font-mono text-xs truncate max-w-[150px] inline-block">{{ $lic->key }}</code>
                    </div>
                    @if ($lic->expires_at)
                        <div class="flex justify-between"><span class="text-reina-dark-500">Expira</span><span>{{ $lic->expires_at->format('d/m/Y') }}</span></div>
                    @else
                        <div class="flex justify-between"><span class="text-reina-dark-500">Expira</span><span class="text-green-700 font-bold">Nunca (lifetime)</span></div>
                    @endif
                </div>
                <a href="{{ route('admin.licenses.index') }}/{{ $lic->id }}" class="mt-3 inline-block text-sm font-semibold text-reina-primary-700 hover:text-reina-accent-600 underline">
                    Ver licencia completa →
                </a>
            @else
                <p class="text-sm text-reina-dark-500">Sin licencia activa.</p>
            @endif
        </div>

        <div class="card p-6">
            <h3 class="font-display font-bold text-reina-primary-900 mb-3">Información del usuario</h3>
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-reina-dark-500">ID</dt><dd class="font-mono text-xs">{{ $user->id }}</dd></div>
                <div class="flex justify-between"><dt class="text-reina-dark-500">Roles</dt><dd>
                    @foreach ($user->roles as $r)
                        <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-bold bg-reina-accent-100 text-reina-accent-700 mr-1">{{ $r->name }}</span>
                    @endforeach
                </dd></div>
                <div class="flex justify-between"><dt class="text-reina-dark-500">2FA</dt>
                    <dd>{{ $user->hasTwoFactorEnabled() ? '✓ activo' : 'no configurado' }}</dd>
                </div>
                <div class="flex justify-between"><dt class="text-reina-dark-500">Registro</dt><dd>{{ $user->created_at->format('d/m/Y') }}</dd></div>
                <div class="flex justify-between"><dt class="text-reina-dark-500">Último login</dt><dd>{{ $user->last_login_at?->diffForHumans() ?? '—' }}</dd></div>
            </dl>
        </div>
    </div>
</div>