@use('App\Shared\Ui\RecursoPublico')
@php
    $conBoton = fn (array $noticia): bool => $noticia['url'] !== null && ($noticia['destino'] !== 'horarios' || $visible('oferta'));
    [$conAfiches, $comunicados] = collect($noticias)->partition(fn (array $noticia): bool => $noticia['afiches'] !== []);
    [$recientes, $anteriores] = [$comunicados->take(6), $comunicados->skip(6)];
@endphp
@foreach ($conAfiches as $noticia)
    <article id="{{ $noticia['codigo'] }}" aria-labelledby="titulo-{{ $noticia['codigo'] }}" class="grid scroll-mt-32 grid-cols-2 gap-3 sm:grid-cols-4 sm:gap-5">
        <div data-revelar class="col-span-2 flex flex-col items-start justify-center gap-4 pb-3 sm:pr-8 sm:pb-0">
            <span class="text-[13.5px] font-medium text-real-600">{{ $noticia['fecha'] }}</span>
            <h3 id="titulo-{{ $noticia['codigo'] }}" class="font-display text-[28px] leading-tight font-bold text-balance sm:text-[34px]">{{ $noticia['titulo'] }}</h3>
            <p class="text-[16px] leading-relaxed text-pretty whitespace-pre-line text-marino-900/80">{{ $noticia['detalle'] }}</p>
            @if ($conBoton($noticia))
                <x-publico.boton :href="$noticia['url']">{{ $noticia['accion'] }}</x-publico.boton>
            @endif
        </div>
        @foreach ($noticia['afiches'] as $afiche)
            <a href="{{ $afiche['url'] }}" target="_blank" rel="noopener" @class(['block', 'col-span-2' => $loop->first])>
                <img src="{{ $afiche['miniatura'] }}" alt="{{ $afiche['descripcion'] }}" width="{{ $afiche['ancho'] }}" height="{{ $afiche['alto'] }}" loading="lazy" class="w-full">
            </a>
        @endforeach
    </article>
@endforeach
<div class="grid grid-cols-[minmax(0,1fr)] gap-12 lg:grid-cols-[minmax(0,7fr)_minmax(0,5fr)] lg:gap-16">
    <div>
        <ol class="border-t border-marino-900/15">
            @foreach ($recientes as $noticia)
                @include('tramites::portada.comunicado')
            @endforeach
        </ol>
        @if ($anteriores->isNotEmpty())
            <details>
                <summary class="cursor-pointer py-5 text-[15px] font-semibold text-real-600 hover:text-marino-900">Noticias anteriores</summary>
                <ol class="border-t border-marino-900/15">
                    @foreach ($anteriores as $noticia)
                        @include('tramites::portada.comunicado')
                    @endforeach
                </ol>
            </details>
        @endif
    </div>
    <div data-revelar class="flex flex-col gap-5">
        <img src="{{ RecursoPublico::url('images/portada/centro-de-idiomas.webp') }}" alt="Aprendizaje de idiomas asegurado. Inicio de clases todos los meses. Portugués, italiano, inglés, francés y quechua. Básico, intermedio y avanzado." width="1600" height="600" loading="lazy" class="w-full">
        @if ($pie['redes'] !== [])
            <p class="text-[15px] text-marino-800/85">Los avisos del día se publican en las redes oficiales del Centro de Idiomas:</p>
            <ul class="flex flex-wrap gap-x-6 gap-y-2">
                @foreach ($pie['redes'] as $red)
                    <li><a href="{{ $red['url'] }}" rel="noopener" class="font-semibold text-real-600 underline underline-offset-3 hover:text-marino-900">{{ $red['etiqueta'] }}</a></li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
