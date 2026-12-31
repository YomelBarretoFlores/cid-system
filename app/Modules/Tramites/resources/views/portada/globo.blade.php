@use('App\Modules\Tramites\Support\IdiomasAnunciados')
@php
    $lugares = collect($fichas)
        ->map(fn (array $ficha): ?array => ($oficial = IdiomasAnunciados::buscar($idiomasAnunciados, $ficha['nombre'])) === null || $oficial['coordenadas'] === null ? null : [
            'nombre' => $ficha['nombre'], 'grupos' => $ficha['grupos'], 'resumen' => $ficha['resumen'],
            'saludo' => $oficial['saludo'], 'lugar' => $oficial['lugar'], 'coordenadas' => $oficial['coordenadas'],
        ])
        ->filter()->values();
    $bandera = fn (string $nombre): string => str_starts_with($nombre, 'Quechua') ? 'Quechua' : $nombre;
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
                {{-- The buttons below do the same for the keyboard and screen readers. --}}
                <div x-ref="marcas" aria-hidden="true" class="pointer-events-none absolute inset-0">
                    @foreach ($lugares as $lugar)
                        <button type="button" tabindex="-1" x-on:click="elegir({{ $loop->index }})"
                            class="invisible absolute top-0 left-0 flex items-center gap-1.5 rounded-[3px] bg-white p-[3px] text-[13px] font-semibold whitespace-nowrap text-marino-950 shadow-[0_2px_8px_rgb(0_0_0/0.45)] will-change-transform">
                            <x-ciln.hoja-bandera :idioma="$bandera($lugar['nombre'])" size="20" forma="rect" /><span class="hidden pr-1 in-data-activa:inline">{{ $lugar['lugar'] }}</span>
                        </button>
                    @endforeach
                </div>
                <button type="button" x-show="listo && ! quieto" x-cloak x-on:click="alternar" x-text="recorriendo ? 'Pausar' : 'Reanudar recorrido'"
                    class="absolute right-0 bottom-0 min-h-11 px-3 text-[14px] text-white/85 underline underline-offset-3 hover:text-white">Pausar</button>
            </div>
            <div class="flex flex-col gap-7 lg:self-start">
                <div class="grid border-l-4 border-dorado-500 pl-5">
                    {{-- All of them share one cell, so the tallest sets the height and nothing moves when the language changes. --}}
                    @foreach ($lugares as $lugar)
                        <div @if ($loop->index !== $inicial) style="visibility: hidden" @endif x-bind:style="{ visibility: activo === {{ $loop->index }} ? 'visible' : 'hidden' }" class="col-start-1 row-start-1 flex flex-col items-start gap-1.5">
                            <p class="font-display text-[clamp(28px,3.2vw,40px)] leading-[1.1] font-bold text-balance text-dorado-500">{{ $lugar['saludo'] }}</p>
                            <p class="text-[16px] font-semibold">{{ $lugar['nombre'] }} · {{ $lugar['lugar'] }}</p>
                            <p class="text-[15px] text-pretty text-white/85">{{ $lugar['resumen'] }}</p>
                            @if ($lugar['grupos'] > 0 && $visible('oferta'))
                                <a href="#oferta" x-on:click="$dispatch('elegir-idioma', @js($lugar['nombre']))" class="mt-1 text-[15px] font-semibold text-dorado-500 underline underline-offset-3 hover:text-white">Ver horarios ({{ $lugar['grupos'] }} {{ $lugar['grupos'] === 1 ? 'grupo' : 'grupos' }})</a>
                            @else
                                <a href="{{ $whatsapp['enlace'] }}" rel="noopener" class="mt-1 text-[15px] font-semibold text-dorado-500 underline underline-offset-3 hover:text-white">Consultar próxima apertura</a>
                            @endif
                        </div>
                    @endforeach
                </div>
                <div role="group" aria-label="Ver el idioma en el globo" class="flex flex-wrap gap-2">
                    @foreach ($lugares as $lugar)
                        <button type="button" x-on:click="elegir({{ $loop->index }})" x-bind:aria-pressed="activo === {{ $loop->index }}" aria-pressed="{{ $loop->index === $inicial ? 'true' : 'false' }}"
                            class="flex min-h-11 items-center gap-2 rounded-[3px] border border-white/40 px-3.5 text-[15px] font-medium transition-colors duration-200 hover:bg-white/10 aria-pressed:border-dorado-500 aria-pressed:bg-dorado-500 aria-pressed:text-marino-950">
                            <x-ciln.hoja-bandera :idioma="$bandera($lugar['nombre'])" size="22" forma="rect" />{{ $lugar['nombre'] }}
                        </button>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>
