<?php

namespace App\Notifications;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email al usuario cuando su pago manual es rechazado por el admin.
 *
 * Incluye el motivo del rechazo y un CTA para reintentar el pago
 * apuntando a /billing/upgrade con el order_id en la URL.
 */
class PaymentRejectedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Payment $payment,
        public Order $order,
        public string $reviewNote,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $retryUrl = config('app.url') . "/billing/upgrade?retry_order={$this->order->id}";

        return (new MailMessage)
            ->subject('Tu pago no fue aprobado — necesitamos revisarlo')
            ->greeting('Hola, ' . $notifiable->name)
            ->line("Recibimos tu pago por **{$this->payment->gatewayLabel()}** pero no pudimos aprobarlo.")
            ->line('')
            ->line('**Motivo:**')
            ->line($this->reviewNote)
            ->line('')
            ->line('Si querés, podés reintentar el pago con los datos correctos desde el siguiente enlace.')
            ->action('Reintentar pago', $retryUrl)
            ->line('')
            ->line('Si creés que es un error, respondé este email y lo revisamos.')
            ->salutation('— El equipo de Reina POS');
    }
}