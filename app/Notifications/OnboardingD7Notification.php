<?php

namespace App\Notifications;

use App\Models\License;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email D+7 — Invitación a la comunidad de soporte (WhatsApp).
 */
class OnboardingD7Notification extends Notification
{
    use Queueable;

    public function __construct(public License $license) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $whatsappUrl = config('reina.whatsapp_support', 'https://wa.me/584140000000');
        $supportEmail = config('reina.brand.support_email', 'soporte@reina-pos.com');

        return (new MailMessage)
            ->subject('Conectate con la comunidad de Reina POS')
            ->greeting('Hola, ' . $notifiable->name)
            ->line('¡Ya llevás una semana con Reina POS! Querés compartir tu experiencia o necesitás ayuda?')
            ->line('')
            ->line('**Comunidad de comerciantes**')
            ->line('Sumate al grupo de WhatsApp donde cientos de usuarios comparten tips, casos y novedades.')
            ->action('Entrar al grupo', $whatsappUrl)
            ->line('')
            ->line('**¿Necesitás soporte directo?**')
            ->line("Escribinos a {$supportEmail} o abrí un ticket desde tu panel.")
            ->line('')
            ->line('Tu licencia de por vida incluye actualizaciones y soporte.')
            ->salutation('— El equipo de Reina POS');
    }
}