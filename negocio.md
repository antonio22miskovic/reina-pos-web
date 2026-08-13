# � Business Logic & Strategy Specification: Reina POS

## 🎯 1. Oferta Comercial y Propuesta de Valor

Reina POS se comercializa como el sistema definitivo para la gestión y escalabilidad de comercios y puntos de venta.

### Modalidades de Licenciamiento
1. **Prueba Gratuita de 30 Días**:
   - Requiere registro de usuario.
   - Acceso completo a las funciones durante 30 días.
   - Generación de licencia temporal (`trial_key`) ligada al identificador del equipo/negocio.
2. **Licencia de Por Vida (Lifetime License)**:
   - Pago único mediante múltiples métodos de pago.
   - Generación de licencia permanente activa sin caducidad.
   - Soporte para reactivación o migración de equipo bajo validación en el panel administrativo.

---

## 🎨 2. Experiencia de Usuario en la Landing Page (UI/UX & Conversión)

### Requerimientos Visuales y Animaciones
- **Scroll-Driven Animations**: Interacciones dinámicas visualmente atrapantes al hacer scroll (efectos de revelado, tarjetas flotantes y demostraciones del software en acción).
- **Enfoque en Dolor / Solución**:
  - *Problema*: Pérdida de inventario, lentitud en caja, falta de control en ventas diarias.
  - *Solución Reina POS*: Rapidez de cobro, reportes en tiempo real, control total de inventario y funcionamiento local de alta velocidad.
- **Llamados a la Acción (CTA) Claros**:
  - Botón Principal: *"Iniciar Prueba Gratis de 30 Días"* (Redirige a Registro/Login).
  - Botón Secundario: *"Comprar Licencia de Por Vida"* (Abre Modal de Pago/Licenciamiento).

---

## 💳 3. Pasarelas y Métodos de Pago

El sistema soportará dos flujos de verificación de pago:

| Método de Pago | Tipo de Verificación | Flujo de Aprobación |
| :--- | :--- | :--- |
| **Pago Móvil** (Venezuela) | Manual / Sincrónico | Usuario adjunta referencia y comprobante $\rightarrow$ Estado: `pending_review` $\rightarrow$ Aprobación en Admin. |
| **Zelle** | Manual | Usuario indica correo emisor y referencia $\rightarrow$ Estado: `pending_review` $\rightarrow$ Aprobación en Admin. |
| **Binance Pay** | Automatizado (Webhook) | Confirmación inmediata vía API $\rightarrow$ Emisión automática de licencia. |
| **Stripe** | Automatizado (Webhook) | Pago con tarjeta internacional $\rightarrow$ Emisión automática de licencia. |

---

## 🛡️ 4. Flujo de Usuario y Licenciamiento

```
[ Visitante ] ──> [ Landing Page (Animada) ]
│
├──> [ Registro / Login ]
│          │
│          ├──> [ Generar Licencia Trial (30 días) ]
│          └──> [ Seleccionar Método de Pago ]
│                     │
│                     ├──> (Pago Automático: Stripe/Binance) ──> [ Licencia Lifetime Inmediata ]
│                     └──> (Pago Manual: Pago Móvil/Zelle) ───> [ Verificación en Admin Panel ]
```

---

## 👑 5. Panel Administrativo (Backoffice & Control)

El administrador del sistema debe tener visibilidad total y métricas en tiempo real:

1. **Gestión de Usuarios y Descargas**:
   - Registro de usuarios con fecha de creación y estado de cuenta.
   - Registro de quienes activaron la versión *Trial* y días restantes de prueba.
2. **Control de Licencias**:
   - Listado global de licencias (Activas, Vencidas, Revocadas, Lifetime).
   - Posibilidad de activar/desactivar licencias manualmente o extender periodos de prueba.
3. **Módulo de Finanzas y Verificación de Pagos**:
   - Panel de aprobación manual de pagos por Pago Móvil y Zelle.
   - Historial de transacciones aprobadas, pendientes y rechazadas.
   - Cálculo del Total Facturado (MRR / One-Time Revenue).
