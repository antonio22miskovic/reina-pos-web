<?php

namespace App\Notifications;

use App\Actions\Licensing\GenerateDownloadLinkAction;
use App\Models\License;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email D+0 — "Primeros pasos con Reina POS" + magic link de descarga.
 *
 * Se dispara inmediatamente tras ApprovePaymentAction (manual o auto).
 * El magic link es de un solo uso y expira en 24h.
 */
class OnboardingD0Notification extends Notification
{
    use Queueable;

    public function __construct(
        public User $user,
        public License $license,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        /** @var GenerateDownloadLinkAction $action */
        $action = app(GenerateDownloadLinkAction::class);
        [$plain, $token] = $action->execute($this->user);
        $downloadUrl = url("/api/download/{$plain}");

        $videoUrl = config('reina.video_tutorial_url', 'https://www.youtube.com/');
        $instructionsUrl = config('reina.instructions_url', 'https://docs.reina-pos.com/');
        $panelUrl = config('app.url') . '/mi-licencia';

        return (new MailMessage)
            ->subject('¡Tu licencia Reina POS está activa! Descargá ahora')
            ->greeting('¡Hola, ' . $notifiable->name . '!')
            ->line('Tu pago fue aprobado y tu licencia de por vida ya está activa.')
            ->line('')
            ->line('**Tu clave de licencia:**')
            ->line('`' . $this->license->key . '`')
            ->line('')
            ->line('**Paso 1: descargá Reina POS**')
            ->line('Click en el botón de abajo. Este enlace expira en 24 horas y se puede usar una sola vez.')
            ->action('Descargar instalador', $downloadUrl)
            ->line('')
            ->line('**Paso 2: activá tu licencia**')
            ->line('Una vez instalado, abrí Reina POS e ingresá la clave de arriba.')
            ->line('')
            ->line('**Paso 3: aprendé los básicos en 5 minutos**')
            ->line("Mirá el video tutorial: {$videoUrl}")
            ->line('')
            ->line('¿Necesitás ayuda? Respondé este email o escribinos a soporte.')
            ->salutation('— El equipo de Reina POS');
    }
}