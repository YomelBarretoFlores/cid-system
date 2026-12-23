@use('App\Modules\Tramites\Support\InformacionDelCentro')
@php
    $lugares = collect($nombresDeIdiomas)
        ->map(fn (string $nombre): ?array => ($oficial = InformacionDelCentro::idioma($nombre)) === null ? null : [
            'nombre' => $nombre, 'saludo' => $oficial['saludo'], 'lugar' => $oficial['lugar'], 'coordenadas' => $oficial['coordenadas'],
        ])
        ->filter()->values();
    // The tour leaves from Huaraz when Quechua is taught.
    $inicial = max(0, (int) $lugares->search(fn (array $lugar): bool => str_starts_with($lugar['nombre'], 'Quechua')));
@endphp
<div class="sobre-oscuro overflow-hidden bg-marino-900 text-white">
    <div @if ($lugares->isNotEmpty()) x-data="globoCiln(@js($lugares), {{ $inicial }})" @endif class="{{ $contenedor }} grid grid-cols-[minmax(0,1fr)] items-center gap-x-12 gap-y-6 py-14 sm:py-16 lg:grid-cols-2">
        <div class="flex flex-col gap-4 lg:self-end">
            <x-publico.titulo id="titulo-idiomas" claro :editar="$atajos['idiomas'] ?? null" :etiqueta="$apartados['idiomas']['etiqueta']">{{ $apartados['idiomas']['titulo'] }}</x-publico.titulo>
            @if ($apartados['idiomas']['introduccion'])
                <p class="max-w-[52ch] text-[16px] leading-relaxed text-pretty text-white/85">{{ $apartados['idiomas']['introduccion'] }}</p>
            @endif
        </div>
        @if ($lugares->isNotEmpty())
            <div class="relative mx-auto w-full max-w-[520px] lg:col-start-2 lg:row-span-2 lg:row-start-1">
                <canvas x-ref="lienzo" role="img" aria-label="Globo terráqueo con una ruta desde Huaraz hasta el lugar de cada idioma"
                    x-on:pointerdown="tomar" x-on:pointermove="arrastrar" x-on:pointerup="soltar" x-on:pointercancel="soltar"
                    x-bind:class="listo ? 'opacity-100' : 'opacity-0'" class="block aspect-square w-full cursor-grab touch-pan-y transition-opacity duration-700 active:cursor-grabbing"></canvas>
                <button type="button" x-show="listo && ! quieto" x-cloak x-on:click="alternar" x-text="recorriendo ? 'Pausar' : 'Reanudar recorrido'"
                    class="absolute right-0 bottom-0 min-h-11 px-3 text-[14px] text-white/85 underline underline-offset-3 hover:text-white">Pausar</button>
            </div>
            <div class="flex flex-col gap-7 lg:self-start">
                <p class="flex min-h-[7.75rem] flex-col justify-center border-l-4 border-dorado-500 pl-5">
                    <span x-text="@js($lugares->pluck('saludo'))[activo]" class="font-display text-[clamp(28px,3.4vw,42px)] leading-[1.1] font-bold text-balance text-dorado-500">{{ $lugares[$inicial]['saludo'] }}</span>
                    <span x-text="@js($lugares->map(fn (array $lugar): string => $lugar['nombre'].' · '.$lugar['lugar']))[activo]" class="mt-1 text-[16px] text-white/90">{{ $lugares[$inicial]['nombre'] }} · {{ $lugares[$inicial]['lugar'] }}</span>
                </p>
                <div role="group" aria-label="Ver el idioma en el globo" class="flex flex-wrap gap-2">
                    @foreach ($lugares as $lugar)
                        <button type="button" x-on:click="elegir({{ $loop->index }})" x-bind:aria-pressed="activo === {{ $loop->index }}" aria-pressed="{{ $loop->index === $inicial ? 'true' : 'false' }}"
                            class="flex min-h-11 items-center gap-2 rounded-[3px] border border-white/40 px-3.5 text-[15px] font-medium transition-colors duration-200 hover:bg-white/10 aria-pressed:border-dorado-500 aria-pressed:bg-dorado-500 aria-pressed:text-marino-950">
                            <x-ciln.hoja-bandera :idioma="str_starts_with($lugar['nombre'], 'Quechua') ? 'Quechua' : $lugar['nombre']" size="22" forma="rect" />{{ $lugar['nombre'] }}
                        </button>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>
