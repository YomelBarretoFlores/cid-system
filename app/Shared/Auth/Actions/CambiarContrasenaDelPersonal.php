<?php

declare(strict_types=1);

namespace App\Shared\Auth\Actions;

use App\Shared\Auth\Models\User;
use App\Shared\Auth\Support\ContrasenaDeOficina;
use App\Shared\Auth\Support\GestoresDeUsuarios;
use App\Shared\Support\Database\Transaccion;
use App\Shared\Support\Exceptions\ReglaDeNegocioIncumplida;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

// Staff who forgot the password get a new one from whoever manages users; the second factor stays as it was.
final readonly class CambiarContrasenaDelPersonal
{
    public function __construct(private CerrarSesionesDeCuenta $cerrarSesiones) {}

    public function __invoke(int $usuarioId, string $contrasena, User $actor): void
    {
        ContrasenaDeOficina::validar($contrasena);

        Transaccion::ejecutar(function () use ($usuarioId, $contrasena, $actor): void {
            GestoresDeUsuarios::bloquear();
            GestoresDeUsuarios::autorizar($actor);

            $usuario = User::query()->whereKey($usuarioId)->lockForUpdate()->firstOrFail();
            throw_if($usuario->id === $actor->id, ReglaDeNegocioIncumplida::class, 'Cambia tu propia contraseña desde tu perfil.');
            throw_unless($usuario->roles()->exists() || $usuario->permissions()->exists(), ReglaDeNegocioIncumplida::class, 'No es una cuenta del personal.');

            $usuario->forceFill(['password' => $contrasena, 'remember_token' => Str::random(60)])->save();
            $usuario->tokens()->delete();
        });

        Log::info('Se cambió la contraseña de una cuenta del personal.', ['usuario_id' => $usuarioId, 'cambiado_por' => $actor->id]);

        // After the commit, so a failure closing sessions never undoes the change.
        $this->cerrarSesiones->borrarSesiones($usuarioId);
    }
}
