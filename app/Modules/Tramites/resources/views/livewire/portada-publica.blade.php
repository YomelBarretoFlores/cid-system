@php
    use App\Modules\Tramites\Enums\SeccionDePortada;
    use App\Modules\Tramites\Support\InformacionDelCentro;
    use App\Modules\Tramites\Support\SeccionesVisibles;
    use App\Shared\Ui\Formato;
    use Illuminate\Support\Arr;

    $primerIdioma = collect($idiomas)->firstWhere('grupos', '>', 0)['nombre'] ?? ($idiomas[0]['nombre'] ?? '');
    $nombresDeIdiomas = array_column($idiomas ?: InformacionDelCentro::IDIOMAS, 'nombre');
    $etiquetasDeModalidad = array_column($modalidades, 'nombre');
    $conteos = collect($grupos)->groupBy('idioma')->map(fn ($deIdioma) => $deIdioma->countBy('modalidad')->put('Todas', $deIdioma->count()));
    $vacantes = fn ($grupo) => match (true) {
        ! $grupo->abierto => [$oferta->matriculaAbierta ? 'Matrícula por abrir' : 'Matrícula desde el '.Formato::diaYMes($oferta->matriculaInicio), 'text-marino-900/80'],
        $grupo->vacantes === 0 => ['Sin vacantes', 'text-marino-900/80'],
        default => [$grupo->vacantes.($grupo->vacantes === 1 ? ' vacante' : ' vacantes'), $grupo->vacantes <= $umbralDePocasVacantes ? 'text-ambar-texto' : 'text-verde-texto'],
    };
    $ciclosDe = fn (int $ciclos): string => match ($ciclos) {
        0 => 'Informes en la oficina',
        1 => '1 (I)',
        default => $ciclos.' (I a '.Formato::romano($ciclos).')',
    };
    $visibles = new SeccionesVisibles($apartados, $fechas !== []);
    $visible = $visibles->visible(...);
    $avisos = $oferta === null ? [] : [
        $oferta->matriculaAbierta
            ? 'Matrícula '.$oferta->periodo.' abierta hasta el '.Formato::diaDeMes($oferta->matriculaFin)
            : 'Matrícula '.$oferta->periodo.' desde el '.Formato::diaDeMes($oferta->matriculaInicio),
        'Inicio de clases: '.Formato::diaDeMes($oferta->clasesInicio),
    ];
    $hayProgramas = $visible('programas') && $vinculos === [];
    $accesos = array_filter([
        ['#requisitos', 'Matricularme', 'Pasos para inscribirse', $visible('requisitos')],
        ['#oferta', 'Ver horarios', 'Cursos por idioma y nivel', $visible('oferta')],
        ['#costos', 'Consultar costos', 'Matrícula, pensión y tasas', $visible('costos')],
        ['#tramites', 'Hacer un trámite', 'Constancias, certificados y exámenes', $visible('tramites')],
        [asset(InformacionDelCentro::FUT), 'Descargar el FUT', 'Formato de solicitud en PDF', $visible('tramites')],
        [route('verificacion.documento'), 'Verificar', 'Constancias y certificados', true],
    ], fn (array $acceso): bool => $acceso[3]);
    $contenedor = 'mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8';
    $seccion = 'scroll-mt-32 py-14 sm:py-20';
    $nota = 'text-[16px] leading-relaxed text-pretty text-marino-900/80';
    // The default title speaks of fees by link, which the published list does not split.
    $tituloDeCostos = $vinculos === [] && $apartados['costos']['titulo'] === SeccionDePortada::Costos->porDefecto()['titulo'] ? 'Costos y tarifas' : $apartados['costos']['titulo'];
    $introduccionDeCostos = $vinculos === [] && $apartados['costos']['introduccion'] === SeccionDePortada::Costos->porDefecto()['introduccion'] ? InformacionDelCentro::LUGAR_DE_PAGO.' Luego registre su recibo en el portal y preséntelo en la oficina del Centro de Idiomas.' : $apartados['costos']['introduccion'];
    $tituloDeOferta = $grupos === [] && $apartados['oferta']['titulo'] === SeccionDePortada::Oferta->porDefecto()['titulo'] ? 'Horarios de los cursos' : $apartados['oferta']['titulo'];
    $numero = fn (int $indice): string => str_pad((string) ($indice + 1), 2, '0', STR_PAD_LEFT);
