<div>
    @if ($step === 'intro')
        <div class="card max-w-md mx-auto p-8 text-center mt-16">
            <div class="inline-flex h-14 w-14 rounded-2xl bg-reina-gradient items-center justify-center shadow-reina-glow mb-5">
                <svg class="w-7 h-7 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                </svg>
            </div>
            <h1 class="font-display text-2xl font-bold text-reina-primary-900 mb-3">
                Activá tu 2FA
            </h1>
            <p class="text-reina-dark-600 mb-6 leading-relaxed">
                Por seguridad, todos los administradores deben activar la verificación en dos pasos.
                Vas a necesitar una app authenticator (Google Authenticator, 1Password, Authy).
            </p>
            <button type="button" wire:click="activate" class="btn-primary w-full">
                Empezar configuración
            </button>
        </div>

    @elseif ($step === 'scan')
        <div class="card max-w-md mx-auto p-8 mt-12">
            <h1 class="font-display text-2xl font-bold text-reina-primary-900 mb-2">
                1 · Escaneá el QR
            </h1>
            <p class="text-reina-dark-600 text-sm mb-6">
                Abrí tu app authenticator y escaneá este código.
            </p>

            <div class="flex justify-center mb-5">
                <img src="{{ $qrUrl }}" alt="QR 2FA" class="w-56 h-56 border border-reina-dark-100 rounded-2xl p-3 bg-white" />
            </div>

            <details class="mb-5">
                <summary class="text-xs text-reina-dark-500 cursor-pointer hover:text-reina-primary-700">
                    ¿No podés escanear? Mostrar clave manual
                </summary>
                <code class="block mt-2 p-3 bg-reina-dark-50 rounded-lg text-xs font-mono select-all break-all text-reina-primary-900">
                    {{ $secret }}
                </code>
            </details>

            <hr class="my-6 border-reina-dark-100" />

            <form wire:submit.prevent="confirmCode" class="space-y-4">
                <div>
                    <label for="code" class="label">2 · Código de 6 dígitos que muestra la app</label>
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
                    />
                </div>
                @error('code') <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
                <button type="submit" class="btn-primary w-full">Verificar y activar</button>
            </form>
        </div>

    @elseif ($step === 'done')
        <div class="card max-w-xl mx-auto p-8 mt-12">
            <div class="inline-flex h-14 w-14 rounded-2xl bg-green-500 items-center justify-center mb-5">
                <svg class="w-7 h-7 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
            </div>
            <h1 class="font-display text-2xl font-bold text-reina-primary-900 mb-2">
                ¡2FA activado con éxito!
            </h1>
            <p class="text-reina-dark-600 mb-6">
                Guardá estos códigos de recuperación en un lugar seguro.
                Cada uno se puede usar UNA sola vez si perdés acceso a tu app authenticator.
            </p>

            <div class="bg-reina-dark-50 rounded-xl p-5 mb-6">
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    @foreach ($recoveryCodes ?? [] as $rc)
                        <code class="font-mono text-xs px-2 py-2 bg-white rounded-lg select-all text-center text-reina-primary-900 border border-reina-dark-100">
                            {{ $rc }}
                        </code>
                    @endforeach
                </div>
            </div>

            <p class="text-xs text-reina-dark-500 mb-6">
                <strong class="text-reina-dark-700">⚠ Importante:</strong> estos códigos NO se vuelven a mostrar.
                Si los perdés, regeneralos desde tu panel (se invalida el set anterior).
            </p>

            <button type="button" wire:click="done" class="btn-primary w-full">
                Ir al panel
            </button>
        </div>
    @endif
</div>