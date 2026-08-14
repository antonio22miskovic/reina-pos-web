<template>
  <div class="min-h-screen bg-reina-gradient-soft">
    <header class="border-b border-reina-dark-100 bg-white/80 backdrop-blur-md">
      <div class="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
        <NuxtLink to="/mi-licencia" class="flex items-center gap-2">
          <div class="h-9 w-9 rounded-xl bg-reina-gradient flex items-center justify-center">
            <span class="text-white font-display font-extrabold">R</span>
          </div>
          <span class="font-display font-extrabold text-reina-dark-900">Reina POS</span>
        </NuxtLink>
        <NuxtLink to="/mi-licencia" class="text-sm font-semibold text-reina-dark-600 hover:text-reina-primary-700">
          ← Volver a mi licencia
        </NuxtLink>
      </div>
    </header>

    <main class="max-w-2xl mx-auto px-4 sm:px-6 py-8 sm:py-12">
      <div class="text-center mb-8">
        <span class="eyebrow">Paso final</span>
        <h1 class="font-display text-3xl sm:text-4xl font-extrabold text-reina-dark-900 mt-2">
          Pagá como <span class="gradient-text">prefieras</span>
        </h1>
        <p class="text-reina-dark-600 mt-3">
          Licencia de por vida: <strong class="text-reina-dark-900">$149 USD</strong> · pago único
        </p>
      </div>

      <!-- Tabs -->
      <div class="flex gap-1 p-1 bg-white border border-reina-dark-100 rounded-2xl shadow-reina-card mb-6 overflow-x-auto">
        <button
          v-for="tab in tabs"
          :key="tab.id"
          type="button"
          class="flex-1 min-w-[110px] px-3 py-3 text-xs sm:text-sm font-semibold rounded-xl transition-all whitespace-nowrap"
          :class="activeTab === tab.id ? 'bg-reina-primary-700 text-white shadow-reina-glow' : 'text-reina-dark-600 hover:bg-reina-dark-50'"
          @click="activeTab = tab.id"
        >
          {{ tab.label }}
        </button>
      </div>

      <!-- Tab content -->
      <div class="card p-6 sm:p-8">
        <!-- Stripe -->
        <div v-if="activeTab === 'stripe'">
          <h2 class="font-display font-bold text-reina-dark-900 text-lg mb-2">Pagar con tarjeta (Stripe)</h2>
          <p class="text-sm text-reina-dark-600 mb-6">
            Te llevamos a la página segura de Stripe. Acepta Visa, Mastercard, Amex.
          </p>
          <button type="button" class="btn-primary w-full" :disabled="loading" @click="onStripe">
            <span v-if="loading">Creando sesión…</span>
            <span v-else>Ir a Stripe</span>
          </button>
        </div>

        <!-- Binance -->
        <div v-if="activeTab === 'binance'">
          <h2 class="font-display font-bold text-reina-dark-900 text-lg mb-2">Pagar con Binance Pay</h2>
          <p class="text-sm text-reina-dark-600 mb-6">
            Pagás en USDT desde tu app de Binance. Confirmación automática en segundos.
          </p>
          <button type="button" class="btn-primary w-full" :disabled="loading" @click="onBinance">
            <span v-if="loading">Creando orden…</span>
            <span v-else>Abrir Binance Pay</span>
          </button>
        </div>

        <!-- Pago Móvil -->
        <div v-if="activeTab === 'pago_movil'">
          <h2 class="font-display font-bold text-reina-dark-900 text-lg mb-2">Pago Móvil (Venezuela)</h2>

          <div class="space-y-3 mb-6 p-4 bg-reina-primary-50 rounded-xl">
            <div class="text-sm">
              <span class="text-reina-dark-600">Banco:</span>
              <strong class="ml-1">{{ config.reina?.manual_payments?.bank_instructions?.pago_movil?.bank || '—' }}</strong>
              <button type="button" class="ml-2 text-xs text-reina-primary-700 underline" @click="copy('banco')">copiar</button>
            </div>
            <div class="text-sm">
              <span class="text-reina-dark-600">Teléfono:</span>
              <strong class="ml-1 font-mono">{{ config.reina?.manual_payments?.bank_instructions?.pago_movil?.phone || '—' }}</strong>
              <button type="button" class="ml-2 text-xs text-reina-primary-700 underline" @click="copy('teléfono')">copiar</button>
            </div>
            <div class="text-sm">
              <span class="text-reina-dark-600">Cédula:</span>
              <strong class="ml-1 font-mono">{{ config.reina?.manual_payments?.bank_instructions?.pago_movil?.id_number || '—' }}</strong>
              <button type="button" class="ml-2 text-xs text-reina-primary-700 underline" @click="copy('cédula')">copiar</button>
            </div>
            <div class="text-sm">
              <span class="text-reina-dark-600">Titular:</span>
              <strong class="ml-1">{{ config.reina?.manual_payments?.bank_instructions?.pago_movil?.holder || '—' }}</strong>
            </div>
            <div class="text-sm pt-2 border-t border-reina-primary-200">
              <span class="text-reina-dark-600">Monto exacto:</span>
              <strong class="ml-1 text-reina-dark-900">$149.00 USD</strong>
            </div>
          </div>

          <form class="space-y-4" @submit.prevent="onManual('pago_movil')">
            <div>
              <label for="pm-ref" class="label">Referencia (últimos 6-8 dígitos del comprobante)</label>
              <input id="pm-ref" v-model="manual.reference" type="text" class="input font-mono" required maxlength="64" />
            </div>
            <div>
              <label for="pm-phone" class="label">Tu teléfono (origen del pago)</label>
              <input id="pm-phone" v-model="manual.sender_phone" type="tel" class="input" placeholder="+58414..." />
            </div>
            <p v-if="error" role="alert" class="text-sm text-red-600 bg-red-50 rounded-lg p-3">{{ error }}</p>
            <button type="submit" class="btn-primary w-full" :disabled="loading">
              <span v-if="loading">Enviando…</span>
              <span v-else>Enviar pago para revisión</span>
            </button>
          </form>
        </div>

        <!-- Zelle -->
        <div v-if="activeTab === 'zelle'">
          <h2 class="font-display font-bold text-reina-dark-900 text-lg mb-2">Zelle</h2>

          <div class="space-y-3 mb-6 p-4 bg-reina-primary-50 rounded-xl">
            <div class="text-sm">
              <span class="text-reina-dark-600">Email Zelle:</span>
              <strong class="ml-1 font-mono">{{ config.reina?.manual_payments?.bank_instructions?.zelle?.email || '—' }}</strong>
              <button type="button" class="ml-2 text-xs text-reina-primary-700 underline" @click="copy('email')">copiar</button>
            </div>
            <div class="text-sm">
              <span class="text-reina-dark-600">Titular:</span>
              <strong class="ml-1">{{ config.reina?.manual_payments?.bank_instructions?.zelle?.holder || '—' }}</strong>
            </div>
            <div class="text-sm pt-2 border-t border-reina-primary-200">
              <span class="text-reina-dark-600">Monto exacto:</span>
              <strong class="ml-1 text-reina-dark-900">$149.00 USD</strong>
            </div>
          </div>

          <form class="space-y-4" @submit.prevent="onManual('zelle')">
            <div>
              <label for="z-ref" class="label">Referencia / memo</label>
              <input id="z-ref" v-model="manual.reference" type="text" class="input" required maxlength="64" />
            </div>
            <div>
              <label for="z-email" class="label">Tu email (origen del Zelle) *</label>
              <input id="z-email" v-model="manual.sender_email" type="email" class="input" required />
            </div>
            <p v-if="error" role="alert" class="text-sm text-red-600 bg-red-50 rounded-lg p-3">{{ error }}</p>
            <button type="submit" class="btn-primary w-full" :disabled="loading">
              <span v-if="loading">Enviando…</span>
              <span v-else>Enviar pago para revisión</span>
            </button>
          </form>
        </div>
      </div>

      <p class="mt-6 text-center text-xs text-reina-dark-500">
        🔒 Pago seguro. Licencia emitida al confirmarse.
      </p>
    </main>
  </div>
