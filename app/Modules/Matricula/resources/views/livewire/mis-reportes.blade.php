@use('App\Modules\Certificacion\Enums\EstadoFinal')
@use('App\Modules\Docencia\Enums\EstadoAsistencia')
@use('App\Modules\Matricula\Livewire\MisReportes')
@use('Illuminate\Support\Str')
@php
    $colorDelEstado = fn (?EstadoFinal $estado): string => match ($estado) {
        EstadoFinal::Aprobado => 'success',
        EstadoFinal::Desaprobado => 'danger',
        EstadoFinal::Nsp => 'gray',
        null => 'warning',
    };
@endphp
<div>
@if ($pestana === 'todos')
<x-portal.perfil-del-estudiante :ficha="$ficha" :es-docente="$esDocente" :datos-en-movil="false">
    <x-slot:acciones>
        <x-portal.boton :href="route('estudiante.perfil.datos')" variante="secundario" tamano="compacto" wire:navigate>Editar perfil</x-portal.boton>
    </x-slot:acciones>

    <section aria-labelledby="titulo-reportes" class="flex flex-col gap-5 rounded-interna sm:border sm:border-borde-interno sm:p-6">
        <h2 id="titulo-reportes" class="text-[15.5px] font-semibold">Reportes</h2>
        <div class="flex flex-col gap-2 rounded-interna bg-lienzo px-4 py-3.5 text-[13.5px] text-secundario max-sm:hidden">
            <p>Aquí encuentras todos tus reportes académicos y otros. Selecciona el periodo y elige el reporte que necesites; los PDF se abren en una pestaña nueva.</p>
            <p>El récord de notas y el historial de matrículas reúnen todos tus periodos, sin importar el periodo elegido.</p>
        </div>
        @if ($periodos === [])
            <p class="text-secundario">Aún no tienes reportes. Aparecen cuando te matriculas en un periodo.</p>
        @else
            <div class="sm:max-w-[260px]">
                <x-portal.seleccion nombre="periodo" etiqueta="Periodo" :opciones="$periodos" vivo />
            </div>
        @endif
        <div class="grid gap-x-8 gap-y-7 pt-1 md:grid-cols-2 2xl:grid-cols-3">
            @foreach ($columnas as $titulo => $accesos)
                <section aria-label="{{ $titulo }}" class="flex flex-col gap-3">
                    <h3 class="text-[12px] font-semibold tracking-[0.1em] text-apagado uppercase">{{ $titulo }}</h3>
                    <ul class="flex flex-col gap-3">
                        @foreach ($accesos as $acceso)
                            <x-portal.acceso-documento :titulo="$acceso['titulo']" :detalle="$acceso['detalle']" :href="$acceso['href']" :motivo="$acceso['motivo']" :color="$acceso['color']" :icono="$acceso['icono']" :pdf="$acceso['pdf']" />
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>
    </section>

    <div class="grid gap-3.5 md:grid-cols-2">
        @foreach ([['Perfil', 'Estudiante', 'Tus datos, tu matrícula del periodo y tus documentos a la mano.', 'Ir a mi perfil', 'estudiante.inicio', 'heroicon-o-user-circle'], ['Editar datos', 'Estudiante', 'Cambia tu celular, tu dirección, tu fotografía y tu contraseña.', 'Modificar datos', 'estudiante.perfil.datos', 'heroicon-o-pencil-square']] as [$titulo, $antetitulo, $texto, $accion, $ruta, $icono])
            <section class="flex flex-col items-center gap-3 rounded-interna border border-borde-interno px-5 py-7 text-center">
                <x-dynamic-component :component="$icono" aria-hidden="true" class="size-14 text-piedra-300" />
                <div class="flex flex-col">
                    <h2 class="text-[17px] font-semibold">{{ $titulo }}</h2>
                    <span class="text-[13px] text-apagado">{{ $antetitulo }}</span>
                </div>
                <p class="text-[13.5px] text-secundario">{{ $texto }}</p>
                <x-portal.boton :href="route($ruta)" tamano="compacto" wire:navigate>{{ $accion }}</x-portal.boton>
            </section>
        @endforeach
    </div>
