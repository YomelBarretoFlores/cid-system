<?php

declare(strict_types=1);

namespace App\Modules\Personas\Actions;

use App\Modules\Personas\Contracts\AccesoConDocumento;
use App\Modules\Personas\Data\CuentaDelPortal;
use App\Modules\Personas\Enums\PermisoPersona;
use App\Modules\Personas\Models\Persona;
use App\Shared\Auth\Models\User;
use App\Shared\Auth\Support\ContrasenaDeOficina;
use App\Shared\Support\Exceptions\ReglaDeNegocioIncumplida;
use Illuminate\Auth\Access\AuthorizationException;

// Staff create the account of a record on file after checking the identity document at the office, as for teachers:
// the document number is the username and staff hand over the password, so no email is needed.
final readonly class CrearCuentaDelPortal
{
    public function __construct(private AccesoConDocumento $acceso) {}

    public function __invoke(int $personaId, string $contrasena, User $personal): CuentaDelPortal
    {
        throw_unless($personal->can(PermisoPersona::Gestionar->value), AuthorizationException::class);
        ContrasenaDeOficina::validar($contrasena);
        throw_if(Persona::query()->findOrFail($personaId)->user_id !== null, ReglaDeNegocioIncumplida::class, 'Esta persona ya tiene una cuenta del portal.');

        return ($this->acceso)($personaId, $contrasena);
    }
}
