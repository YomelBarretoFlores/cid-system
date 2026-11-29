<?php

declare(strict_types=1);

namespace App\Shared\Auth\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Tries;

// A new account has no password yet, so it is invited to create one instead of told to reset it. Queued and encrypted like the reset email.
#[Backoff([30, 120])]
#[Tries(3)]
final class CorreoDeCreacionDeContrasena extends ResetPassword implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(string $token)
    {
        parent::__construct($token);
        $this->afterCommit();
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Crea tu contraseña del CILN')
            ->greeting('¡Hola!')
            ->line('Se creó tu cuenta en el sistema del CILN. Para ingresar, primero crea tu contraseña.')
            ->action('Crear mi contraseña', $this->resetUrl($notifiable))
            ->line('El enlace vence en '.config('auth.passwords.users.expire').' minutos. Si vence, pide al CILN que te envíe uno nuevo.');
    }
}
