// k6 — Test de carga: webhook de Stripe (firmado)
// Ejecutar: k6 run --duration 30s --vus 20 infra/load-tests/stripe-webhook.js
//
// El webhook es público (sin auth) pero valida firma criptográfica.
// Para este test firmamos el payload con el mismo secret que el backend en dev.

import http from 'k6/http'
import crypto from 'k6/crypto'
import { check } from 'k6'

export const options = {
    vus: 20,
    duration: '30s',
    thresholds: {
        http_req_duration: ['p(95)<200'],
        http_req_failed: ['rate<0.05'],
    },
}

const BASE = __ENV.BASE_URL || 'http://127.0.0.1:8002'
const SECRET = __ENV.STRIPE_WEBHOOK_SECRET || 'whsec_test_super_secret'

function signPayload(timestamp, payload) {
    const signed = `${timestamp}.${payload}`
    return crypto.createHMAC('sha256', SECRET).update(signed).digest()
}

export default function () {
    const timestamp = Math.floor(Date.now() / 1000).toString()
    const eventId = `evt_load_${__VU}_${__ITER}_${Date.now()}`
    const payload = JSON.stringify({
        id: eventId,
        type: 'checkout.session.completed',
        data: { object: { id: 'cs_load', client_reference_id: '1' } },
    })

    const signature = signPayload(timestamp, payload)
    const sigHeader = `t=${timestamp},v1=${signature}`

    const res = http.post(`${BASE}/api/webhooks/stripe`, payload, {
        headers: {
            'Content-Type': 'application/json',
            'Stripe-Signature': sigHeader,
        },
    })

    // 200 (procesado) o 410/200 (duplicado) son válidos.
    // 401 (firma inválida) sería error.
    check(res, {
        'webhook responded (any 2xx)': (r) => r.status >= 200 && r.status < 300,
        'no 401 (firma OK)': (r) => r.status !== 401,
    })
}