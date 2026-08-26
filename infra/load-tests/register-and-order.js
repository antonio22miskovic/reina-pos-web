// k6 — Test de carga: register + create-order
// Ejecutar: k6 run --duration 30s --vus 10 infra/load-tests/register-and-order.js
//
// SLOs:
//  - p95 < 800ms para register
//  - p95 < 600ms para create-order
//  - Tasa de errores < 1%

import http from 'k6/http'
import { check } from 'k6'
import { uuidv4 } from 'https://jslib.k6.io/k6-utils/1.4.0/index.js'

export const options = {
    vus: 10,
    duration: '30s',
    thresholds: {
        http_req_duration: ['p(95)<800'],
        http_req_failed: ['rate<0.01'],
    },
}

const BASE = __ENV.BASE_URL || 'http://127.0.0.1:8002'

export default function () {
    const email = `loadtest-${uuidv4()}@example.com`

    // 1) Register
    const regRes = http.post(
        `${BASE}/api/auth/register`,
        JSON.stringify({ name: 'Load User', email, password: 'secret123' }),
        { headers: { 'Content-Type': 'application/json', Accept: 'application/json' } }
    )
    check(regRes, {
        'register 201': (r) => r.status === 201,
        'has token': (r) => !!r.json('data.token'),
    })

    if (regRes.status !== 201) return

    const token = regRes.json('data.token')
    const headers = {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        Authorization: `Bearer ${token}`,
    }

    // 2) Create Order (requiere Idempotency-Key).
    const orderRes = http.post(
        `${BASE}/api/orders`,
        JSON.stringify({ plan_code: 'lifetime' }),
        { headers: { ...headers, 'Idempotency-Key': `loadtest-${uuidv4()}` } }
    )
    check(orderRes, {
        'order 201': (r) => r.status === 201,
        'order has id': (r) => !!r.json('data.id'),
    })
}