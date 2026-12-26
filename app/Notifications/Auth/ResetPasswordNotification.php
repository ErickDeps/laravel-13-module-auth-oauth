<?php

namespace App\Notifications\Auth;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    use Queueable;

    public function __construct(protected string $token) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $expire = config(
            'auth.passwords.' . config('auth.defaults.passwords') . '.expire'
        );

        $url = route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);

        return (new MailMessage)
            ->subject(__('Restablecer contraseña'))
            ->line(__('Has recibido este correo porque solicitaste restablecer tu contraseña.'))
            ->action(__('Restablecer contraseña'), $url)
            ->line(__('Este enlace expirará en :minutes minutos.', [
                'minutes' => $expire,
            ]))
            ->line(__('Si no solicitaste este cambio, puedes ignorar este correo.'));
    }
}
