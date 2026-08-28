<div>
    <div class="mb-4 flex items-center gap-3">
        <button type="button" class="btn-secondary text-sm py-2 px-4" wire:click="openModal">
            Regenerar códigos de recuperación
        </button>
        <span class="text-xs text-reina-dark-500">
            Útil si perdiste tu lista anterior o sospechas compromiso.
        </span>
    </div>

    @if ($open)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-reina-primary-950/70 backdrop-blur-sm p-4" wire:click.self="closeModal">
            <div class="card max-w-xl w-full p-6 sm:p-8">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-display text-xl font-bold text-reina-primary-900">Regenerar códigos de recuperación</h3>
                    <button type="button" wire:click="closeModal" class="text-reina-dark-500 hover:text-reina-dark-900 text-2xl leading-none">×</button>
                </div>

                @if ($newCodes)
                    <div class="bg-green-50 border border-green-200 rounded-xl p-4 mb-4">
                        <p class="text-sm font-semibold text-green-800 mb-2">
                            ✓ Códigos regenerados. Guardalos en un lugar seguro — no se vuelven a mostrar.
                        </p>
                        <p class="text-xs text-green-700">
                            Se envió un email de auditoría a {{ Auth::user()->email }}.
                        </p>
                    </div>
                    <div class="bg-reina-dark-50 rounded-xl p-4 grid grid-cols-2 gap-2">
                        @foreach ($newCodes as $code)
                            <code class="font-mono text-sm px-3 py-2 bg-white rounded-lg text-center border border-reina-dark-200 select-all">
                                {{ $code }}
                            </code>
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-reina-dark-600 mb-4 leading-relaxed">
                        Los códigos anteriores dejarán de funcionar al regenerar. Vas a recibir un email de auditoría.
                    </p>
                    <div class="flex gap-2">
                        <button type="button" wire:click="regenerate" class="btn-primary flex-1" wire:loading.attr="disabled">
                            <span wire:loading.remove>Regenerar ahora</span>
                            <span wire:loading>Generando…</span>
                        </button>
                        <button type="button" wire:click="closeModal" class="btn-ghost flex-1">Cancelar</button>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>