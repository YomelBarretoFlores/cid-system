<?php

declare(strict_types=1);

namespace App\Modules\Docencia\Actions;

use App\Modules\Academico\Contracts\BloqueoDeGrupo;
use App\Modules\Academico\Data\SesionDeClase;
use App\Modules\Docencia\Enums\ConfirmacionDeClase;
use App\Modules\Docencia\Enums\EstadoAsistencia;
use App\Modules\Docencia\Models\Asistencia;
use App\Modules\Docencia\Models\ClaseDictada;
use App\Modules\Docencia\Support\ClasesDelHorario;
use App\Modules\Docencia\Support\GrupoACargo;
use App\Modules\Docencia\Support\MarcasDeAsistencia;
use App\Modules\Docencia\Support\TemaDeLaClase;
use App\Modules\Docencia\Support\VentanasDeLlamado;
use App\Modules\Matricula\Contracts\EstudiantesDelGrupo;
use App\Modules\Matricula\Data\EstudianteDelGrupo;
use App\Shared\Auth\Models\User;
use App\Shared\Support\Database\Transaccion;
use App\Shared\Support\Exceptions\ReglaDeNegocioIncumplida;
use Carbon\CarbonImmutable;

final readonly class RegistrarLlamadoDeCierre
{
    public function __construct(
        private BloqueoDeGrupo $bloqueoDeGrupo,
        private EstudiantesDelGrupo $estudiantesDelGrupo,
    ) {}

    /**
     * @param  array<int, mixed>  $estados  state per enrollment id, for every student enrolled on the class date
     */
    public function __invoke(int $grupoId, int $docenteId, string $fecha, string $horaInicio, array $estados, User $usuario, ?string $tema = null): ClaseDictada
    {
        $dia = ClasesDelHorario::fechaDeClase($fecha, $horaInicio);
        $tema = TemaDeLaClase::normalizar($tema);

        return Transaccion::ejecutar(function () use ($grupoId, $docenteId, $dia, $horaInicio, $estados, $usuario, $tema): ClaseDictada {
            $grupo = ($this->bloqueoDeGrupo)($grupoId);
            GrupoACargo::asegurar($grupo, $docenteId, 'la asistencia solo se registra');
            $sesion = ClasesDelHorario::sesionDelPeriodo($grupo, $dia, $horaInicio);
            $ventanas = VentanasDeLlamado::de($dia, $sesion);
            $ahora = ClasesDelHorario::ahora();
            $this->asegurarVentana($ventanas, $dia, $ahora);
            $clase = $this->clase($grupoId, $dia, $sesion, $ventanas, $ahora);
            $tema = TemaDeLaClase::exigir($tema ?? $clase->tema);
            $matriculas = array_map(fn (EstudianteDelGrupo $estudiante): int => $estudiante->matriculaId, ClasesDelHorario::estudiantesDe(($this->estudiantesDelGrupo)($grupoId), $dia));
            $marcas = MarcasDeAsistencia::validar($estados, $matriculas, [EstadoAsistencia::Presente, EstadoAsistencia::Falta]);

            // A class without a first call is created here; it is taught by the teacher who takes the closing call.
            $clase->fill([
                'hora_fin' => $sesion->horaFin,
                'docente_id' => $clase->docente_id ?? $docenteId,
                'llamado_cierre_en' => $clase->llamado_cierre_en ?? now(),
                'confirmacion' => ConfirmacionDeClase::Pendiente,
                'registrado_por' => $usuario->id,
                'tema' => $tema,
            ])->save();

            foreach ($marcas as $matriculaId => $estado) {
                Asistencia::query()->updateOrCreate(['clase_id' => $clase->id, 'matricula_id' => $matriculaId], ['estado_cierre' => $estado]);
            }

            return $clase;
        });
    }

    private function asegurarVentana(VentanasDeLlamado $ventanas, CarbonImmutable $dia, CarbonImmutable $ahora): void
    {
        if ($ahora->lt($ventanas->abreCierre())) {
            throw new ReglaDeNegocioIncumplida("El llamado de cierre de la clase del {$dia->format('d/m/Y')} se abre a las {$ventanas->abreCierre()->format('H:i')}.");
        }

        if ($ahora->gt($ventanas->cierraCierre())) {
            throw new ReglaDeNegocioIncumplida("El llamado de cierre de la clase del {$dia->format('d/m/Y')} cerró a las {$ventanas->cierraCierre()->format('H:i')}.");
        }
    }

    private function clase(int $grupoId, CarbonImmutable $dia, SesionDeClase $sesion, VentanasDeLlamado $ventanas, CarbonImmutable $ahora): ClaseDictada
    {
        $clave = ['grupo_id' => $grupoId, 'fecha' => $dia->toDateString(), 'hora_inicio' => $sesion->horaInicio];
        $clase = ClaseDictada::query()->where($clave)->lockForUpdate()->first();

        if ($clase === null) {
            // The second call alone is for a class whose first call window already ended.
            return $ventanas->inicioAbierto($ahora) ? throw new ReglaDeNegocioIncumplida('Primero toma el llamado de inicio de esta clase.') : new ClaseDictada($clave);
        }

        if ($clase->registro_posterior) {
            throw new ReglaDeNegocioIncumplida('Esta clase se registró como registro posterior; no tiene llamado de cierre.');
        }

        if ($clase->llamado_inicio_en === null && $clase->llamado_cierre_en === null) {
            throw new ReglaDeNegocioIncumplida('Primero toma el llamado de inicio de esta clase.');
        }

        if (! in_array($clase->confirmacion, [null, ConfirmacionDeClase::Pendiente], true)) {
            throw new ReglaDeNegocioIncumplida('El delegado ya revisó esta clase; el llamado de cierre ya no se puede cambiar.');
        }

        return $clase;
    }
}