@endphp
<div x-data="{ idioma: @js($primerIdioma), modalidad: 'Todas', conteos: @js($conteos) }" class="tema-publico min-h-screen overflow-x-clip bg-white text-marino-900">
    <x-publico.cabecera :secciones="$visibles->enlacesDeCabecera()" />

    <main id="contenido" x-data="revelarCiln">
        <section id="inicio" class="sobre-oscuro bg-marino-900 text-white">
            <div class="grid grid-cols-[minmax(0,1fr)] lg:grid-cols-2">
                <div class="flex lg:justify-end">
                    <div class="flex w-full max-w-[620px] flex-col justify-center gap-6 px-4 py-12 sm:px-6 sm:py-16 lg:min-h-[540px] lg:pr-14 lg:pl-8">
                        <p class="text-[15px] font-medium text-dorado-500">{{ $institucion['universidad'] }} · {{ $institucion['ciudad'] }}</p>
                        <h1 class="font-display text-[clamp(34px,4vw,54px)] leading-[1.08] font-bold tracking-[-0.02em] text-balance">{{ $institucion['centro'] }}</h1>
                        <p class="max-w-[48ch] text-[17px] leading-relaxed text-pretty text-white/90">
                            {{ $nombresDeIdiomas === [] ? 'Idiomas extranjeros y lenguas originarias' : Arr::join($nombresDeIdiomas, ', ', ' y ') }} {{ $portada['subtitulo'] }}
                        </p>
                        @if ($avisos !== [])
                            <ul class="flex flex-col gap-1 border-l-4 border-dorado-500 pl-4 text-[16px] font-medium">
                                @foreach ($avisos as $aviso)
                                    <li>{{ $aviso }}</li>
                                @endforeach
                            </ul>
                        @endif
                        <div class="flex flex-wrap gap-3">
                            @if ($visible('oferta'))
                                <x-publico.boton variante="dorado" tamano="grande" href="#oferta">{{ $portada['botonPrincipal'] }}</x-publico.boton>
                            @endif
                            <x-publico.boton variante="contorno" tamano="grande" :href="route('estudiante.registro')">{{ $portada['botonSecundario'] }}</x-publico.boton>
                        </div>
                        <x-publico.editar :atajo="$atajos['inicio'] ?? null" claro />
                    </div>
                </div>
                <div class="relative min-h-[260px] overflow-hidden sm:min-h-[380px]">
                    <img src="{{ $portada['foto'] }}" alt="" width="1703" height="1140" fetchpriority="high" class="foto-portada absolute inset-0 size-full object-cover object-[60%_60%]">
                </div>
            </div>
            <div aria-hidden="true" class="greca text-dorado-500"></div>
        </section>

        <nav aria-label="Accesos rápidos" class="border-b border-marino-900/15 bg-white">
            <ul class="{{ $contenedor }} grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-6">
                @foreach ($accesos as [$destino, $titulo, $detalle])
                    <li class="flex border-marino-900/12 max-xl:border-b xl:not-first:border-l">
                        <a href="{{ $destino }}" @if (str_ends_with($destino, '.pdf')) download @endif class="group flex w-full flex-col gap-1 px-3 py-5 transition-colors duration-200 hover:bg-celeste-50 sm:px-4">
                            <span class="font-display text-[16px] font-bold text-real-600 group-hover:text-marino-900 group-hover:underline group-hover:underline-offset-4">{{ $titulo }}</span>
                            <span class="text-[14px] text-pretty text-plomo">{{ $detalle }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>

        @if ($hayProgramas)
        <section id="programas" aria-labelledby="titulo-programas" class="{{ $seccion }} bg-papel">
            <div class="{{ $contenedor }} flex flex-col gap-10">
                <div data-revelar class="flex flex-col gap-4">
                    <x-publico.titulo id="titulo-programas" :editar="$atajos['programas'] ?? null" :etiqueta="$apartados['programas']['etiqueta']">{{ $apartados['programas']['titulo'] }}</x-publico.titulo>
                    @if ($apartados['programas']['introduccion'])
                        <p class="max-w-[620px] {{ $nota }}">{{ $apartados['programas']['introduccion'] }}</p>
                    @endif
                </div>
                @include('tramites::portada.programas')
            </div>
        </section>
        @endif

        @if ($visible('idiomas'))
        <section id="idiomas" aria-labelledby="titulo-idiomas" class="scroll-mt-32 border-t border-marino-900/12">
            <div class="{{ $contenedor }} grid grid-cols-[minmax(0,1fr)] lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)]">
                <div class="py-14 lg:border-r lg:border-marino-900/12 lg:py-20 lg:pr-12">
                    <div class="lg:sticky lg:top-40">
                        <figure data-cortina class="aspect-[3/2] overflow-hidden bg-marino-900/5 lg:aspect-[4/5]">
                            <img src="{{ asset('images/portada/idiomas.jpg') }}" alt="Obelisco y pabellón de la ciudad universitaria de la UNASAM, en Huaraz" width="1100" height="1650" loading="lazy" class="size-full object-cover">
                        </figure>
                    </div>
                </div>
                <div class="flex flex-col gap-10 pb-14 lg:py-20 lg:pl-12">
                    <div data-revelar class="flex flex-col gap-5">
                        <x-publico.titulo id="titulo-idiomas" :editar="$atajos['idiomas'] ?? null" :etiqueta="$apartados['idiomas']['etiqueta']">{{ $apartados['idiomas']['titulo'] }}</x-publico.titulo>
                        @if ($apartados['idiomas']['introduccion'])
                            <p class="max-w-[520px] {{ $nota }}">{{ $apartados['idiomas']['introduccion'] }}</p>
                        @endif
                    </div>
                    @if ($idiomas === [])
                        @include('tramites::portada.idiomas')
                    @else
                        <ol class="border-t border-marino-900/15">
                            @foreach ($idiomas as $idioma)
                                <li data-idioma="{{ $idioma['nombre'] }}" class="border-b border-marino-900/15">
                                    <div data-revelar style="--orden: {{ $loop->index % 4 }}" class="grid grid-cols-[2.75rem_minmax(0,1fr)] gap-x-4 py-8 sm:grid-cols-[3.5rem_minmax(0,1fr)]">
                                        <span class="pt-2 font-display text-[15px] font-semibold text-real-600 tabular-nums">{{ $numero($loop->index) }}</span>
                                        <div class="flex flex-col gap-5">
                                            <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-2">
                                                <span class="flex items-center gap-3">
                                                    <x-ciln.hoja-bandera :idioma="$idioma['nombre']" size="30" forma="rect" />
                                                    <span class="font-display text-[28px] leading-tight font-semibold tracking-[-0.02em]">{{ $idioma['nombre'] }}</span>
                                                </span>
                                                @if ($visible('oferta'))
                                                    <a href="#oferta" x-on:click="idioma = @js($idioma['nombre'])" class="group flex items-center gap-2 text-[14.5px] font-semibold text-real-600 hover:text-marino-900">
                                                        <span>{{ $idioma['grupos'] }} {{ $idioma['grupos'] === 1 ? 'grupo' : 'grupos' }} · Ver horarios</span>
                                                        <span aria-hidden="true" class="transition-transform duration-300 group-hover:translate-x-1">→</span>
                                                    </a>
                                                @endif
                                            </div>
                                            <dl class="grid grid-cols-2 gap-x-6 gap-y-4 text-[14.5px] xl:grid-cols-[auto_auto_minmax(0,1fr)_auto]">
                                                <div class="flex flex-col gap-0.5">
                                                    <dt class="text-[13px] text-marino-900/80">Ciclos</dt>
                                                    <dd class="font-semibold">{{ $ciclosDe($idioma['ciclos']) }}</dd>
                                                </div>
                                                @if ($idioma['horas'])
                                                    <div class="flex flex-col gap-0.5">
                                                        <dt class="text-[13px] text-marino-900/80">Horas lectivas por ciclo</dt>
                                                        <dd class="font-semibold tabular-nums">{{ $idioma['horas'][0] === $idioma['horas'][1] ? $idioma['horas'][0] : $idioma['horas'][0].' a '.$idioma['horas'][1] }}</dd>
                                                    </div>
                                                @endif
                                                <div class="flex flex-col gap-0.5">
                                                    <dt class="text-[13px] text-marino-900/80">Modalidades</dt>
                                                    <dd class="font-semibold">{{ $idioma['modalidades'] === [] ? 'Sin grupos en este periodo' : Arr::join($idioma['modalidades'], ', ', ' y ') }}</dd>
                                                </div>
                                                @if ($idioma['matriculaDesde'])
                                                    <div class="flex flex-col gap-0.5">
                                                        <dt class="text-[13px] text-marino-900/80">Matrícula desde</dt>
                                                        <dd class="font-semibold whitespace-nowrap tabular-nums">S/ {{ $idioma['matriculaDesde'] }}</dd>
                                                    </div>
                                                @endif
                                            </dl>
                                        </div>
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </div>
            </div>
        </section>
        @endif

        @if ($visible('oferta'))
        <section id="oferta" aria-labelledby="titulo-oferta" class="{{ $seccion }}">
            <div class="{{ $contenedor }} flex flex-col gap-8">
                <div data-revelar class="flex flex-wrap items-end justify-between gap-6">
                    <x-publico.titulo id="titulo-oferta" :editar="$atajos['oferta'] ?? null" :etiqueta="trim($apartados['oferta']['etiqueta'].' '.$oferta?->periodo)">{{ $tituloDeOferta }}</x-publico.titulo>
                    @if ($grupos !== [] && count($modalidades) > 1)
                        <div role="group" aria-label="Modalidad" class="flex max-w-full flex-wrap border border-marino-900/25">
                            @foreach (['Todas', ...$etiquetasDeModalidad] as $modalidad)
                                <button type="button" x-on:click="modalidad = @js($modalidad)" x-bind:aria-pressed="modalidad === @js($modalidad)" @if ($loop->first) aria-pressed="true" @endif
                                    class="px-4 py-2 text-[14px] font-medium transition-colors duration-200 not-first:border-l not-first:border-marino-900/25 hover:bg-celeste-50 aria-pressed:bg-marino-900 aria-pressed:text-white">{{ $modalidad }}</button>
                            @endforeach
                        </div>
                    @endif
                </div>

                @if ($grupos === [])
                    @include('tramites::portada.horarios')
                @else
                    <div data-revelar class="flex flex-col gap-6">
                        <div role="group" aria-label="Idioma" class="flex gap-1 overflow-x-auto border-b border-marino-900/15">
                            @foreach ($idiomas as $idioma)
                                <button type="button" x-on:click="idioma = @js($idioma['nombre'])" x-bind:aria-pressed="idioma === @js($idioma['nombre'])" @if ($idioma['nombre'] === $primerIdioma) aria-pressed="true" @endif
                                    class="-mb-px flex shrink-0 items-center gap-2 border-b-3 border-transparent px-4 py-2.5 font-medium text-marino-900/80 transition-colors duration-200 hover:text-marino-900 aria-pressed:border-real-600 aria-pressed:text-marino-900">
                                    {{ $idioma['nombre'] }}
                                    <span class="text-[13px] text-marino-900/80">({{ $idioma['grupos'] }})</span>
                                </button>
                            @endforeach
                        </div>

                        <div class="overflow-x-auto">
                            <table class="tabla-publica min-w-[760px]">
                                <caption class="pb-3 text-left text-[14px] text-marino-900/80">
                                    @foreach ($idiomas as $idioma)
                                        <span x-show="idioma === @js($idioma['nombre'])" @if ($idioma['nombre'] !== $primerIdioma) x-cloak @endif>{{ $idioma['nombre'] }}: {{ $idioma['ciclos'] > 0 ? 'ciclos I a '.Formato::romano($idioma['ciclos']) : 'ciclos por publicar' }}.</span>
                                    @endforeach
                                    Vacantes al {{ Formato::diaYMes($ahora) }}, {{ $ahora->format('H:i') }}.
                                </caption>
                                <thead>
                                    <tr>
                                        <th scope="col">Ciclo</th>
                                        <th scope="col">Nivel</th>
                                        <th scope="col">Días</th>
                                        <th scope="col">Hora</th>
                                        <th scope="col">Modalidad</th>
                                        <th scope="col">Inicio</th>
                                        <th scope="col" class="text-right!">Vacantes</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($grupos as $grupo)
                                        @php([$textoVacantes, $colorVacantes] = $vacantes($grupo))
                                        <tr x-show="idioma === @js($grupo->idioma) && (modalidad === 'Todas' || modalidad === @js($grupo->modalidad))" @if ($grupo->idioma !== $primerIdioma) x-cloak @endif
                                            x-transition:enter="transition-opacity duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100">
                                            <td class="font-semibold whitespace-nowrap">{{ $grupo->cicloNumeroHasta === null ? 'Ciclo '.Formato::romano($grupo->cicloNumero) : 'Ciclos '.Formato::romano($grupo->cicloNumero).' y '.Formato::romano($grupo->cicloNumeroHasta) }}</td>
                                            <td>{{ $grupo->nivel }}{{ $grupo->esAcelerado ? ' (acelerado)' : '' }}</td>
                                            @if ($grupo->bloques === [])
                                                <td colspan="2" class="text-marino-900/80">Horario por publicar</td>
                                            @else
                                                <td>
                                                    @foreach ($grupo->bloques as $bloque)
                                                        <span class="block whitespace-nowrap">{{ $bloque['dias'] }}</span>
                                                    @endforeach
                                                </td>
                                                <td class="tabular-nums">
                                                    @foreach ($grupo->bloques as $bloque)
                                                        <span class="block whitespace-nowrap">{{ $bloque['hora'] }}</span>
                                                    @endforeach
                                                </td>
                                            @endif
                                            <td>{{ $grupo->modalidad }}</td>
                                            <td class="whitespace-nowrap">{{ $oferta ? Formato::diaYMes($oferta->clasesInicio) : '' }}</td>
                                            <td class="text-right font-semibold whitespace-nowrap {{ $colorVacantes }}">{{ $textoVacantes }}</td>
                                        </tr>
                                    @endforeach
                                    <tr x-show="! ((conteos[idioma] ?? {})[modalidad] ?? 0)" x-cloak>
                                        <td colspan="7" class="text-marino-900/80">No hay grupos de <span x-text="idioma"></span> en esta modalidad.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>
        </section>
        @endif

        @if ($visible('fechas'))
            <section id="fechas" aria-labelledby="titulo-fechas" class="{{ $seccion }}">
                <div class="{{ $contenedor }} flex flex-col gap-12">
                    <div data-revelar>
                        <x-publico.titulo id="titulo-fechas" :editar="$atajos['fechas'] ?? null" :etiqueta="trim($apartados['fechas']['etiqueta'].' '.$oferta?->periodo)">{{ $apartados['fechas']['titulo'] }}</x-publico.titulo>
                    </div>
                    <ol class="border-t border-marino-900/15">
                        @foreach ($fechas as $fecha)
                            <li data-revelar style="--orden: {{ $loop->index }}" @class([
                                'grid grid-cols-[minmax(0,1fr)] gap-x-10 gap-y-2 border-b border-marino-900/15 py-7 sm:grid-cols-[9rem_minmax(0,16rem)_minmax(0,1fr)] sm:items-baseline',
                                'opacity-60' => $fecha['color'] === 'gray',
                            ])>
                                <span @class([
                                    'flex items-center gap-2 text-[14px] font-semibold',
                                    'text-real-600' => $fecha['color'] === 'warning',
                                    'text-marino-900/80' => $fecha['color'] !== 'warning',
                                ])>
                                    <span aria-hidden="true" @class(['size-2 rounded-full', 'bg-real-600' => $fecha['color'] === 'warning', 'bg-marino-900/25' => $fecha['color'] !== 'warning'])></span>
                                    {{ $fecha['estado'] }}
                                </span>
                                <span class="font-display text-[clamp(24px,2.6vw,32px)] leading-tight font-semibold tracking-[-0.02em] whitespace-nowrap">{{ $fecha['fecha'] }}</span>
                                <span class="text-[16px] text-pretty text-marino-900/80">{{ $fecha['detalle'] }}</span>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </section>
        @endif

        @if ($visible('requisitos'))
        <section id="requisitos" aria-labelledby="titulo-requisitos" class="sobre-oscuro scroll-mt-32 bg-real-600 text-white">
            <div class="{{ $contenedor }}">
                <div class="grid grid-cols-[minmax(0,1fr)] gap-8 border-b border-white/25 pt-14 pb-10 sm:pt-20 lg:grid-cols-[minmax(0,6fr)_minmax(0,6fr)] lg:gap-0">
                    <div data-revelar class="lg:pr-12">
                        <x-publico.titulo id="titulo-requisitos" :editar="$atajos['requisitos'] ?? null" :etiqueta="$apartados['requisitos']['etiqueta']" claro>{{ $apartados['requisitos']['titulo'] }}</x-publico.titulo>
                    </div>
                    <div data-revelar style="--orden: 1" class="flex flex-col items-start gap-6 lg:border-l lg:border-white/25 lg:pl-12">
                        <p class="text-[16px] leading-relaxed text-pretty text-white/90">{{ $apartados['requisitos']['introduccion'] }} {{ count($modalidades) === 1 ? 'Modalidad' : 'Modalidades' }}: {{ Arr::join($etiquetasDeModalidad, ', ', ' y ') }}.</p>
                        <x-publico.boton variante="blanco" :href="route('estudiante.registro')">Crear cuenta</x-publico.boton>
                    </div>
                </div>
                <ol class="grid grid-cols-[minmax(0,1fr)] pt-4 pb-14 sm:-mx-6 sm:grid-cols-2 lg:-mx-8 sm:pb-20 lg:grid-cols-4">
                    @foreach ($pasos as ['titulo' => $paso, 'detalle' => $detalle])
                        <li data-revelar style="--orden: {{ $loop->index }}" @class([
                            'flex flex-col gap-3 border-b border-white/25 py-8 sm:px-6 lg:border-b-0 lg:px-8',
                            'sm:border-l' => $loop->index % 2 === 1,
                            'lg:border-l' => $loop->index > 0,
                        ])>
                            <span class="font-display text-[15px] font-semibold text-celeste-100 tabular-nums">{{ $numero($loop->index) }}</span>
                            <span class="font-display text-[20px] font-semibold tracking-[-0.01em]">{{ $paso }}</span>
                            <span class="text-[14.5px] leading-relaxed text-pretty text-white/85">{{ $detalle }}</span>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>
        @endif

        @if ($visible('clasificacion'))
        <section id="clasificacion" aria-labelledby="titulo-clasificacion" class="scroll-mt-32 border-y border-marino-900/10 bg-papel">
            <div class="grid grid-cols-[minmax(0,1fr)] lg:grid-cols-2">
                <div class="flex justify-end">
                    <div class="flex w-full max-w-[620px] flex-col gap-10 px-4 py-14 sm:px-6 sm:py-20 lg:pr-16 lg:pl-8">
                        <div data-revelar class="flex flex-col gap-5">
                            <x-publico.titulo id="titulo-clasificacion" :editar="$atajos['clasificacion'] ?? null" :etiqueta="$apartados['clasificacion']['etiqueta']">{{ $apartados['clasificacion']['titulo'] }}</x-publico.titulo>
                            @if ($apartados['clasificacion']['introduccion'])
                                <p class="{{ $nota }}">{{ $apartados['clasificacion']['introduccion'] }}</p>
                            @endif
                        </div>
                        <ol class="border-t border-marino-900/15">
                            @foreach ($pasosDeClasificacion as ['titulo' => $paso, 'detalle' => $detalle])
                                <li data-revelar style="--orden: {{ $loop->index }}" class="grid grid-cols-[2.75rem_minmax(0,1fr)] gap-x-3 gap-y-1 border-b border-marino-900/15 py-5">
                                    <span class="row-span-2 pt-0.5 font-display text-[15px] font-semibold text-real-600 tabular-nums">{{ $numero($loop->index) }}</span>
                                    <span class="font-display text-[17px] font-semibold">{{ $paso }}</span>
                                    <span class="text-[14.5px] text-pretty text-marino-900/80">{{ $detalle }}</span>
                                </li>
                            @endforeach
                        </ol>
                        <div data-revelar class="flex flex-col gap-5">
                            @if ($examen['tarifas'] !== [])
                                <table class="tabla-publica">
                                    <caption class="pb-3 text-left font-display text-[19px] font-semibold">Costo del examen</caption>
                                    <thead class="sr-only">
                                        <tr><th scope="col">Vínculo</th><th scope="col">Monto</th></tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($examen['tarifas'] as $tarifa)
                                            <tr>
                                                <td>{{ $tarifa->vinculoEtiqueta }}</td>
                                                <td class="text-right font-semibold whitespace-nowrap tabular-nums">S/ {{ $tarifa->monto }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @endif
                            <p class="text-[15px] text-pretty text-marino-900/80">La solicitud queda vigente por {{ $examen['diasDeVigencia'] }} días desde su registro en el portal.</p>
                            <x-publico.boton :href="route('ingresar')" class="self-start">Solicitar en el portal</x-publico.boton>
                        </div>
                    </div>
                </div>
                <figure data-cortina class="relative min-h-[360px] overflow-hidden bg-marino-900/5 sm:min-h-[460px]">
                    <img src="{{ asset('images/portada/clasificacion.jpg') }}" alt="Ciudad universitaria de la UNASAM, con los cerros de Huaraz al fondo" width="1600" height="804" loading="lazy" class="absolute inset-0 size-full object-cover">
                </figure>
            </div>
        </section>
        @endif

        @if ($visible('costos'))
        <section id="costos" aria-labelledby="titulo-costos" class="{{ $seccion }} border-y border-marino-900/10 bg-papel">
            <div class="{{ $contenedor }} flex flex-col gap-12">
                <div class="grid grid-cols-[minmax(0,1fr)] gap-6 lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)] lg:items-end lg:gap-24">
                    <div data-revelar>
                        <x-publico.titulo id="titulo-costos" :editar="$atajos['costos'] ?? null" :etiqueta="$apartados['costos']['etiqueta']">{{ $tituloDeCostos }}</x-publico.titulo>
                    </div>
                    @if ($introduccionDeCostos)
                        <p data-revelar style="--orden: 1" class="{{ $nota }}">{{ $introduccionDeCostos }}</p>
                    @endif
                </div>
                @if ($vinculos === [])
                    @include('tramites::portada.costos')
                @else
                    <div class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,330px),1fr))] gap-x-10 gap-y-12">
                        @foreach ($vinculos as $vinculo)
                            <table data-revelar style="--orden: {{ $loop->index }}" class="tabla-publica self-start">
                                <caption class="border-b-2 border-marino-900 pb-3 text-left font-display text-[20px] font-semibold tracking-[-0.01em]">{{ $vinculo['etiqueta'] }}</caption>
                                <thead class="sr-only">
                                    <tr><th scope="col">Concepto</th><th scope="col">Monto</th></tr>
                                </thead>
                                <tbody>
                                    @foreach ($vinculo['tarifas'] as $tarifa)
                                        <tr>
                                            <td class="pl-0!">
                                                <span class="block font-semibold">{{ $tarifa->concepto }}@if ($tarifa->alcance() !== '') ({{ $tarifa->alcance() }})@endif</span>
                                                <span class="block text-[13px] text-marino-900/80">{{ $tarifa->codigo }} · {{ $tarifa->fuenteEtiqueta }}</span>
                                            </td>
                                            <td class="pr-0! text-right font-semibold whitespace-nowrap tabular-nums">S/ {{ $tarifa->monto }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @endforeach
                    </div>
                @endif
                @if ($tarifasDesde)
                    <span class="text-[13.5px] text-marino-900/80">Tarifas vigentes desde el {{ Formato::fechaLarga($tarifasDesde) }}.</span>
                @endif
            </div>
        </section>
        @endif

        @if ($visible('tramites'))
        <section id="tramites" aria-labelledby="titulo-tramites" class="{{ $seccion }}">
            <div class="{{ $contenedor }} flex flex-col gap-12">
                <div data-revelar class="flex flex-col gap-5">
                    <x-publico.titulo id="titulo-tramites" :editar="$atajos['tramites'] ?? null" :etiqueta="$apartados['tramites']['etiqueta']">{{ $apartados['tramites']['titulo'] }}</x-publico.titulo>
                    @if ($apartados['tramites']['introduccion'])
                        <p class="max-w-[620px] {{ $nota }}">{{ $apartados['tramites']['introduccion'] }}</p>
                    @endif
                </div>
                @include('tramites::portada.tramites')
            </div>
        </section>
        @endif

        @if ($visible('ruta'))
        <section aria-labelledby="titulo-ruta" class="{{ $seccion }}">
            <div class="{{ $contenedor }} flex flex-col gap-14">
                <div class="grid grid-cols-[minmax(0,1fr)] gap-6 lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)] lg:items-end lg:gap-24">
                    <div data-revelar>
                        <x-publico.titulo id="titulo-ruta" :editar="$atajos['ruta'] ?? null" :etiqueta="$apartados['ruta']['etiqueta']">{{ $apartados['ruta']['titulo'] }}</x-publico.titulo>
                    </div>
                    @if ($apartados['ruta']['introduccion'] || $visible('clasificacion'))
                        <p data-revelar style="--orden: 1" class="{{ $nota }}">{{ $apartados['ruta']['introduccion'] }}@if ($visible('clasificacion')) Quien ya conoce el idioma puede <a href="#clasificacion" class="font-semibold text-real-600 underline underline-offset-3 hover:text-marino-900">rendir el examen de clasificación</a>.@endif</p>
                    @endif
                </div>
                <ol class="relative grid grid-cols-[minmax(0,1fr)] border-t border-marino-900/15 lg:-mx-8 lg:grid-cols-3 lg:border-t-0 lg:before:absolute lg:before:inset-x-8 lg:before:top-0 lg:before:h-px lg:before:bg-marino-900/15">
                    @foreach ($niveles as ['nombre' => $nivel, 'descripcion' => $detalle, 'logro' => $logro])
                        {{-- A subgrid per level lines up its rows with the other levels, so the rule above the outcome sits at one height. --}}
                        <li data-revelar style="--orden: {{ $loop->index }}" @class([
                            'flex flex-col gap-4 border-b border-marino-900/15 py-10 lg:row-span-4 lg:grid lg:grid-rows-subgrid lg:gap-y-4 lg:border-b-0 lg:px-8',
                            'lg:border-l' => $loop->index > 0,
                        ])>
                            <span class="text-[14px] font-medium text-real-600">Nivel {{ $loop->iteration }}</span>
                            <span class="font-display text-[28px] leading-tight font-semibold tracking-[-0.02em]">{{ $nivel }}</span>
                            <span class="text-[15px] leading-relaxed text-pretty text-marino-900/80">{{ $detalle }}</span>
                            <span class="mt-4 border-t border-marino-900/10 pt-4 text-[14.5px] text-pretty lg:mt-2">
                                <span class="block font-semibold">Al concluir el nivel podrá:</span>
                                <span class="text-marino-900/80">{{ $logro }}</span>
                            </span>
                        </li>
                    @endforeach
                </ol>
                <div class="flex flex-col gap-6 border-t border-marino-900/15 pt-10">
                    <h3 data-revelar class="font-display text-[22px] font-semibold tracking-[-0.01em]">{{ count($modalidades) === 1 ? 'Modalidad de dictado' : 'Modalidades de dictado' }}</h3>
                    <dl class="grid grid-cols-[minmax(0,1fr)] md:-mx-6 md:grid-cols-3">
                        @foreach ($modalidades as $modalidad)
                            <div data-revelar style="--orden: {{ $loop->index }}" class="flex flex-col gap-1 border-b border-marino-900/15 py-4 md:border-b-0 md:px-6 md:not-first:border-l">
                                <dt class="font-semibold">{{ $modalidad['nombre'] }}</dt>
                                <dd class="text-[15px] text-pretty text-marino-900/80">{{ $modalidad['descripcion'] ?? 'Grupos que publica el CILN en cada periodo.' }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            </div>
        </section>
        @endif

        @if ($visible('centro'))
        <section aria-labelledby="titulo-centro" class="{{ $seccion }} border-t border-marino-900/10">
            <div class="{{ $contenedor }} flex flex-col gap-12">
                <div class="grid grid-cols-[minmax(0,1fr)] gap-8 lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)] lg:gap-24">
                    <div data-revelar>
                        <x-publico.titulo id="titulo-centro" :editar="$atajos['centro'] ?? null" :etiqueta="$apartados['centro']['etiqueta']">{{ $apartados['centro']['titulo'] }}</x-publico.titulo>
                        <img src="{{ asset('images/portada/aula.jpg') }}" alt="Vista panorámica de la ciudad universitaria de la UNASAM" width="2000" height="551" loading="lazy" class="mt-8 aspect-[2/1] w-full object-cover">
                    </div>
                    <div data-revelar style="--orden: 1" class="flex flex-col gap-5 {{ $nota }} lg:pt-10">
                        @foreach ($nosotros as $parrafo)
                            <p>{{ $parrafo }}</p>
                        @endforeach
                        <figure class="mt-2 border-l-4 border-dorado-500 pl-5">
                            <blockquote lang="qu" class="font-display text-[20px] leading-snug font-bold text-real-600">«Hatun Yachaywasintsik wiñaptin, llapantsik wiñantsik»</blockquote>
                            <figcaption class="mt-1 text-[15px]">Si nuestra Universidad crece, todos crecemos.</figcaption>
                        </figure>
                    </div>
                </div>
                <dl aria-label="Cifras del periodo" class="grid grid-cols-2 border-t border-marino-900/15 lg:grid-cols-4">
                    @foreach ($cifras as $cifra)
                        <div data-revelar style="--orden: {{ $loop->index }}" @class([
                            'flex flex-col-reverse justify-end gap-2 border-marino-900/15 pt-7 pb-2',
                            'pr-4 sm:pr-8' => $loop->index % 2 === 0,
                            'border-l pl-4 sm:pl-8' => $loop->index % 2 === 1,
                            'mt-6 border-t pt-7 lg:mt-0 lg:border-t-0' => $loop->index >= 2,
                            'lg:border-l lg:pl-8' => $loop->index === 2,
                        ])>
                            <dt class="text-[14px] text-marino-900/80">{{ $cifra['etiqueta'] }}</dt>
                            <dd class="font-display text-[clamp(28px,3.4vw,42px)] leading-none font-semibold tracking-[-0.03em] text-marino-900 tabular-nums">{{ $cifra['valor'] }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </section>
        @endif

        @if ($visible('noticias'))
        <section id="noticias" aria-labelledby="titulo-noticias" class="{{ $seccion }} border-t border-marino-900/10 bg-papel">
            <div class="{{ $contenedor }} flex flex-col gap-12">
                <div data-revelar class="flex flex-col gap-5">
                    <x-publico.titulo id="titulo-noticias" :editar="$atajos['noticias'] ?? null" :etiqueta="$apartados['noticias']['etiqueta']">{{ $apartados['noticias']['titulo'] }}</x-publico.titulo>
                    @if ($apartados['noticias']['introduccion'])
                        <p class="max-w-[620px] {{ $nota }}">{{ $apartados['noticias']['introduccion'] }}</p>
                    @endif
                </div>
                @include('tramites::portada.noticias')
            </div>
        </section>
        @endif

        @if ($visible('preguntas'))
        <section id="preguntas" aria-labelledby="titulo-preguntas" class="scroll-mt-32 border-t border-marino-900/12">
            <div class="{{ $contenedor }} grid grid-cols-[minmax(0,1fr)] lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)]">
                <div data-revelar class="flex flex-col justify-between gap-10 pt-14 pb-8 sm:pt-20 lg:border-r lg:border-marino-900/12 lg:pr-12 lg:pb-20">
                    <div class="flex flex-col gap-5">
                        <x-publico.titulo id="titulo-preguntas" :editar="$atajos['preguntas'] ?? null" :etiqueta="$apartados['preguntas']['etiqueta']">{{ $apartados['preguntas']['titulo'] }}</x-publico.titulo>
                        @if ($apartados['preguntas']['introduccion'])
                            <p class="{{ $nota }}">{{ $apartados['preguntas']['introduccion'] }}</p>
                        @endif
                    </div>
                    <p class="flex flex-wrap items-baseline justify-between gap-4 border-t border-marino-900/12 pt-5 text-[14.5px] text-marino-900/80">
                        <span>¿Tiene una constancia o un certificado?</span>
                        <a href="{{ route('verificacion.documento') }}" class="font-semibold text-real-600 underline underline-offset-3 hover:text-marino-900">Verificar documento</a>
                    </p>
                </div>
                <div class="preguntas-suaves pb-14 sm:pb-20 lg:pt-20 lg:pl-12">
                    <div class="border-t border-marino-900/15">
                        @foreach ($preguntas as ['pregunta' => $pregunta, 'respuesta' => $respuesta])
                            <details data-revelar style="--orden: {{ $loop->index }}" name="preguntas" class="group border-b border-marino-900/15" @if ($loop->first) open @endif>
                                <summary class="flex cursor-pointer list-none items-center gap-5 py-5 font-display text-[17.5px] font-semibold transition-colors hover:text-real-600 [&::-webkit-details-marker]:hidden">
                                    <span aria-hidden="true" class="shrink-0 text-[22px] leading-none font-normal text-real-600 transition-transform duration-300 group-open:rotate-45 motion-reduce:transition-none">+</span>
                                    {{ $pregunta }}
                                </summary>
                                <p class="pb-6 pl-[2.1rem] text-[15px] leading-relaxed text-pretty text-marino-900/80">{{ $respuesta }}</p>
                            </details>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>
        @endif

        @if ($visible('empieza'))
        <section aria-labelledby="titulo-empieza" class="border-t border-marino-900/10 bg-papel">
            <div class="{{ $contenedor }} grid grid-cols-[minmax(0,1fr)] lg:grid-cols-2">
                <div class="py-12 lg:border-r lg:border-marino-900/12 lg:py-16 lg:pr-12">
                    <figure data-cortina class="aspect-[4/3] overflow-hidden bg-marino-900/5 lg:aspect-square">
                        <img src="{{ asset('images/portada/huaraz.jpg') }}" alt="Vista de la ciudad de Huaraz al atardecer" width="1200" height="1600" loading="lazy" class="size-full object-cover">
                    </figure>
                </div>
                <div data-revelar class="flex flex-col justify-center gap-7 pb-16 lg:py-16 lg:pl-12">
                    <x-publico.titulo id="titulo-empieza" :editar="$atajos['empieza'] ?? null" :etiqueta="$apartados['empieza']['etiqueta']">{{ $apartados['empieza']['titulo'] }}</x-publico.titulo>
                    @if ($apartados['empieza']['introduccion'])
                        <p class="max-w-[480px] {{ $nota }}">{{ $apartados['empieza']['introduccion'] }}</p>
                    @endif
                    <dl class="flex flex-col border-t border-marino-900/15 text-[16px]">
                        @foreach ([...$pie['contacto'], 'WhatsApp' => InformacionDelCentro::WHATSAPP] as $dato => $valor)
                            <div class="grid grid-cols-[7.5rem_minmax(0,1fr)] gap-4 border-b border-marino-900/15 py-3">
                                <dt class="text-plomo">{{ $dato }}</dt>
                                <dd class="font-medium">
                                    @if ($dato === 'WhatsApp')
                                        <a href="{{ InformacionDelCentro::ENLACE_DE_WHATSAPP }}" rel="noopener" class="text-real-600 underline underline-offset-3 hover:text-marino-900">{{ $valor }}</a>
                                    @else
                                        {{ $valor }}
                                    @endif
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                    <div class="flex flex-wrap gap-3">
                        <x-publico.boton tamano="grande" :href="route('estudiante.registro')">Crear cuenta</x-publico.boton>
                        @if ($visible('oferta'))
                            <x-publico.boton variante="claro" tamano="grande" href="#oferta">Ver horarios</x-publico.boton>
                        @endif
                    </div>
                </div>
            </div>
        </section>
        @endif
    </main>

    <x-publico.pie :secciones="$visibles->enlaces()" :editar="$atajos['pie'] ?? null" :descripcion="$pie['descripcion']" :contacto="$pie['contacto']" :redes="$pie['redes']" />
</div>
