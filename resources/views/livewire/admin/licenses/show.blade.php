<div>
    @if (session()->has('flash'))
        <div class="mb-5 px-5 py-3 bg-green-50 border border-green-200 text-green-800 rounded-xl">
            {{ session('flash') }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 card p-6">
            <h2 class="font-display text-xl font-bold text-reina-primary-900 mb-4">Datos de la licencia</h2>
            <dl class="grid grid-cols-2 gap-3 text-sm">
                <dt class="text-reina-dark-500">Plan</dt>
                <dd>{{ $license->plan?->name }}</dd>
                <dt class="text-reina-dark-500">Estado</dt>
                <dd>
                    <span class="inline-flex px-2 py-1 rounded-full text-xs font-bold uppercase
                        {{ $license->status === 'lifetime' ? 'bg-reina-accent-100 text-reina-accent-700' :
                           ($license->status === 'revoked' ? 'bg-red-100 text-red-700' :
                           ($license->status === 'expired' ? 'bg-orange-100 text-orange-700' :
                           'bg-reina-primary-100 text-reina-primary-700')) }}">
                        {{ $license->status }}
                    </span>
                </dd>
                <dt class="text-reina-dark-500">Key</dt>
                <dd><code class="font-mono text-xs break-all">{{ $license->key }}</code></dd>
                <dt class="text-reina-dark-500">Emitida</dt>
                <dd>{{ $license->issued_at?->format('d/m/Y H:i') }}</dd>
                <dt class="text-reina-dark-500">Expira</dt>
                <dd>{{ $license->expires_at?->format('d/m/Y H:i') ?? 'Nunca (lifetime)' }}</dd>
                @if ($license->revoked_at)
                    <dt class="text-reina-dark-500">Revocada</dt>
                    <dd>{{ $license->revoked_at->format('d/m/Y H:i') }} — {{ $license->revoked_reason }}</dd>
                @endif
            </dl>
        </div>

        <div class="card p-6">
            <h3 class="font-display font-bold text-reina-primary-900 mb-3">Usuario</h3>
            <div class="space-y-2 text-sm">
                <div class="font-semibold text-reina-primary-900">{{ $license->user?->name }}</div>
                <div class="text-reina-dark-500">{{ $license->user?->email }}</div>
                <a href="{{ route('admin.users.index') }}/{{ $license->user?->id }}" class="inline-block text-xs font-semibold text-reina-primary-700 hover:text-reina-accent-600 underline mt-2">
                    Ver usuario →
                </a>
            </div>
        </div>
    </div>

    @if ($mode === 'view' && $license->status !== 'revoked')
        <div class="card p-6 mt-6">
            <h3 class="font-display font-bold text-reina-primary-900 mb-4">Acciones</h3>
            <div class="flex flex-wrap gap-3">
                @if ($license->status === 'active')
                    <button wire:click="switchToExtend" class="btn-primary text-sm">Extender trial</button>
                @endif
                <button wire:click="switchToRevoke" class="btn-secondary text-sm border-red-500 text-red-700 hover:bg-red-500 hover:text-white">
                    Revocar licencia
                </button>
            </div>
        </div>
    @endif

    @if ($mode === 'extend')
        <div class="card p-6 mt-6">
            <h3 class="font-display font-bold text-reina-primary-900 mb-3">Extender trial</h3>
            <form wire:submit.prevent="extend" class="flex items-end gap-3">
                <div class="flex-1">
                    <label for="extendDays" class="label">Días a añadir (1-365)</label>
                    <input id="extendDays" type="number" wire:model.defer="extendDays" min="1" max="365" class="input" />
                </div>
                @error('extendDays') <p class="text-red-600 text-sm mb-3">{{ $message }}</p> @enderror
                <button type="submit" class="btn-primary">Extender</button>
                <button type="button" wire:click="cancel" class="btn-ghost">Cancelar</button>
            </form>
        </div>
    @endif

    @if ($mode === 'revoke')
        <div class="card p-6 mt-6">
            <h3 class="font-display font-bold text-reina-primary-900 mb-3">Revocar licencia</h3>
            <form wire:submit.prevent="revoke" class="space-y-3">
                <div>
                    <label for="revokeReason" class="label">Motivo {{ $license->status === 'lifetime' ? '(obligatorio, ≥10 chars)' : '(recomendado)' }}</label>
                    <textarea id="revokeReason" wire:model.defer="revokeReason" class="input min-h-[100px]" minlength="0"></textarea>
                    @error('revokeReason') <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="btn-primary bg-red-600 hover:bg-red-700">Confirmar revocación</button>
                    <button type="button" wire:click="cancel" class="btn-ghost">Cancelar</button>
                </div>
            </form>
        </div>
    @endif
</div>