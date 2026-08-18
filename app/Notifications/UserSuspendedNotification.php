<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class UserSuspendedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public int $days,
        public string $reason,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Tu cuenta en Reina POS fue suspendida temporalmente')
            ->greeting('Hola, ' . $notifiable->name)
            ->line("Tu cuenta fue suspendida por **{$this->days} días** desde el panel administrativo.")
            ->line('')
            ->line('**Motivo:**')
            ->line($this->reason)
            ->line('')
            ->line('Durante este período no podrás iniciar sesión. Si creés que es un error, respondé este email.')
            ->salutation('— El equipo de Reina POS');
    }
}