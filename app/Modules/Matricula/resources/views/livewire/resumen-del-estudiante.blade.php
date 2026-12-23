@use('App\Shared\Support\RotuloDeGrupo')
@use('App\Modules\Matricula\Enums\EstadoMatricula')
@use('App\Modules\Matricula\Enums\PasoDelEstudiante')
@php
    $grupo = $avance->grupoActual;
    $hoy = \Carbon\CarbonImmutable::now('America/Lima');
    $lunes = $hoy->startOfWeek();
    $dias = array_filter($avance->horario, fn (array $clases, int $dia): bool => $dia < 7 || $clases !== [] || isset($plazos[$dia]), ARRAY_FILTER_USE_BOTH);
@endphp
<x-portal.perfil-del-estudiante :ficha="$ficha" :es-docente="$esDocente">
    <x-slot:acciones>
        <x-portal.boton :href="route('estudiante.reportes')" variante="secundario" tamano="compacto" wire:navigate>Resumen académico</x-portal.boton>
        <x-portal.boton :href="route('estudiante.perfil.datos')" variante="secundario" tamano="compacto" wire:navigate>Editar perfil</x-portal.boton>
    </x-slot:acciones>

    <section aria-labelledby="titulo-matricula" class="flex flex-col gap-4 rounded-interna border border-borde-interno p-4 sm:p-6">
        <header class="flex flex-col items-center gap-2 text-center">
            <span class="text-[12.5px] font-semibold tracking-[0.12em] text-apagado uppercase">Matrícula{{ $grupo ? " · Periodo {$grupo->periodo}" : '' }}</span>
            @if ($avance->paso === PasoDelEstudiante::Matriculado)
                <h2 id="titulo-matricula" class="text-[clamp(19px,1.9vw,24px)] leading-tight font-semibold text-positivo">Tu matrícula ya ha sido validada, todo está en orden.</h2>
            @elseif ($avance->paso === PasoDelEstudiante::PagoValidado)
                <h2 id="titulo-matricula" class="text-[clamp(19px,1.9vw,24px)] leading-tight font-semibold text-enlace">Tu pago está validado: ya puedes elegir tu grupo.</h2>
            @elseif (! $soloDocente)
                <h2 id="titulo-matricula" class="text-[clamp(19px,1.9vw,24px)] leading-tight font-semibold text-peligro">Aún no tienes una matrícula activa.</h2>
            @else
                <h2 id="titulo-matricula" class="sr-only">Matrícula</h2>
            @endif
        </header>

        @if ($avance->paso === PasoDelEstudiante::Matriculado && $avance->matriculaActual !== null)
            <div class="flex flex-col gap-1">
                <p class="font-semibold">Estás matriculado en {{ $grupo?->idioma }} · {{ $grupo?->etiquetaDeCiclos() }} ({{ $grupo?->nivel }}), {{ RotuloDeGrupo::de((string) $grupo?->codigo) }}.</p>
                <p class="text-[13.5px] text-secundario">Recuerda imprimir tu ficha de matrícula y conservar una copia en un lugar seguro.</p>
            </div>
            <div class="grid gap-2 border-b border-separador pb-4 sm:grid-cols-2">
                <x-portal.boton :href="route('estudiante.matriculas.ficha', $avance->matriculaActual)" variante="secundario" tamano="compacto" target="_blank" rel="noopener" class="sm:justify-self-center">Ver ficha de matrícula</x-portal.boton>
                <x-portal.boton :href="route('estudiante.pagos')" variante="secundario" tamano="compacto" class="sm:justify-self-center" wire:navigate>Ver recibos registrados</x-portal.boton>
            </div>
        @endif


        @if ($tareas !== [])
            <h3 class="text-[12.5px] font-semibold tracking-[0.12em] text-enlace uppercase">Te toca a ti</h3>
        @endif
        @foreach ($tareas as $tarea)
            <div class="flex flex-col gap-3 rounded-interna bg-azul-fondo px-4 py-3.5 sm:flex-row sm:items-center">
                <span class="flex flex-1 flex-col text-azul-texto">
                    <span class="font-semibold">{{ $tarea->titulo }}</span>
                    <span class="text-[14px]">{{ $tarea->detalle }}</span>
                </span>
                <x-portal.boton :href="route($tarea->ruta)" tamano="compacto" class="self-start sm:self-center">{{ $tarea->accion }}</x-portal.boton>
            </div>
        @endforeach

        @if ($esperas !== [])
            <h3 class="text-[12.5px] font-semibold tracking-[0.12em] text-apagado uppercase">Le toca al CILN</h3>
        @endif
        @foreach ($esperas as $espera)
            <div class="flex flex-col gap-3 rounded-interna bg-ambar-fondo px-4 py-3.5 sm:flex-row sm:items-center">
                <span class="flex flex-1 flex-col text-ambar-texto">
                    <span class="font-semibold">{{ $espera->titulo }}</span>
                    <span class="text-[14px]">{{ $espera->detalle }}</span>
                </span>
                <span class="flex items-center gap-3 self-start sm:self-center">
                    <x-portal.insignia color="warning">{{ $espera->estado }}</x-portal.insignia>
                    <a href="{{ route($espera->ruta) }}" class="enlace">{{ $espera->accion }}</a>
                </span>
            </div>
        @endforeach

        @unless ($soloDocente)
            <div class="flex flex-col gap-2 rounded-interna bg-azul-fondo px-4 py-3.5 text-[14px] text-azul-texto">
                <h3 class="font-semibold">Tus pagos</h3>
                <dl class="flex flex-wrap gap-x-6 gap-y-1">
                    @foreach ([['Por validar', $avance->pagos->porValidar], ['Validados', $avance->pagos->validados], ['Para matrícula', $avance->pagosParaMatricula]] as [$etiqueta, $cantidad])
                        <div class="flex items-baseline gap-1.5"><dt>{{ $etiqueta }}</dt><dd class="text-[17px] font-semibold">{{ $cantidad }}</dd></div>
                    @endforeach
                </dl>
                @if ($avance->pagos->montoDeMatricula !== null)
                    <p>Matrícula: S/ {{ $avance->pagos->montoDeMatricula }} según tu vínculo.</p>
                @endif
            </div>
        @endunless

        @if ($avance->paso === PasoDelEstudiante::Matriculado && $grupo !== null)
            <p class="rounded-interna bg-verde-fondo px-4 py-3.5 text-[14px] text-verde-texto">Tu matrícula fue validada por el <strong>CENTRO DE IDIOMAS Y LENGUAS NATIVAS</strong> para el periodo <strong>{{ $grupo->periodo }}</strong>, con {{ $grupo->idioma }} · {{ $grupo->etiquetaDeCiclos() }}.</p>
        @endif
    </section>

    @unless ($soloDocente)
        <section aria-labelledby="titulo-idiomas" class="flex flex-col gap-4 rounded-interna border border-borde-interno p-4 sm:p-6">
            <h2 id="titulo-idiomas" class="text-[15.5px] font-semibold">Mis idiomas</h2>
            @if ($avance->idiomas === [])
                <x-portal.vacio titulo="Aún no estudias ningún idioma en el CILN." icono="heroicon-o-language">Tu avance por ciclos aparecerá aquí después de tu primera matrícula.</x-portal.vacio>
            @else
                <ul class="flex flex-col gap-4">
                    @foreach ($avance->idiomas as $idioma)
                        <li class="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-4">
                            <x-ciln.hoja-bandera :idioma="$idioma->idioma" size="34" rot="-8" />
                            <span class="flex min-w-0 flex-1 flex-col gap-1">
                                <span class="grid grid-cols-12 gap-[3px]" role="img" aria-label="{{ $idioma->idioma }}: ciclo {{ $idioma->ciclo }} de 12">
                                    @for ($ciclo = 1; $ciclo <= 12; $ciclo++)
                                        <span @class(['h-3 rounded', 'bg-acento' => $ciclo < $idioma->ciclo || ($ciclo === $idioma->ciclo && $idioma->terminado), 'bg-acento/40' => $ciclo === $idioma->ciclo && $idioma->estado === EstadoMatricula::Activa && ! $idioma->terminado, 'bg-gris-fondo' => $ciclo > $idioma->ciclo || ($ciclo === $idioma->ciclo && $idioma->estado !== EstadoMatricula::Activa)])></span>
                                    @endfor
                                </span>
                                <span class="flex justify-between text-[12px] text-apagado"><span>Básico</span><span>Intermedio</span><span>Avanzado</span></span>
                            </span>
                            <span class="text-[14px] text-secundario sm:w-[200px] sm:text-right">{{ match (true) { $idioma->terminado => "Terminó el ciclo {$idioma->ciclo} en {$idioma->periodo}", $idioma->estado === EstadoMatricula::Activa => "Cursando el ciclo {$idioma->ciclo}", default => "Retirada del ciclo {$idioma->ciclo} en {$idioma->periodo}" } }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section aria-labelledby="titulo-semana" class="flex flex-col gap-4 rounded-interna border border-borde-interno p-4 sm:p-6">
            <header class="flex flex-wrap items-baseline justify-between gap-2">
                <h2 id="titulo-semana" class="text-[15.5px] font-semibold">Esta semana</h2>
                <a href="{{ route('estudiante.reportes', ['ver' => 'horario']) }}" wire:navigate class="enlace text-[14px]">Ver horario completo</a>
            </header>
            @if ($grupo === null)
                <x-portal.vacio titulo="Aún no tienes clases." icono="heroicon-o-calendar-days">Cuando te matricules, aquí verás tus clases de cada día.</x-portal.vacio>
                @if ($plazos !== [])
                    <ul class="flex flex-col gap-1">
                        @foreach ($plazos as $dia => $avisos)
                            <x-matricula::dia-de-la-semana :dia="$dia" :numero="$lunes->addDays($dia - 1)->day" :avisos="$avisos" class="bg-lienzo" />
                        @endforeach
                    </ul>
                @endif
            @else
                <ul class="flex flex-col gap-1">
                    @foreach ($dias as $dia => $clases)
                        <x-matricula::dia-de-la-semana :dia="$dia" :numero="$lunes->addDays($dia - 1)->day" :clases="$clases" :avisos="$plazos[$dia] ?? []" :class="$dia === $hoy->dayOfWeekIso ? 'bg-acento-claro' : ''" />
                    @endforeach
                </ul>
            @endif
        </section>

        <x-slot:aside>
            <section aria-labelledby="titulo-documentos" class="flex flex-col gap-3">
                <h2 id="titulo-documentos" class="text-[15.5px] font-semibold">Documentos</h2>
                @if ($documentos === [])
                    <p class="text-[14px] text-secundario">Tus documentos aparecerán cuando te matricules.</p>
                @else
                    <ul class="flex flex-col gap-2.5">
                        @foreach ($documentos as $documento)
                            <x-portal.acceso-documento :titulo="$documento['titulo']" :detalle="$documento['detalle']" :href="$documento['href']" :color="$documento['color']" :icono="$documento['icono']" pdf />
                        @endforeach
                    </ul>
                @endif
            </section>

            <section aria-labelledby="titulo-enlaces" class="flex flex-col gap-3">
                <h2 id="titulo-enlaces" class="text-[15.5px] font-semibold">Enlaces rápidos</h2>
                <ul class="flex flex-col gap-2 text-[14px]">
                    <x-portal.enlace-rapido :href="route('estudiante.tramites')" color="verde">Trámites</x-portal.enlace-rapido>
                    <x-portal.enlace-rapido :href="route('estudiante.pagos')" color="celeste">Registro de pagos</x-portal.enlace-rapido>
                    <x-portal.enlace-rapido :href="route('verificacion.documento')" color="lila" nueva-pestana>Verificar un documento</x-portal.enlace-rapido>
                    <x-portal.enlace-rapido :href="route('portada')" color="ambar" nueva-pestana>Web del CILN</x-portal.enlace-rapido>
                </ul>
            </section>
        </x-slot:aside>
    @endunless
</x-portal.perfil-del-estudiante>
