<template>
  <section class="section bg-white">
    <div class="container-page max-w-3xl">
      <h1 class="font-display text-4xl sm:text-5xl font-extrabold text-reina-dark-900 mb-6">Política de privacidad</h1>
      <p class="text-reina-dark-600 leading-relaxed">Última actualización: {{ today }}.</p>

      <h2 class="font-display text-2xl font-bold text-reina-dark-900 mt-8 mb-3">Qué datos recopilamos</h2>
      <ul class="list-disc pl-6 text-reina-dark-700 leading-relaxed space-y-2">
        <li><strong>De cuenta</strong>: nombre, email, contraseña (hasheada).</li>
        <li><strong>De licencia</strong>: clave, plan, fecha de activación, fingerprint del equipo.</li>
        <li><strong>De tracking</strong>: páginas visitadas, eventos del embudo (anónimos, con cookie).</li>
        <li><strong>De pago</strong>: gestionados por los procesadores (Stripe, Binance). Nunca almacenamos datos de tarjeta.</li>
      </ul>

      <h2 class="font-display text-2xl font-bold text-reina-dark-900 mt-8 mb-3">Para qué los usamos</h2>
      <ul class="list-disc pl-6 text-reina-dark-700 leading-relaxed space-y-2">
        <li>Emitir y validar tu licencia.</li>
        <li>Mejorar el producto y entender cómo se usa.</li>
        <li>Brindarte soporte.</li>
      </ul>

      <h2 class="font-display text-2xl font-bold text-reina-dark-900 mt-8 mb-3">Con quién los compartimos</h2>
      <p class="text-reina-dark-700 leading-relaxed">Con nadie, salvo obligación legal. No vendemos datos.</p>

      <h2 class="font-display text-2xl font-bold text-reina-dark-900 mt-8 mb-3">Tus derechos</h2>
      <p class="text-reina-dark-700 leading-relaxed">Podés solicitar acceso, rectificación o eliminación de tus datos escribiendo a <a href="mailto:soporte@reina-pos.com" class="text-reina-primary-700 underline">soporte@reina-pos.com</a>.</p>

      <h2 class="font-display text-2xl font-bold text-reina-dark-900 mt-8 mb-3">Cookies</h2>
      <p class="text-reina-dark-700 leading-relaxed">Usamos cookies propias para sesión y tracking. No usamos cookies de terceros con fines publicitarios.</p>
    </div>
  </section>
</template>

<script setup lang="ts">
useHead({ title: 'Privacidad — Reina POS' })
const today = new Date().toLocaleDateString('es-ES', { year: 'numeric', month: 'long', day: 'numeric' })
</script>