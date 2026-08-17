<?php

namespace App\Notifications;

use App\Models\License;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email unificado que se manda cuando un pago automático (Stripe/Binance) es aprobado.
 *
 * Combina:
 *  - Confirmación del pago recibido.
 *  - Licencia lifetime_key visible (para respaldo).
 *  - CTA al panel para gestionarla.
 *
 * Se eligió un solo email (en lugar de 2 separados) para reducir el ruido en la
 * inbox del usuario en el momento más importante: el de la activación.
 */
class PaymentApprovedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Payment $payment,
        public Order $order,
        public License $license,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $amount = number_format($this->payment->amount_cents / 100, 2);
        $panelUrl = config('app.url') . '/mi-licencia';

        return (new MailMessage)
            ->subject('¡Tu pago fue aprobado! Licencia Reina POR VIDA activa')
            ->greeting('¡Hola, ' . $notifiable->name . '!')
            ->line("Recibimos tu pago de **\${$amount} USD** vía **{$this->payment->gatewayLabel()}**. Tu licencia de por vida ya está activa.")
            ->line('')
            ->line('**Tu clave de licencia (lifetime):**')
            ->line('`' . $this->license->key . '`')
            ->line('')
            ->line('Guardá esta clave en un lugar seguro. La vas a necesitar para activar Reina POS en tu equipo.')
            ->action('Ir a mi panel', $panelUrl)
            ->line('')
            ->line('Gracias por confiar en Reina POS.')
            ->salutation('— El equipo de Reina POS');
    }
}