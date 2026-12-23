<?php

declare(strict_types=1);

namespace App\Modules\Docencia\Actions;

use App\Modules\Academico\Enums\NivelCurricular;
use App\Modules\Docencia\Contracts\DocentesHabilitados;
use App\Modules\Docencia\Contracts\ProgramacionDeExamen;
use App\Modules\Docencia\Data\ExamenProgramado;
use App\Shared\Support\Exceptions\ReglaDeNegocioIncumplida;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

final readonly class ValidarProgramacionDeExamen implements ProgramacionDeExamen
{
    public function __construct(private DocentesHabilitados $docentesHabilitados) {}

    public function __invoke(int $idiomaId, ?NivelCurricular $nivel, CarbonImmutable $fecha, int $docenteId, ?string $registro): ExamenProgramado
    {
        throw_if(
            $fecha->setTimezone('America/Lima')->toDateString() < CarbonImmutable::today('America/Lima')->toDateString(),
            ReglaDeNegocioIncumplida::class,
            'El examen se programa para hoy o una fecha posterior.',
        );

        $docente = ($this->docentesHabilitados)($idiomaId, $nivel ?? NivelCurricular::Basico)[$docenteId]
            ?? throw new ReglaDeNegocioIncumplida('Elige un docente activo y habilitado para el idioma y el nivel del examen.');
        $registro = trim((string) $registro);
        throw_if(mb_strlen($registro) > 40, ReglaDeNegocioIncumplida::class, 'El número de registro admite hasta 40 caracteres.');

        return new ExamenProgramado($fecha->utc(), $docenteId, Str::beforeLast($docente, ' · '), $registro === '' ? null : $registro);
    }
}
