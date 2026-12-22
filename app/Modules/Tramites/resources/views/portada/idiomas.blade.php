@use('App\Shared\Ui\RecursoPublico')
@use('App\Modules\Tramites\Support\InformacionDelCentro')
@use('Illuminate\Support\Arr')
@php
    $niveles = fn (?array $ciclos): string => $ciclos === null
        ? 'Informes sobre niveles y apertura de grupos en la oficina del centro.'
        : collect(['Básico', 'Intermedio', 'Avanzado'])->map(fn (string $nivel, int $indice): string => $nivel.': '.$ciclos[$indice].' ciclos')->join(' · ').'.';
    $registrados = collect($idiomas)->map(fn (array $idioma): array => [
        'nombre' => $idioma['nombre'],
        'grupos' => $idioma['grupos'],
        'datos' => array_filter([
            'Ciclos' => $ciclosDe($idioma['ciclos']),
            'Horas lectivas por ciclo' => $idioma['horas'] ? implode(' a ', array_unique($idioma['horas'])) : null,
            'Modalidades' => $idioma['modalidades'] === [] ? 'Sin grupos en este periodo' : Arr::join($idioma['modalidades'], ', ', ' y '),
            'Matrícula desde' => $idioma['matriculaDesde'] ? 'S/ '.$idioma['matriculaDesde'] : null,
        ]),
    ]);
    $publicados = collect($otrosIdiomas)->map(fn (string $nombre): array => [
        'nombre' => $nombre,
        'grupos' => $grupos === [] ? count(InformacionDelCentro::HORARIOS[$nombre] ?? []) : 0,
        'datos' => [],
    ]);
@endphp
<ul class="grid grid-cols-2 gap-x-4 gap-y-8 sm:gap-x-6 md:grid-cols-3 xl:grid-cols-4">
    @foreach ([...$registrados, ...$publicados] as ['nombre' => $nombre, 'grupos' => $cantidad, 'datos' => $datos])
        @php($oficial = InformacionDelCentro::idioma($nombre))
        <li data-idioma="{{ $nombre }}" class="flex min-w-0 flex-col gap-3">
            <div @class(['relative isolate flex aspect-[4/5] items-end overflow-hidden bg-marino-900 text-white'])>
                @if ($oficial)
                    <img src="{{ RecursoPublico::url($oficial['foto']) }}" alt="" width="508" height="635" loading="lazy" class="absolute inset-0 -z-20 size-full object-cover transition-transform duration-700 ease-salida motion-safe:hover:scale-105">
                    <span aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10 bg-linear-to-t from-marino-950 via-marino-950/45 via-25% to-transparent to-50%"></span>
                @endif
                <p class="p-4 font-display text-[clamp(18px,2vw,26px)] leading-tight font-bold text-balance">{{ $oficial['saludo'] ?? $nombre }}</p>
            </div>
            <h3 class="flex items-center gap-2.5 font-display text-[18px] leading-tight font-bold sm:text-[20px]">
                <x-ciln.hoja-bandera :idioma="str_starts_with($nombre, 'Quechua') ? 'Quechua' : $nombre" size="26" forma="rect" />
                {{ $nombre }}
            </h3>
            @if ($datos === [])
                <p class="text-[14.5px] text-pretty text-marino-900/80">{{ $niveles($oficial['ciclos'] ?? null) }}</p>
            @else
                <dl class="flex flex-col gap-1 text-[14.5px]">
                    @foreach ($datos as $dato => $valor)
                        <div class="flex flex-wrap justify-between gap-x-3">
                            <dt class="text-plomo">{{ $dato }}</dt>
                            <dd class="font-medium tabular-nums">{{ $valor }}</dd>
                        </div>
                    @endforeach
                </dl>
            @endif
            @if ($cantidad > 0 && $visible('oferta'))
                <a href="#oferta" x-on:click="idioma = @js($nombre); $dispatch('elegir-idioma', @js($nombre))" class="mt-auto self-start text-[15px] font-semibold text-real-600 underline underline-offset-3 hover:text-marino-900">Ver {{ $cantidad }} {{ $cantidad === 1 ? 'grupo' : 'grupos' }}<span class="sr-only"> de {{ $nombre }}</span></a>
            @elseif ($datos === [])
                <a href="{{ InformacionDelCentro::ENLACE_DE_WHATSAPP }}" rel="noopener" class="mt-auto self-start text-[15px] font-semibold text-real-600 underline underline-offset-3 hover:text-marino-900">Consultar próxima apertura<span class="sr-only"> de {{ $nombre }}</span></a>
            @endif
        </li>
    @endforeach
    @if ($visible('clasificacion') && count($idiomas) + count($otrosIdiomas) === 7)
        <li class="flex flex-col justify-between gap-6 border-t-4 border-dorado-500 bg-marino-900 p-5 text-white max-md:col-span-1 md:max-xl:col-span-2 xl:self-start xl:aspect-[4/5]">
            <p class="font-display text-[clamp(18px,2vw,24px)] leading-tight font-bold text-balance">¿Ya tiene conocimientos de un idioma?</p>
            <div class="flex flex-col items-start gap-3">
                <p class="text-[15px] text-pretty text-white/85">El examen de clasificación le permite empezar en un ciclo superior.</p>
                <a href="#clasificacion" class="text-[15px] font-semibold text-dorado-500 underline underline-offset-3 hover:text-white">Ver el examen</a>
            </div>
        </li>
    @endif
</ul>
<p class="text-[15px] text-marino-900/80">Cada ciclo dura un mes en el horario regular.</p>
