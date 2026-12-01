@use('App\Modules\Docencia\Enums\EstadoDeSesion')
<x-portal.tarjeta>
    <h2 class="text-[15.5px] font-semibold">Consolidado de control de asistencia del estudiante</h2>
    <p class="flex flex-wrap gap-x-4 gap-y-1.5 text-[13px] text-secundario sm:hidden">
        @foreach (EstadoDeSesion::cases() as $estado)
            <span class="flex items-center gap-1.5"><x-matricula::marca-de-sesion :estado="$estado" />{{ $estado->etiqueta() }}</span>
        @endforeach
    </p>
    <div class="grid gap-3 text-[13.5px] max-sm:hidden md:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]">
        <table class="tabla-sesiones">
            <thead><tr><th colspan="2">Leyenda</th></tr></thead>
            <tbody>
                @foreach (EstadoDeSesion::cases() as $estado)
                    <tr><td class="w-12 text-center"><x-matricula::marca-de-sesion :estado="$estado" /></td><td>{{ $estado->etiqueta() }}</td></tr>
                @endforeach
            </tbody>
        </table>
        <table class="tabla-sesiones">
            <thead><tr><th colspan="2">Definiciones</th></tr></thead>
            <tbody>
                <tr><td class="font-semibold whitespace-nowrap">Clases efectivas</td><td>Son las clases dictadas.</td></tr>
                <tr><td class="font-semibold whitespace-nowrap">Clases lectivas</td><td>Es el total de clases programadas en el periodo desde tu matrícula.</td></tr>
            </tbody>
        </table>
    </div>
    <p class="rounded-interna bg-lienzo py-2 text-center max-sm:hidden text-[12.5px] font-semibold tracking-[0.04em] text-secundario uppercase">Reporte del consolidado de asistencias a clases</p>

    @foreach ($reportes->datos->matriculas as $matricula)
        @php
            $grupo = $reportes->datos->grupos[$matricula->grupo_id];
            $asistencia = $reportes->asistencias[$matricula->id];
            $semanas = collect($asistencia->sesiones)->groupBy('semana');
            $lectivas = count($asistencia->sesiones);
            $porcentaje = fn (?int $valor): string => $valor === null ? '—' : $valor.' %';
        @endphp
        <section wire:key="asistencia-{{ $matricula->id }}" aria-label="Asistencia de {{ $grupo->codigo }}" class="flex flex-col gap-2">
            <h3 class="text-[14.5px] font-semibold">{{ mb_strtoupper("{$grupo->idioma} · Ciclo {$grupo->cicloNumero}") }} <span class="font-normal text-apagado">— {{ $grupo->codigo }}</span></h3>
            @if ($lectivas === 0)
                <p class="text-[13.5px] text-secundario">El grupo aún no tiene clases programadas.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="tabla-sesiones text-center">
                        <thead>
                            <tr>
                                <th class="text-left">Semanas</th>
                                @foreach ($semanas as $semana => $sesiones)
                                    <th colspan="{{ count($sesiones) }}">{{ $semana }}</th>
                                @endforeach
                                <th colspan="4" class="borde-resumen">Clases efectivas</th>
                                <th colspan="4" class="borde-resumen">Clases lectivas</th>
                            </tr>
                            <tr>
                                <th class="text-left">Sesiones</th>
                                @foreach ($semanas as $sesiones)
                                    @foreach ($sesiones as $sesion)
                                        <th class="font-medium">{{ $loop->iteration }}</th>
                                    @endforeach
                                @endforeach
                                @foreach (['P', '%', 'A', '%', 'P', '%', 'A', '%'] as $columna)
                                    <th @class(['borde-resumen' => in_array($loop->index, [0, 4], true)])>{{ $columna }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="text-left">Asistencias</td>
                                @foreach ($asistencia->sesiones as $sesion)
                                    <td title="{{ $sesion->fecha->format('d/m/Y') }} · {{ $sesion->estado->etiqueta() }}"><x-matricula::marca-de-sesion :estado="$sesion->estado" /></td>
                                @endforeach
                                <td class="borde-resumen">{{ $asistencia->presentes }}</td>
                                <td>{{ $porcentaje($asistencia->porcentajeSobreDictadas()) }}</td>
                                <td>{{ $asistencia->faltas }}</td>
                                <td>{{ $porcentaje($asistencia->porcentajeDeFaltas($asistencia->dictadas)) }}</td>
                                <td class="borde-resumen">{{ $asistencia->presentes }}</td>
                                <td>{{ $porcentaje($asistencia->porcentajeDePresentes($lectivas)) }}</td>
                                <td>{{ $asistencia->faltas }}</td>
                                <td>{{ $porcentaje($asistencia->porcentajeDeFaltas($lectivas)) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endforeach
</x-portal.tarjeta>
