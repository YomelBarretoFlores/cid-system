<?php

declare(strict_types=1);

namespace App\Shared\Auth\Support;

use App\Shared\Auth\Models\User;
use App\Shared\Auth\Notifications\CorreoDeCreacionDeContrasena;
use App\Shared\Support\Exceptions\ReglaDeNegocioIncumplida;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Throwable;

// Staff never get a typed password: the CILN emails a link so each person creates their own (the self-service «forgot» flow sends the reset email instead).
final class EnlaceDeContrasena
{
    public static function enviar(?string $email): void
    {
        throw_if($email === null, ReglaDeNegocioIncumplida::class, 'Esta cuenta no tiene correo. Cambia su contraseña en la oficina, desde Cuentas de docentes.');

        try {
            $estado = Password::broker()->sendResetLink(['email' => $email], self::invitar(...));
        } catch (Throwable $error) {
            Log::warning('No se pudo enviar el enlace para crear la contraseña.', ['causa' => $error::class]);
            $estado = null;
        }

        throw_if($estado === Password::RESET_THROTTLED, ReglaDeNegocioIncumplida::class, 'Ya se envió un enlace a esta cuenta hace poco. Espera un minuto y vuelve a intentarlo.');
        throw_unless($estado === Password::RESET_LINK_SENT, ReglaDeNegocioIncumplida::class, 'No se pudo enviar el enlace para crear la contraseña.');
    }

    private static function invitar(User $usuario, string $token): string
    {
        $usuario->notify(new CorreoDeCreacionDeContrasena($token));

        return Password::RESET_LINK_SENT;
    }
}
