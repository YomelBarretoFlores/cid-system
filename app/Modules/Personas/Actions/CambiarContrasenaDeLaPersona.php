<?php

declare(strict_types=1);

namespace App\Modules\Personas\Actions;

use App\Modules\Personas\Enums\PermisoPersona;
use App\Modules\Personas\Models\Persona;
use App\Shared\Auth\Actions\CambiarContrasenaEnOficina;
use App\Shared\Auth\Models\User;
use App\Shared\Auth\Support\ContrasenaDeOficina;
use App\Shared\Support\Exceptions\ReglaDeNegocioIncumplida;
use Illuminate\Auth\Access\AuthorizationException;

// Without email, a student who forgot the password gets a new one at the office.
final readonly class CambiarContrasenaDeLaPersona
{
    public function __construct(private CambiarContrasenaEnOficina $cambiar) {}

    public function __invoke(int $personaId, string $contrasena, User $personal): void
    {
        throw_unless($personal->can(PermisoPersona::Gestionar->value), AuthorizationException::class);
        ContrasenaDeOficina::validar($contrasena);
        $usuarioId = Persona::query()->findOrFail($personaId)->user_id ?? throw new ReglaDeNegocioIncumplida('Esta persona aún no tiene una cuenta del portal.');

        ($this->cambiar)($usuarioId, $contrasena, $personal);
    }
}
