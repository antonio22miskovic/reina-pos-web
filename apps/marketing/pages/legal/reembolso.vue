<template>
    <section class="section bg-white">
        <div class="container-page max-w-3xl">
            <h1 class="font-display text-3xl sm:text-4xl font-bold text-reina-primary-900 mb-6">Política de reembolso</h1>

            <p class="text-reina-dark-700 leading-relaxed mb-4">
                <strong>Reina POS</strong> ofrece una licencia digital de software de por vida. Esta política explica en qué casos podés solicitar un reembolso.
            </p>

            <h2 class="font-display text-xl font-bold text-reina-primary-900 mt-8 mb-3">1. Ventana de reembolso (30 días)</h2>
            <p class="text-reina-dark-700 leading-relaxed mb-4">
                Si compraste la licencia de por vida y no estás conforme, podés solicitar el reembolso dentro de los <strong>30 días calendario</strong> desde la fecha de compra. Te devolveremos el 100 % del monto pagado.
            </p>

            <h2 class="font-display text-xl font-bold text-reina-primary-900 mt-8 mb-3">2. Cómo solicitarlo</h2>
            <p class="text-reina-dark-700 leading-relaxed mb-4">
                Escribinos a <a href="mailto:soporte@reina-pos.com" class="text-reina-primary-700 underline font-semibold">soporte@reina-pos.com</a> con:
            </p>
            <ul class="list-disc pl-6 text-reina-dark-700 leading-relaxed mb-4 space-y-1">
                <li>Email asociado a la compra</li>
                <li>ID de la orden (aparece en tu panel)</li>
                <li>Motivo (opcional pero útil para mejorar el producto)</li>
            </ul>

            <h2 class="font-display text-xl font-bold text-reina-primary-900 mt-8 mb-3">3. Procesamiento</h2>
            <p class="text-reina-dark-700 leading-relaxed mb-4">
                Procesamos el reembolso en 5-7 días hábiles. La licencia se desactiva automáticamente al confirmar el reembolso.
            </p>

            <h2 class="font-display text-xl font-bold text-reina-primary-900 mt-8 mb-3">4. Lo que NO cubre el reembolso</h2>
            <ul class="list-disc pl-6 text-reina-dark-700 leading-relaxed mb-4 space-y-1">
                <li>Más de 30 días desde la compra.</li>
                <li>Compras realizadas con descuento especial mayor al 30 %.</li>
                <li>Solicitudes de reembolso repetidas (señal de uso fraudulento).</li>
            </ul>

            <h2 class="font-display text-xl font-bold text-reina-primary-900 mt-8 mb-3">5. Trial gratuito</h2>
            <p class="text-reina-dark-700 leading-relaxed mb-4">
                Antes de comprar, podés probar Reina POS durante 30 días completos sin cargo. Esta política aplica únicamente a compras pagas, no al trial.
            </p>

            <p class="mt-10 text-xs text-reina-dark-500">
                ¿Dudas? Escribinos a soporte@reina-pos.com.
            </p>
        </div>
    </section>
</template>

<script setup lang="ts">
useHead({
    title: 'Política de reembolso — Reina POS',
    meta: [
        { name: 'robots', content: 'index, follow' },
        { name: 'description', content: 'Política de reembolso de Reina POS: 30 días para devolver la licencia de por vida.' },
    ],
})
</script>