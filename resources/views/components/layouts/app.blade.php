<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Admin · Reina POS' }}</title>
    <meta name="robots" content="noindex, nofollow">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&family=Cormorant+Garamond:wght@600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-reina-dark-50 min-h-screen text-reina-primary-900 font-sans antialiased">
    <header class="bg-reina-primary-900 text-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            <div class="flex items-center gap-6">
                <a href="{{ route('admin.dashboard') }}" class="font-display font-extrabold text-lg hover:text-reina-accent-400 transition-colors">
                    Reina POS · Admin
                </a>
                <nav class="hidden md:flex gap-5 text-sm font-semibold text-surface-300">
                    <a href="{{ route('admin.dashboard') }}" class="hover:text-reina-accent-400 transition-colors">Dashboard</a>
                    <a href="{{ route('admin.payments.index') }}" class="hover:text-reina-accent-400 transition-colors">Pagos</a>
                    <a href="{{ route('admin.users.index') }}" class="hover:text-reina-accent-400 transition-colors">Usuarios</a>
                    <a href="{{ route('admin.licenses.index') }}" class="hover:text-reina-accent-400 transition-colors">Licencias</a>
                    <a href="{{ route('admin.orders.index') }}" class="hover:text-reina-accent-400 transition-colors">Órdenes</a>
                    <a href="{{ route('admin.transactions.index') }}" class="hover:text-reina-accent-400 transition-colors">Transacciones</a>
                    <a href="{{ route('admin.audit.index') }}" class="hover:text-reina-accent-400 transition-colors">Auditoría</a>
                    <a href="{{ route('admin.funnel.index') }}" class="hover:text-reina-accent-400 transition-colors">Embudo</a>
                </nav>
            </div>
            <div class="flex items-center gap-3 text-sm">
                <span class="hidden sm:inline text-surface-300">{{ auth()->user()?->name ?? '' }}</span>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="text-surface-200 hover:text-reina-accent-400 transition-colors">Salir</button>
                </form>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 py-8">
        {{ $slot }}
    </main>

    @livewireScripts
</body>
</html>