<?php

declare(strict_types=1);

namespace App\Shared\Auth\Actions;

use App\Shared\Auth\Data\DatosDeUsuarioDelPersonal;
use App\Shared\Auth\Models\User;
use App\Shared\Auth\Support\ContrasenaDeOficina;
use App\Shared\Auth\Support\GestoresDeUsuarios;
use App\Shared\Support\Database\Transaccion;
use App\Shared\Support\Exceptions\ReglaDeNegocioIncumplida;
use Illuminate\Database\UniqueConstraintViolationException;
use Spatie\Permission\PermissionRegistrar;

final readonly class GuardarUsuarioDelPersonal
{
    public const string CORREO_REPETIDO = 'Ya existe una cuenta con ese correo.';

    public const string DNI_REPETIDO = 'Ya existe una cuenta con ese DNI.';

    public function __invoke(DatosDeUsuarioDelPersonal $datos, User $actor, ?int $usuarioId = null): User
    {
        try {
            $usuario = Transaccion::ejecutar(fn (): User => $this->guardar($datos, $actor, $usuarioId));
        } catch (UniqueConstraintViolationException $error) {
            throw new ReglaDeNegocioIncumplida(str_contains($error->getMessage(), 'users_usuario_unique') ? self::DNI_REPETIDO : self::CORREO_REPETIDO, $error->getCode(), $error);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $usuario;
    }

    private function guardar(DatosDeUsuarioDelPersonal $datos, User $actor, ?int $usuarioId): User
    {
        GestoresDeUsuarios::bloquear();
        GestoresDeUsuarios::autorizar($actor);

        $usuario = $usuarioId === null ? $this->nueva($datos) : User::query()->whereKey($usuarioId)->lockForUpdate()->firstOrFail();
        $usuario->forceFill(['name' => trim($datos->nombre)]);
        $this->asignarDni($usuario, $datos->usuario);
        $usuario->save();
        $usuario->syncRoles($datos->roles);
        $usuario->syncPermissions([...array_diff($datos->permisos, [User::ADMIN_PANEL_PERMISSION]), User::ADMIN_PANEL_PERMISSION]);

        if ($usuario->id === $actor->id) {
            GestoresDeUsuarios::asegurarQueLoConserva($actor);
        }

        GestoresDeUsuarios::asegurarQueQuedeUno();

        return $usuario;
    }

    private function nueva(DatosDeUsuarioDelPersonal $datos): User
    {
        $correo = User::normalizarCorreo($datos->correo);
        throw_if($correo === null && User::normalizarUsuario($datos->usuario) === null, ReglaDeNegocioIncumplida::class, 'Escribe el DNI o el correo de la cuenta.');
        ContrasenaDeOficina::validar((string) $datos->contrasena);

        return (new User)->forceFill(['email' => $correo, 'password' => $datos->contrasena]);
    }

    // A DNI is given once: an account that already has one keeps it, so the username staff hand out never changes under them.
    private function asignarDni(User $usuario, ?string $dni): void
    {
        $dni = User::normalizarUsuario($dni);

        if ($dni === null || $usuario->usuario !== null) {
            return;
        }

        throw_if(User::query()->where('usuario', $dni)->exists(), ReglaDeNegocioIncumplida::class, self::DNI_REPETIDO);
        $usuario->usuario = $dni;
    }
}