</x-portal.perfil-del-estudiante>
@else
<div class="flex flex-col gap-2 sm:gap-3.5">
    <x-portal.encabezado :titulo="MisReportes::PESTANAS[$pestana]">
        <a href="{{ route('estudiante.reportes', ['periodo' => $periodo]) }}" wire:navigate class="enlace inline-flex items-center gap-1"><x-heroicon-o-arrow-left aria-hidden="true" class="size-4" />Todos los reportes</a>
        @if ($periodos !== [])
            <x-slot:acciones>
                <x-portal.seleccion nombre="periodo" etiqueta="Periodo" :opciones="$periodos" vivo class="min-w-[220px]" />
            </x-slot:acciones>
        @endif
    </x-portal.encabezado>

    <div class="grid items-start gap-2 sm:gap-3.5 lg:grid-cols-[minmax(0,1fr)_300px]">
        <div class="flex min-w-0 flex-col gap-2 sm:gap-3.5">
            <div id="panel-reportes" class="flex flex-col gap-2 sm:gap-3.5">
                @if ($pestana === 'aprobado')
                    @forelse ($records as $record)
                        <x-portal.tarjeta wire:key="aprobado-{{ Str::slug($record->idioma) }}">
                            <header class="flex flex-wrap items-center justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <x-ciln.hoja-bandera :idioma="$record->idioma" size="34" rot="-8" />
                                    <div class="flex flex-col leading-tight">
                                        <h2 class="text-[19px] font-semibold">{{ $record->idioma }}</h2>
                                        <span class="text-secundario">Promedio de ciclos aprobados: <strong class="text-tinta">{{ $record->promedio ?? '—' }}</strong></span>
                                    </div>
                                </div>
                            </header>
                            <ul role="list" class="flex flex-col">
                                @foreach ($record->ciclos as $ciclo)
                                    @php($nota = $ciclo->resultado)
                                    <x-portal.fila wire:key="ciclo-{{ $nota->cicloNumero }}" :titulo="'Ciclo '.$nota->cicloNumero.' · '.$nota->cicloNombre" :detalle="$nota->nivel->etiqueta().' · '.($nota->periodo ?? 'Aprobado por '.mb_strtolower($nota->forma->etiqueta())).($ciclo->veces > 1 ? ' · llevado '.$ciclo->veces.' veces' : '')">
                                        <x-slot:fin>
                                            <span class="font-semibold">{{ $nota->promedio ?? '—' }}</span>
                                            <x-portal.insignia :color="$colorDelEstado($nota->estadoFinal)">{{ $nota->estadoFinal->etiqueta() }}</x-portal.insignia>
                                        </x-slot:fin>
                                    </x-portal.fila>
                                @endforeach
                            </ul>
                            @foreach ($record->faltantes as $nivel)
                                <p class="text-secundario">{{ $nivel->descripcion() }}</p>
                            @endforeach
                        </x-portal.tarjeta>
                    @empty
                        <x-portal.tarjeta>
                            <x-portal.vacio titulo="Aún no apruebas ningún ciclo." icono="heroicon-o-academic-cap">Aquí verás cada ciclo cuando su acta final se cierre.</x-portal.vacio>
                        </x-portal.tarjeta>
                    @endforelse
                    @if ($records !== [])
                        <p class="px-1 text-[13px] text-terciario">Informativo, sin valor oficial; para trámites solicita la constancia de notas.</p>
                    @endif
                @elseif ($reportes === null)
                    <x-portal.tarjeta>
                        <x-portal.vacio titulo="Aún no tienes reportes." icono="heroicon-o-document-chart-bar">Aparecen cuando te matriculas en un periodo.</x-portal.vacio>
                    </x-portal.tarjeta>
                @elseif ($pestana === 'horario')
                    <x-portal.hoja titulo="Horario personalizado" :periodo="$reportes->periodo">
                        <x-slot:acciones>
                            <x-portal.boton variante="secundario" :href="route('estudiante.reportes.horario', $reportes->periodoId)" target="_blank" rel="noopener" tamano="compacto">PDF<span class="sr-only"> del horario del periodo {{ $reportes->periodo }}</span></x-portal.boton>
                            <x-portal.boton variante="secundario" :href="route('estudiante.reportes.horario.imprimir', $reportes->periodoId)" target="_blank" rel="noopener" tamano="compacto">Imprimir<span class="sr-only"> el horario del periodo {{ $reportes->periodo }}</span></x-portal.boton>
                        </x-slot:acciones>

                        @if ($reportes->horario->grupos === [])
                            <p class="text-secundario">No tiene clases programadas en este periodo.</p>
                        @else
                            @include('matricula::documentos.horario', ['horario' => $reportes->horario, 'pdf' => false])
                        @endif
                    </x-portal.hoja>
                @elseif ($pestana === 'asistencia')
                    @include('matricula::livewire.partes.asistencia-por-sesiones')
                @else
                    @foreach ($reportes->datos->matriculas as $matricula)
                        @php($grupo = $reportes->datos->grupos[$matricula->grupo_id])
                        @php($avance = $reportes->avances[$matricula->id])
                        <x-portal.tarjeta wire:key="avance-{{ $matricula->id }}">
                            <header class="flex flex-wrap items-center justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <x-ciln.hoja-bandera :idioma="$grupo->idioma" size="34" rot="-8" />
                                    <div class="flex flex-col leading-tight">
                                        <h2 class="text-[19px] font-semibold">{{ $grupo->idioma }} · {{ $grupo->etiquetaDeCiclos() }}</h2>
                                        <span class="text-secundario">{{ $grupo->codigo }} · Prof. {{ $reportes->datos->docentes[$matricula->grupo_id] ?? 'por asignar' }}</span>
                                    </div>
                                </div>
                                <x-portal.insignia :color="$colorDelEstado($avance->estadoFinal)">{{ $avance->estadoFinal?->etiqueta() ?? 'Acta abierta' }}</x-portal.insignia>
                            </header>

                            <section aria-label="Notas de {{ $grupo->codigo }}" class="flex flex-col gap-3">
                                @if (! $avance->disponible)
                                    <p class="text-secundario">{{ $avance->aviso }}</p>
                                @else
                                    <div class="overflow-x-auto">
                                        <table class="tabla-sesiones">
                                            <thead>
                                                <tr><th class="w-12">N.º</th><th class="w-24 text-left">Criterio</th><th class="text-left">Descripción</th><th class="w-24 text-right">Nota</th></tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($avance->componentes as $componente)
                                                    <tr wire:key="componente-{{ $matricula->id }}-{{ $componente->codigo }}">
                                                        <td class="text-center">{{ $loop->iteration }}</td>
                                                        <td>{{ mb_strtoupper($componente->codigo) }}</td>
                                                        <td>{{ $componente->nombre }}</td>
                                                        <td class="text-right font-semibold tabular-nums">{{ $componente->nota ?? '—' }}</td>
                                                    </tr>
                                                @endforeach
                                                @foreach ($avance->calculadas as $calculada)
                                                    <tr wire:key="calculada-{{ $matricula->id }}-{{ $calculada->codigo }}" class="bg-lienzo">
                                                        <td></td>
                                                        <td>{{ mb_strtoupper($calculada->codigo) }}</td>
                                                        <td class="font-semibold">{{ $calculada->nombre }}</td>
                                                        <td class="text-right font-semibold tabular-nums">{{ $calculada->nota ?? '—' }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                            <tfoot>
                                                <tr>
                                                    <td colspan="3" class="text-right font-semibold">{{ $avance->actaCerrada ? 'Promedio final' : 'Promedio parcial' }}</td>
                                                    <td class="text-right text-[16px] font-bold tabular-nums">{{ $avance->promedio ?? '—' }}</td>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                @endif
                            </section>
                        </x-portal.tarjeta>
                    @endforeach
                @endif
            </div>
        </div>

        @if ($reportes !== null || $records !== [])
            <x-portal.tarjeta titulo="Descargar en PDF" class="lg:sticky lg:top-4">
                <ul role="list" class="-mt-1 flex flex-col">
                    @if ($reportes !== null)
                        <x-matricula::reportes.descarga :href="route('estudiante.reportes.boleta', $reportes->periodoId)" titulo="Boleta de notas" detalle="Todos tus cursos del periodo" :descripcion="'de la boleta de notas del periodo '.$reportes->periodo" />
                        @foreach ($reportes->datos->matriculas as $matricula)
                            @php($grupo = $reportes->datos->grupos[$matricula->grupo_id])
                            <x-matricula::reportes.descarga wire:key="descarga-avance-{{ $matricula->id }}" :href="route('estudiante.reportes.avance', $matricula)" titulo="Avance de notas" :detalle="$grupo->idioma.' '.$grupo->cicloNumero.' · por componente'" :descripcion="'del avance de notas del grupo '.$grupo->codigo" />
                            <x-matricula::reportes.descarga wire:key="descarga-asistencia-{{ $matricula->id }}" :href="route('estudiante.reportes.asistencia', $matricula)" titulo="Asistencia" :detalle="$grupo->idioma.' '.$grupo->cicloNumero.' · clase por clase'" :descripcion="'de la asistencia del grupo '.$grupo->codigo" />
                        @endforeach
                        <x-matricula::reportes.descarga :href="route('estudiante.reportes.horario', $reportes->periodoId)" titulo="Horario" detalle="Tu semana del periodo" :descripcion="'del horario del periodo '.$reportes->periodo" />
                        <li class="-mt-2 pb-3 text-[13px]">
                            <a href="{{ route('estudiante.reportes.horario.imprimir', $reportes->periodoId) }}" target="_blank" rel="noopener" class="enlace">Versión para imprimir<span class="sr-only"> del horario del periodo {{ $reportes->periodo }}</span></a>
                        </li>
                    @endif
                    @foreach ($records as $record)
                        <x-matricula::reportes.descarga wire:key="descarga-record-{{ Str::slug($record->idioma) }}" :href="route('estudiante.reportes.record', Str::slug($record->idioma))" :titulo="'Récord de '.$record->idioma" detalle="Todos los ciclos" :descripcion="'del récord de '.$record->idioma" />
                    @endforeach
                    @if ($records !== [])
                        <x-matricula::reportes.descarga :href="route('estudiante.reportes.record')" titulo="Récord completo" detalle="Todos tus idiomas" descripcion="del récord de todos los idiomas" />
                    @endif
                </ul>
            </x-portal.tarjeta>
        @endif
    </div>
</div>
@endif
</div>
