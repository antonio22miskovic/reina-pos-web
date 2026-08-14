<template>
  <section id="faq" class="section bg-white">
    <div class="container-page max-w-3xl">
      <div class="text-center mb-12 sm:mb-14">
        <span class="eyebrow reveal">Preguntas frecuentes</span>
        <h2 class="h2 reveal reveal-delay-1">
          Resolvemos tus <span class="gradient-text">dudas</span>
        </h2>
      </div>

      <div class="space-y-3">
        <details
          v-for="(item, i) in faqs"
          :key="i"
          class="reveal group card overflow-hidden"
          :class="`reveal-delay-${(i % 4) + 1}`"
          @toggle="onToggle($event, i)"
        >
          <summary class="flex items-center justify-between gap-4 p-5 sm:p-6 cursor-pointer list-none">
            <h3 class="font-display font-bold text-reina-primary-900 text-base sm:text-lg">{{ item.q }}</h3>
            <span class="shrink-0 h-8 w-8 rounded-full bg-reina-accent-100 flex items-center justify-center transition-transform duration-300 group-open:rotate-45">
              <svg class="w-4 h-4 text-reina-accent-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
              </svg>
            </span>
          </summary>
          <div class="px-5 sm:px-6 pb-5 sm:pb-6 text-reina-primary-800 leading-relaxed">
            {{ item.a }}
          </div>
        </details>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
const { track } = useTracking()

const faqs = [
  {
    q: '¿Necesito internet para usar Reina POS?',
    a: 'No. Reina POS corre local en tu equipo. Podés cobrar, vender y consultar inventario sin conexión. Cuando vuelve internet, sincroniza automáticamente si lo conectás a la nube.',
  },
  {
    q: '¿Qué incluye exactamente la licencia de por vida?',
    a: 'Una activación de la app en tu equipo, todas las funciones del sistema, actualizaciones gratuitas de por vida y soporte por email y WhatsApp. Sin cargos mensuales ni sorpresas.',
  },
  {
    q: '¿Qué pasa con mis datos si cambio de equipo?',
    a: 'Tus datos quedan en tu equipo. Si cambiás de computadora, podés hacer backup y restaurar en minutos. También podemos asistirte por soporte.',
  },
  {
    q: '¿Cómo funcionan los pagos (Pago Móvil, Zelle, Stripe)?',
    a: 'Aceptamos Pago Móvil y Zelle para Venezuela (verificación manual en menos de 24h) y Stripe o Binance Pay para pagos automáticos internacionales. Tu licencia se activa al confirmarse el pago.',
  },
  {
    q: '¿Puedo probarlo antes de pagar?',
    a: 'Sí. Tu trial de 30 días es 100% funcional, sin tarjeta de crédito. Si decidís no continuar, no pasa nada. Si después comprás, te bonificamos los días restantes.',
  },
  {
    q: '¿Funciona en Windows y Mac?',
    a: 'Sí. Reina POS está disponible para Windows 10/11 y macOS 11+. Optimizado para correr en equipos modestos.',
  },
]

const onToggle = (event: Event, index: number) => {
  const el = event.target as HTMLDetailsElement
  if (el.open) {
    track({ event_name: 'faq_open', properties: { question_id: index, question: faqs[index].q } })
  }
}
</script>