</template>

<script setup lang="ts">
definePageMeta({ layout: false })

const router = useRouter()
const { createOrder, payWithStripe, payWithBinance, payWithManual } = useCheckout()

const tabs = [
  { id: 'stripe',     label: 'Stripe' },
  { id: 'binance',    label: 'Binance Pay' },
  { id: 'pago_movil', label: 'Pago Móvil' },
  { id: 'zelle',      label: 'Zelle' },
]

const activeTab = ref<'stripe' | 'binance' | 'pago_movil' | 'zelle'>('stripe')
const loading = ref(false)
const error = ref<string | null>(null)

const manual = reactive({
  reference: '',
  sender_email: '',
  sender_phone: '',
})

const config = reactive<{ reina?: any }>({})

onMounted(async () => {
  // Carga instrucciones bancarias desde un endpoint público.
  // En Fase 6 también serviremos vía /api/admin/config; por ahora lo dejamos vacío
  // y el front muestra "—" si no llega. Para tests el backend sirve esta info.
  try {
    const res = await $fetch<any>('http://127.0.0.1:8000/api/public/bank-instructions', { retry: 0 }).catch(() => null)
    if (res?.data) {
      config.reina = res.data
    }
  } catch {
    // silencioso: las instrucciones se pueden mostrar vacías
  }
})

