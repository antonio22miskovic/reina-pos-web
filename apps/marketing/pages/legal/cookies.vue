<template>
    <section class="section bg-white">
        <div class="container-page max-w-3xl">
            <h1 class="font-display text-3xl sm:text-4xl font-bold text-reina-primary-900 mb-6">Política de cookies</h1>

            <p class="text-reina-dark-700 leading-relaxed mb-4">
                Esta web usa cookies para asegurar el correcto funcionamiento y medir el tráfico.
                Podés aceptar o rechazar las cookies opcionales desde el banner que aparece la primera vez que visitás.
            </p>

            <h2 class="font-display text-xl font-bold text-reina-primary-900 mt-8 mb-3">¿Qué son las cookies?</h2>
            <p class="text-reina-dark-700 leading-relaxed mb-4">
                Son archivos pequeños que la web guarda en tu navegador para recordar tus preferencias (sesión iniciada, idioma, etc.) y para medir visitas agregadas.
            </p>

            <h2 class="font-display text-xl font-bold text-reina-primary-900 mt-8 mb-3">Tipos de cookies que usamos</h2>
            <ul class="list-disc pl-6 text-reina-dark-700 leading-relaxed mb-4 space-y-2">
                <li><strong>Estrictamente necesarias</strong>: sesión autenticada, token CSRF. Sin estas, la web no funciona.</li>
                <li><strong>Analíticas (opcionales)</strong>: eventos del funnel agregados y anónimos. No usamos Google Analytics ni Facebook Pixel.</li>
            </ul>

            <h2 class="font-display text-xl font-bold text-reina-primary-900 mt-8 mb-3">¿Qué cookies específicas usamos?</h2>
            <table class="w-full text-sm border border-reina-dark-100 rounded-xl overflow-hidden mb-6">
                <thead class="bg-reina-dark-50">
                    <tr>
                        <th class="text-left px-4 py-2 font-semibold">Nombre</th>
                        <th class="text-left px-4 py-2 font-semibold">Propósito</th>
                        <th class="text-left px-4 py-2 font-semibold">Duración</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-reina-dark-100">
                    <tr>
                        <td class="px-4 py-2 font-mono">XSRF-TOKEN</td>
                        <td class="px-4 py-2">Token CSRF para formularios</td>
                        <td class="px-4 py-2">sesión</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-2 font-mono">reina_session</td>
                        <td class="px-4 py-2">Sesión de Laravel</td>
                        <td class="px-4 py-2">sesión</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-2 font-mono">reina_anon</td>
                        <td class="px-4 py-2">ID anónimo para tracking de funnel</td>
                        <td class="px-4 py-2">1 año</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-2 font-mono">reina_cookies_consent</td>
                        <td class="px-4 py-2">Tu elección de cookies (all / necessary)</td>
                        <td class="px-4 py-2">6 meses</td>
                    </tr>
                </tbody>
            </table>

            <h2 class="font-display text-xl font-bold text-reina-primary-900 mt-8 mb-3">¿Cómo gestionar cookies?</h2>
            <p class="text-reina-dark-700 leading-relaxed mb-4">
                Usá el botón "Solo necesarias" del banner para rechazar las opcionales. También podés limpiar las cookies desde la configuración de tu navegador.
            </p>

            <p class="mt-10 text-xs text-reina-dark-500">
                ¿Dudas? Escribinos a soporte@reina-pos.com.
            </p>
        </div>
    </section>
</template>

<script setup lang="ts">
useHead({
    title: 'Política de cookies — Reina POS',
    meta: [
        { name: 'robots', content: 'index, follow' },
        { name: 'description', content: 'Cookies que usa Reina POS y cómo gestionarlas.' },
    ],
})
</script>