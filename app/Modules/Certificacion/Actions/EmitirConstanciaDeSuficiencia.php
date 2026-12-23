<?php

declare(strict_types=1);

namespace App\Modules\Certificacion\Actions;

use App\Modules\Academico\Contracts\CiclosDelIdioma;
use App\Modules\Academico\Data\CicloDelIdioma;
use App\Modules\Academico\Enums\NivelCurricular;
use App\Modules\Certificacion\Enums\TipoDocumento;
use App\Modules\Certificacion\Models\Documento;
use App\Modules\Certificacion\Support\EmisionDeDocumento;
use App\Shared\Auth\Models\User;
use App\Shared\Support\Exceptions\ReglaDeNegocioIncumplida;
use Carbon\CarbonImmutable;

// Certifies the exam, not the cycles: grade, date, and how many cycles and teaching hours the level has.
final readonly class EmitirConstanciaDeSuficiencia
{
    public function __construct(private EmisionDeDocumento $emision, private CiclosDelIdioma $ciclosDelIdioma) {}

    /**
     * @param  array{nota?: string, nota_minima?: string, fecha?: string}  $examen
     */
    public function __invoke(int $personaId, string $idioma, NivelCurricular $nivel, array $examen, User $emisor): Documento
    {
        EmisionDeDocumento::asegurarPermiso($emisor);
        throw_unless(isset($examen['nota'], $examen['nota_minima'], $examen['fecha']), ReglaDeNegocioIncumplida::class, 'La constancia de suficiencia necesita la nota y la fecha del examen.');

        $ciclos = array_filter(($this->ciclosDelIdioma)($idioma), fn (CicloDelIdioma $ciclo): bool => $ciclo->activo && $ciclo->nivel === $nivel);
        $horas = array_sum(array_map(fn (CicloDelIdioma $ciclo): int => $ciclo->horasLectivas, $ciclos));

        return $this->emision->emitir(TipoDocumento::ConstanciaSuficiencia, $personaId, [
            'idioma' => $idioma,
            'nivel' => $nivel->value,
            'horas_lectivas' => $horas,
            'nota_final' => $examen['nota'],
            'detalle' => [
                'nota' => $examen['nota'],
                'nota_minima' => $examen['nota_minima'],
                'fecha_examen' => CarbonImmutable::parse($examen['fecha'])->toDateString(),
                'ciclos_del_nivel' => count($ciclos),
                'horas_del_nivel' => $horas,
            ],
        ], $emisor);
    }
}
