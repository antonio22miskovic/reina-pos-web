<?php

namespace App\Notifications;

use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Notificación INTERNA al equipo de finanzas (no al cliente).
 *
 * Se dispara cada vez que entra un pago manual nuevo, para que el admin
 * revise la cola en /admin/payments sin necesidad de chequear manualmente.
 */
class NewManualPaymentAdminNotification extends Notification
{
    use Queueable;

    public function __construct(public Payment $payment) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $reference = $this->payment->reference ?? 'sin referencia';
        $adminUrl = config('app.url') . '/admin/payments';

        return (new MailMessage)
            ->subject('Nuevo pago manual recibido — revisión necesaria')
            ->greeting('Hola, equipo de finanzas')
            ->line("Recibimos un nuevo pago manual por **{$this->payment->gatewayLabel()}** que necesita revisión.")
            ->line('')
            ->line('**Datos del pago:**')
            ->line("- Monto: \${$this->payment->amount_cents / 100} {$this->payment->currency}")
            ->line("- Referencia: `{$reference}`")
            ->line("- Email emisor: " . ($this->payment->sender_email ?? '—'))
            ->line("- Teléfono: " . ($this->payment->sender_phone ?? '—'))
            ->line("- Expira: " . ($this->payment->expires_at?->toDayDateTimeString() ?? '—'))
            ->action('Revisar ahora', $adminUrl)
            ->line('')
            ->line('Si no se aprueba o rechaza dentro de las próximas 48 horas, el pago expira automáticamente.')
            ->salutation('— Sistema Reina POS');
    }
}