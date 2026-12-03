<?php

declare(strict_types=1);

namespace App\Shared\Auth\Data;

// The email and the password are only read when the account is created; the DNI also when an account without one gets it.
final readonly class DatosDeUsuarioDelPersonal
{
    /**
     * @param  list<int>  $roles
     * @param  list<string>  $permisos
     */
    public function __construct(
        public string $nombre,
        public ?string $correo,
        public array $roles,
        public array $permisos,
        public ?string $usuario = null,
        public ?string $contrasena = null,
    ) {}
}
