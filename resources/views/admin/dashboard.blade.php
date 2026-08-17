<div class="space-y-6">
    <div>
        <h1 class="font-display text-3xl font-bold text-reina-primary-900">Dashboard</h1>
        <p class="text-reina-dark-600 mt-1">Resumen general del sistema.</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <div class="card p-6">
            <p class="text-xs uppercase tracking-wider text-reina-dark-500 mb-2">Pagos pendientes de revisión</p>
            <p class="font-display text-4xl font-bold text-reina-accent-600">
                {{ \App\Models\Payment::where('status', 'pending_review')->count() }}
            </p>
            <a href="{{ route('admin.payments.index') }}" class="mt-3 inline-block text-sm font-semibold text-reina-primary-700 hover:text-reina-accent-600 underline">
                Ir a la cola →
            </a>
        </div>
        <div class="card p-6">
            <p class="text-xs uppercase tracking-wider text-reina-dark-500 mb-2">Licencias activas</p>
            <p class="font-display text-4xl font-bold text-reina-primary-900">
                {{ \App\Models\License::whereIn('status', ['active', 'lifetime'])->count() }}
            </p>
        </div>
        <div class="card p-6">
            <p class="text-xs uppercase tracking-wider text-reina-dark-500 mb-2">Total facturado</p>
            <p class="font-display text-4xl font-bold text-green-700">
                ${{ number_format(\App\Models\Transaction::where('type', 'charge')->sum('amount_cents') / 100, 2) }}
            </p>
        </div>
    </div>

    <div class="card p-6">
        <h2 class="font-display text-xl font-bold text-reina-primary-900 mb-4">Actividad reciente</h2>
        <ul class="divide-y divide-reina-dark-100">
            @forelse (\App\Models\AuditLog::latest()->limit(10)->get() as $log)
                <li class="py-3 flex items-start gap-4">
                    <span class="text-xs font-mono text-reina-dark-500 whitespace-nowrap">
                        {{ $log->created_at?->diffForHumans() }}
                    </span>
                    <span class="text-sm">
                        <strong class="font-semibold text-reina-primary-900">{{ $log->action }}</strong>
                        @if ($log->actor)
                            · por {{ $log->actor->email }}
                        @endif
                    </span>
                </li>
            @empty
                <li class="py-6 text-center text-reina-dark-500 text-sm">Sin actividad reciente.</li>
            @endforelse
        </ul>
    </div>
</div>