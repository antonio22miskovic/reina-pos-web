<template>
  <section class="section bg-white">
    <div class="container-page max-w-3xl prose prose-reina">
      <h1 class="font-display text-4xl sm:text-5xl font-extrabold text-reina-dark-900 mb-6">Términos y condiciones</h1>

      <p class="text-reina-dark-600 leading-relaxed">Última actualización: {{ today }}.</p>

      <h2 class="font-display text-2xl font-bold text-reina-dark-900 mt-8 mb-3">1. Aceptación</h2>
      <p class="text-reina-dark-700 leading-relaxed">Al usar Reina POS aceptás estos términos. Si no estás de acuerdo, no uses el servicio.</p>

      <h2 class="font-display text-2xl font-bold text-reina-dark-900 mt-8 mb-3">2. Licencia</h2>
      <p class="text-reina-dark-700 leading-relaxed">La licencia de por vida te da derecho a usar Reina POS en un equipo. La activación está atada a tu cuenta y al fingerprint del equipo donde se instala.</p>

      <h2 class="font-display text-2xl font-bold text-reina-dark-900 mt-8 mb-3">3. Pagos y reembolsos</h2>
      <p class="text-reina-dark-700 leading-relaxed">El trial de 30 días es gratuito. Si comprás la licencia de por vida y no estás satisfecho dentro de los primeros 30 días, te devolvemos el 100%.</p>

      <h2 class="font-display text-2xl font-bold text-reina-dark-900 mt-8 mb-3">4. Datos</h2>
      <p class="text-reina-dark-700 leading-relaxed">Tus datos comerciales se almacenan localmente en tu equipo. Los datos de cuenta (email, licencia) se almacenan en nuestros servidores para gestionar tu activación.</p>

      <h2 class="font-display text-2xl font-bold text-reina-dark-900 mt-8 mb-3">5. Soporte</h2>
      <p class="text-reina-dark-700 leading-relaxed">El soporte se brinda por email y WhatsApp en horario comercial (UTC-4). Respuesta habitual en menos de 24h hábiles.</p>

      <h2 class="font-display text-2xl font-bold text-reina-dark-900 mt-8 mb-3">6. Limitación de responsabilidad</h2>
      <p class="text-reina-dark-700 leading-relaxed">Reina POS se brinda "tal cual". Hacé backups periódicos de tu información.</p>

      <p class="text-sm text-reina-dark-500 mt-10">
        ¿Dudas? Escribinos a <a href="mailto:soporte@reina-pos.com" class="text-reina-primary-700 underline">soporte@reina-pos.com</a>.
      </p>
    </div>
  </section>
</template>

<script setup lang="ts">
useHead({ title: 'Términos y condiciones — Reina POS' })
const today = new Date().toLocaleDateString('es-ES', { year: 'numeric', month: 'long', day: 'numeric' })
</script>