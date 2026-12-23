<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Actions;

use App\Modules\Academico\Contracts\CatalogoDeIdiomas;
use App\Modules\Academico\Data\IdiomaDelCatalogo;
use App\Modules\Academico\Enums\NivelCurricular;
use App\Modules\Docencia\Contracts\ProgramacionDeExamen;
use App\Modules\Tramites\Enums\EstadoTramite;
use App\Modules\Tramites\Models\Tramite;
use App\Modules\Tramites\Support\GestionDelPersonal;
use App\Modules\Tramites\Support\PresentacionDelExamen;
use App\Modules\Tramites\Support\RegistroDeMovimiento;
use App\Shared\Auth\Models\User;
use App\Shared\Support\Database\Transaccion;
use App\Shared\Support\Exceptions\ReglaDeNegocioIncumplida;
use Carbon\CarbonImmutable;

// Scheduling again replaces the date or the teacher; each change leaves a movement, which tells the student.
final readonly class ProgramarExamenDelTramite
{
    public function __construct(private ProgramacionDeExamen $programacion, private CatalogoDeIdiomas $catalogoDeIdiomas) {}

    public function __invoke(int $tramiteId, User $usuario, CarbonImmutable $fecha, int $docenteId, ?string $registro = null): Tramite
    {
        return Transaccion::ejecutar(function () use ($tramiteId, $usuario, $fecha, $docenteId, $registro): Tramite {
            $tramite = GestionDelPersonal::bloquear($tramiteId, $usuario, [EstadoTramite::EnProceso]);
            throw_unless($tramite->accion_final->rindeExamen(), ReglaDeNegocioIncumplida::class, 'Este trámite no lleva examen.');

            $nombre = (string) ($tramite->datos['idioma'] ?? '');
            $idioma = collect(($this->catalogoDeIdiomas)())->first(fn (IdiomaDelCatalogo $idioma): bool => $idioma->nombre === $nombre)
                ?? throw new ReglaDeNegocioIncumplida('El trámite no indica un idioma válido.');
            $nivel = NivelCurricular::tryFrom((string) ($tramite->datos['nivel'] ?? ''));
            $yaEstaba = $tramite->examen_en !== null;

            $tramite->update(($this->programacion)($idioma->id, $nivel, $fecha, $docenteId, $registro)->columnas());

            if ($tramite->wasChanged(['examen_en', 'examen_docente_id'])) {
                RegistroDeMovimiento::registrar($tramite, $usuario->id, ($yaEstaba ? 'Examen reprogramado: ' : 'Examen programado: ').PresentacionDelExamen::texto($tramite).'.');
            }

            return $tramite;
        });
    }
}
