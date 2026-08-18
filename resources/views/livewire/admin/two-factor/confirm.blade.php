<div>
    <div class="card max-w-md mx-auto p-8 mt-16">
        <div class="text-center mb-6">
            <div class="inline-flex h-12 w-12 rounded-2xl bg-reina-gradient items-center justify-center shadow-reina-glow mb-3">
                <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                </svg>
            </div>
            <h1 class="font-display text-xl font-bold text-reina-primary-900">
                Verificación en 2 pasos
            </h1>
            <p class="text-reina-dark-600 text-sm mt-1">
                Ingresá el código de tu app authenticator.
            </p>
        </div>

        @if ($mode === 'totp')
            <form wire:submit.prevent="verify" class="space-y-4">
                <div>
                    <label for="code" class="sr-only">Código</label>
                    <input
                        id="code"
                        wire:model.defer="code"
                        type="text"
                        inputmode="numeric"
                        pattern="[0-9]*"
                        autocomplete="one-time-code"
                        class="input font-mono text-center text-lg tracking-widest"
                        placeholder="000000"
                        maxlength="6"
                        required
                        autofocus
                    />
                </div>
                @error('code') <p class="text-red-600 text-sm text-center">{{ $message }}</p> @enderror
                <button type="submit" class="btn-primary w-full">Verificar</button>
            </form>
            <button type="button" wire:click="switchToRecovery" class="mt-4 text-sm text-reina-dark-500 hover:text-reina-primary-700 underline w-full text-center">
                ¿Perdiste tu app? Usar código de recuperación
            </button>

        @else
            <form wire:submit.prevent="verifyRecovery" class="space-y-4">
                <div>
                    <label for="recovery" class="label">Código de recuperación</label>
                    <input
                        id="recovery"
                        wire:model.defer="recoveryCode"
                        type="text"
                        class="input font-mono text-center"
                        placeholder="abcdef0123"
                        required
                        autocomplete="off"
                        autofocus
                    />
                </div>
                @error('recoveryCode') <p class="text-red-600 text-sm text-center">{{ $message }}</p> @enderror
                <button type="submit" class="btn-primary w-full">Ingresar con código</button>
            </form>
            <button type="button" wire:click="switchToTotp" class="mt-4 text-sm text-reina-dark-500 hover:text-reina-primary-700 underline w-full text-center">
                Volver al código de 6 dígitos
            </button>
        @endif
    </div>
</div>