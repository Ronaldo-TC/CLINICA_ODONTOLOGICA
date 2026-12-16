<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CorreoSeguridad extends Notification
{
    public function __construct(public string $tipo, public string $url) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $verificar = $this->tipo === 'verificar';

        return (new MailMessage)
            ->subject($verificar ? 'Verifica tu correo · Clínica Odontológica UPEA' : 'Recuperación de contraseña · Clínica Odontológica UPEA')
            ->greeting('Hola, '.$notifiable->nombre_completo)
            ->line($verificar ? 'Confirma que este correo te pertenece. Debes iniciar sesión con tu cuenta para verificarlo.' : 'Se solicitó restablecer la contraseña de tu cuenta institucional.')
            ->action($verificar ? 'Verificar correo' : 'Restablecer contraseña', $this->url)
            ->line($verificar ? 'El enlace vence en 60 minutos.' : 'El enlace vence en 30 minutos y solo puede utilizarse una vez.')
            ->line('Si no solicitaste esta operación, ignora el mensaje o comunícate con administración.')
            ->salutation('Clínica Odontológica UPEA');
    }
}