const copy = async (label: string) => {
  const map: Record<string, string> = {
    banco:   config.reina?.manual_payments?.bank_instructions?.pago_movil?.bank ?? '',
    teléfono: config.reina?.manual_payments?.bank_instructions?.pago_movil?.phone ?? '',
    cédula:  config.reina?.manual_payments?.bank_instructions?.pago_movil?.id_number ?? '',
    email:   config.reina?.manual_payments?.bank_instructions?.zelle?.email ?? '',
  }
  try {
    await navigator.clipboard.writeText(map[label] ?? '')
  } catch {
    // silencioso
  }
}

const onStripe = async () => {
  error.value = null
  loading.value = true
  try {
    const order = await createOrder('lifetime')
    const result = await payWithStripe(order.id)
    if (result.checkout_url) {
      window.location.href = result.checkout_url
    } else {
      error.value = 'No pudimos iniciar el pago con Stripe. Intentá de nuevo.'
    }
  } catch (err: any) {
    error.value = err?.message ?? 'Error iniciando el pago.'
  } finally {
    loading.value = false
  }
}

const onBinance = async () => {
  error.value = null
  loading.value = true
  try {
    const order = await createOrder('lifetime')
    const result = await payWithBinance(order.id)
    if (result.checkout_url) {
      window.location.href = result.checkout_url
    } else {
      error.value = 'No pudimos iniciar el pago con Binance. Intentá de nuevo.'
    }
  } catch (err: any) {
    error.value = err?.message ?? 'Error iniciando el pago.'
  } finally {
    loading.value = false
  }
}

const onManual = async (gateway: 'pago_movil' | 'zelle') => {
  error.value = null
  loading.value = true
  try {
    const order = await createOrder('lifetime')
    await payWithManual(order.id, gateway, {
      reference: manual.reference,
      sender_email: manual.sender_email || undefined,
      sender_phone: manual.sender_phone || undefined,
    })
    await router.push('/billing/gracias?manual=1')
  } catch (err: any) {
    error.value = err?.message ?? 'No pudimos enviar tu pago. Verificá los datos.'
  } finally {
    loading.value = false
  }
}
</script>