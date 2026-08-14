<?php

namespace App\Notifications;

use App\Models\License;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email que recibe el usuario cuando se emite su licencia trial.
 *
 * Incluye la `trial_key` visible para que pueda guardarla de respaldo,
 * más un CTA al dashboard.
 */
class TrialIssuedNotification extends Notification
{
    use Queueable;

    public function __construct(public License $license) {}

    /**
     * Canales de entrega: sólo email.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $days = (int) config('reina.license.trial_duration_days', 30);
        $panelUrl = config('app.url') . '/mi-licencia';

        return (new MailMessage)
            ->subject('¡Tu trial de 30 días de Reina POS está activa!')
            ->greeting('¡Hola, ' . $notifiable->name . '!')
            ->line('Tu cuenta en Reina POS está lista. Tenés **30 días completos** para probar el sistema sin límite.')
            ->line('')
            ->line('**Tu clave de licencia:**')
            ->line('`' . $this->license->key . '`')
            ->line('')
            ->line('Guardá esta clave en un lugar seguro. La vas a necesitar para activar Reina POS en tu equipo.')
            ->action('Ir a mi panel', $panelUrl)
            ->line('')
            ->line("Si comprás la licencia de por vida dentro de los próximos {$days} días, te bonificamos los días restantes.")
            ->salutation('— El equipo de Reina POS');
    }
}