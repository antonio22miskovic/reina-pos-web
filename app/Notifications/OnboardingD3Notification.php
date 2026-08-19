<?php

namespace App\Notifications;

use App\Models\License;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email D+3 — "3 tips para configurar tu inventario en menos de 10 minutos".
 */
class OnboardingD3Notification extends Notification
{
    use Queueable;

    public function __construct(public License $license) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $instructionsUrl = config('reina.instructions_url', 'https://docs.reina-pos.com/');
        $panelUrl = config('app.url') . '/mi-licencia';

        return (new MailMessage)
            ->subject('3 tips para configurar tu inventario en menos de 10 minutos')
            ->greeting('Hola, ' . $notifiable->name)
            ->line('Ya llevás unos días con Reina POS. Estos 3 tips rápidos te van a ahorrar tiempo:')
            ->line('')
            ->line('**1. Carga productos con el lector de códigos de barras**')
            ->line('Andá a *Catálogo → Importar* y usá tu lector USB. Ahorrás 5 minutos por cada 50 productos.')
            ->line('')
            ->line('**2. Activá el modo "stock bajo"**')
            ->line('En *Configuración → Alertas*, marcá el umbral (ej. < 5 unidades). Te avisamos por email antes de quedarte sin stock.')
            ->line('')
            ->line('**3. Hacé tu primera caja de prueba**')
            ->line('Antes de abrir al público, simulá una venta en *Caja → Modo prueba*. Así verificás tickets e impresión.')
            ->action('Ver guía completa', $instructionsUrl)
            ->salutation('— El equipo de Reina POS');
    }
}