/**
 * Composable para crear una orden y disparar el método de pago seleccionado.
 *
 * Flujo:
 *   1. POST /api/orders (con Idempotency-Key uuid)
 *   2. POST /api/payments/{stripe|binance|manual} con order_id
 *   3. Devuelve { checkout_url } para redirect, o { status } para manual
 */
import { v4 as uuidv4 } from 'uuid'

export type PaymentGateway = 'stripe' | 'binance' | 'pago_movil' | 'zelle'

export interface PaymentResult {
  payment_id: number
  checkout_url?: string
  session_id?: string
  prepay_id?: string
  status?: string
  expires_at?: string
}

export const useCheckout = () => {
  const { request } = useApi()
  const auth = useAuthStore()

  /**
   * Crea una orden pending con Idempotency-Key.
   */
  const createOrder = async (planCode: string): Promise<{ id: number }> => {
    // Generamos la key una sola vez por sesión de checkout.
    const idempotencyKey = uuidv4()
    const data = await request<{ id: number }>('/orders', {
      method: 'POST',
      headers: { 'Idempotency-Key': idempotencyKey },
      body: { plan_code: planCode },
    })
    return data
  }

  /**
   * Inicia un pago Stripe (devuelve checkout_url).
   */
  const payWithStripe = async (orderId: number) => {
    return request<PaymentResult>('/payments/stripe', {
      method: 'POST',
      body: { order_id: orderId },
    })
  }

  /**
   * Inicia un pago Binance (devuelve checkout_url).
   */
  const payWithBinance = async (orderId: number) => {
    return request<PaymentResult>('/payments/binance', {
      method: 'POST',
      body: { order_id: orderId },
    })
  }

  /**
   * Envía un pago manual (Pago Móvil o Zelle).
   */
  const payWithManual = async (
    orderId: number,
    gateway: 'pago_movil' | 'zelle',
    fields: { reference: string; sender_email?: string; sender_phone?: string }
  ) => {
    return request<PaymentResult>('/payments/manual', {
      method: 'POST',
      body: {
        order_id: orderId,
        gateway,
        reference: fields.reference,
        sender_email: fields.sender_email,
        sender_phone: fields.sender_phone,
        amount_cents: 14900, // lifetime price
      },
    })
  }

  return { createOrder, payWithStripe, payWithBinance, payWithManual }
}