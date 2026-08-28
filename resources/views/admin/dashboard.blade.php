<div>
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-6">
        <div>
            <h1 class="font-display text-3xl font-bold text-reina-primary-900">Dashboard</h1>
            <p class="text-reina-dark-600 mt-1">Resumen general del sistema y atajos a las secciones.</p>
        </div>
        @if (! auth()->user()->hasTwoFactorEnabled() && auth()->user()->requiresTwoFactor())
            <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-red-100 text-red-700 text-xs font-bold">
                <span class="w-2 h-2 rounded-full bg-red-500 animate-pulse"></span>
                2FA no activado
            </span>
        @elseif (auth()->user()->hasTwoFactorEnabled())
            <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-green-100 text-green-700 text-xs font-bold">
                <span class="w-2 h-2 rounded-full bg-green-500"></span>
                2FA activo
            </span>
            <a href="{{ route('admin.two-factor.regenerate') }}" class="text-xs text-reina-primary-700 hover:text-reina-accent-600 underline ml-2">Regenerar recovery codes</a>
        @endif
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5 mb-6">
        <a href="{{ route('admin.users.index') }}" class="card p-6 hover:shadow-reina-glow transition-shadow group">
            <p class="text-xs uppercase tracking-wider text-reina-dark-500 mb-2">Usuarios</p>
            <p class="font-display text-4xl font-bold text-reina-primary-900 group-hover:text-reina-accent-600">
                {{ $stats['active_users'] }}
            </p>
            <p class="text-xs text-reina-dark-500 mt-2">→ gestionar usuarios</p>
        </a>
        <a href="{{ route('admin.payments.index') }}" class="card p-6 hover:shadow-reina-glow transition-shadow group">
            <p class="text-xs uppercase tracking-wider text-reina-dark-500 mb-2">Pagos pendientes</p>
            <p class="font-display text-4xl font-bold text-reina-accent-600">
                {{ $stats['pending_payments'] }}
            </p>
            <p class="text-xs text-reina-dark-500 mt-2">→ cola de revisión</p>
        </a>
        <a href="{{ route('admin.licenses.index') }}" class="card p-6 hover:shadow-reina-glow transition-shadow group">
            <p class="text-xs uppercase tracking-wider text-reina-dark-500 mb-2">Licencias activas</p>
            <p class="font-display text-4xl font-bold text-reina-primary-900">
                {{ $stats['active_licenses'] }}
            </p>
        </a>
        <a href="{{ route('admin.transactions.index') }}" class="card p-6 hover:shadow-reina-glow transition-shadow group">
            <p class="text-xs uppercase tracking-wider text-reina-dark-500 mb-2">Total facturado</p>
            <p class="font-display text-3xl font-bold text-green-700">
                ${{ number_format($stats['total_billed_cents'] / 100, 2) }}
            </p>
        </a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div class="card p-6">
            <h3 class="font-display font-bold text-reina-primary-900 mb-3">Embudo (7 días)</h3>
            <ul class="space-y-2 text-sm">
                <li class="flex justify-between"><span class="text-reina-dark-700">Visitantes únicos</span><strong class="font-mono">{{ $stats['visitors'] ?? 0 }}</strong></li>
                <li class="flex justify-between"><span class="text-reina-dark-700">Registros</span><strong class="font-mono">{{ $stats['registers'] }}</strong></li>
                <li class="flex justify-between"><span class="text-reina-dark-700">Licencias emitidas</span><strong class="font-mono">{{ $stats['trials'] }}</strong></li>
                <li class="flex justify-between"><span class="text-reina-dark-700">Pagos completados</span><strong class="font-mono">{{ $stats['paid'] }}</strong></li>
            </ul>
            <a href="{{ route('admin.funnel.index') }}" class="mt-3 inline-block text-sm font-semibold text-reina-primary-700 hover:text-reina-accent-600 underline">
                Embudo completo →
            </a>
        </div>

        <div class="card p-6">
            <h3 class="font-display font-bold text-reina-primary-900 mb-3">Actividad reciente</h3>
            <ul class="divide-y divide-reina-dark-100">
                @forelse ($recentAudits as $log)
                    <li class="py-2.5 flex items-start gap-3 text-sm">
                        <span class="text-xs font-mono text-reina-dark-500 whitespace-nowrap">
                            {{ $log->created_at?->diffForHumans() }}
                        </span>
                        <span class="flex-1">
                            <strong class="font-semibold text-reina-primary-900">{{ $log->action }}</strong>
                            @if ($log->actor)
                                <span class="text-reina-dark-500">· {{ $log->actor->email }}</span>
                            @endif
                        </span>
                    </li>
                @empty
                    <li class="py-4 text-center text-reina-dark-500 text-sm">Sin actividad reciente.</li>
                @endforelse
            </ul>
            <a href="{{ route('admin.audit.index') }}" class="mt-2 inline-block text-sm font-semibold text-reina-primary-700 hover:text-reina-accent-600 underline">
                Auditoría completa →
            </a>
        </div>
    </div>
</div>