<div>
    <button
        type="button"
        class="btn-primary text-sm py-2 px-4"
        wire:click="openModal"
    >
        Revisar
    </button>

    @if ($open)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-reina-primary-950/70 backdrop-blur-sm p-4" wire:click.self="closeModal">
            <div class="card max-w-2xl w-full p-6 sm:p-8 max-h-[90vh] overflow-y-auto" @click.stop>
                <div class="flex items-center justify-between mb-5">
                    <h3 class="font-display text-xl font-bold text-reina-primary-900">
                        Revisar pago #{{ $payment->id }}
                    </h3>
                    <button type="button" wire:click="closeModal" class="text-reina-dark-500 hover:text-reina-dark-900 text-2xl leading-none">×</button>
                </div>

                <dl class="grid grid-cols-2 gap-3 text-sm mb-5">
                    <dt class="text-reina-dark-500">Gateway</dt>
                    <dd><span class="inline-flex px-2 py-1 rounded-full text-xs font-bold uppercase {{ $payment->gateway === 'pago_movil' ? 'bg-reina-accent-100 text-reina-accent-700' : 'bg-reina-primary-100 text-reina-primary-700' }}">{{ $payment->gatewayLabel() }}</span></dd>
                    <dt class="text-reina-dark-500">Monto</dt>
                    <dd class="font-mono font-semibold">${{ number_format($payment->amount_cents / 100, 2) }} {{ $payment->currency }}</dd>
                    <dt class="text-reina-dark-500">Referencia</dt>
                    <dd class="font-mono">{{ $payment->reference }}</dd>
                    @if ($payment->sender_email)
                        <dt class="text-reina-dark-500">Email emisor</dt>
                        <dd>{{ $payment->sender_email }}</dd>
                    @endif
                    @if ($payment->sender_phone)
                        <dt class="text-reina-dark-500">Teléfono</dt>
                        <dd>{{ $payment->sender_phone }}</dd>
                    @endif
                    <dt class="text-reina-dark-500">Usuario</dt>
                    <dd>
                        {{ $payment->order?->user?->name }}<br>
                        <span class="text-xs text-reina-dark-500">{{ $payment->order?->user?->email }}</span>
                    </dd>
                    <dt class="text-reina-dark-500">Expira</dt>
                    <dd class="{{ $payment->expires_at && $payment->expires_at->isPast() ? 'text-red-600 font-semibold' : '' }}">
                        {{ $payment->expires_at?->format('d/m/Y H:i') ?? '—' }}
                    </dd>
                </dl>

                @if ($mode === 'view')
                    <div class="flex flex-col sm:flex-row gap-3 pt-3 border-t border-reina-dark-100">
                        <button type="button" wire:click="approve" class="btn-primary flex-1" wire:loading.attr="disabled">
                            <span wire:loading.remove>✓ Aprobar y emitir licencia</span>
                            <span wire:loading>Procesando…</span>
                        </button>
                        <button type="button" wire:click="switchToReject" class="btn-secondary flex-1 border-red-500 text-red-700 hover:bg-red-500 hover:text-white">
                            Rechazar
                        </button>
                    </div>
                @else
                    <div class="pt-3 border-t border-reina-dark-100">
                        <label for="reviewNote" class="label">Motivo del rechazo (visible al usuario)</label>
                        <textarea
                            id="reviewNote"
                            wire:model="reviewNote"
                            class="input min-h-[100px]"
                            placeholder="Ej: el comprobante no coincide con el monto esperado"
                            required
                            minlength="5"
                        ></textarea>
                        @error('reviewNote') <p class="text-red-600 text-sm mt-2">{{ $message }}</p> @enderror
                        <div class="flex gap-3 mt-4">
                            <button type="button" wire:click="reject" class="btn-primary flex-1 bg-red-600 hover:bg-red-700">
                                Confirmar rechazo
                            </button>
                            <button type="button" wire:click="cancelReject" class="btn-ghost flex-1">
                                Cancelar
                            </button>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>