<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email que se dispara al regenerar recovery codes de 2FA.
 *
 * Si el admin NO fue quien lo hizo, debe contactar a soporte inmediatamente.
 */
class RecoveryCodesRegeneratedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public int $userId,
        public ?string $ip = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Tus códigos de recuperación 2FA fueron regenerados')
            ->greeting('Hola, ' . $notifiable->name)
            ->line('Los códigos de recuperación de tu 2FA fueron regenerados.')
            ->line('')
            ->line('**Si vos realizaste esta acción**, no hay nada más que hacer. Los códigos anteriores ya no funcionan.')
            ->line('')
            ->line('**Si NO realizaste esta acción**, alguien pudo haber accedido a tu cuenta. Contactanos de inmediato a soporte@reina-pos.com para investigar.')
            ->line('')
            ->line('IP de la regeneración: ' . ($this->ip ?? 'desconocida'))
            ->salutation('— El equipo de Reina POS');
    }
}