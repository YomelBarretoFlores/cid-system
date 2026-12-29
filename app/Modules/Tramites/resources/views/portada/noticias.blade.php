@use('App\Shared\Ui\RecursoPublico')
@use('App\Modules\Tramites\Support\InformacionDelCentro')
<article id="vacaciones-utiles" aria-labelledby="titulo-vacaciones-utiles" class="grid scroll-mt-32 grid-cols-2 gap-3 sm:grid-cols-4 sm:gap-5">
    <div data-revelar class="col-span-2 flex flex-col items-start justify-center gap-4 pb-3 sm:pr-8 sm:pb-0">
        <span class="text-[13.5px] font-medium text-real-600">29 de diciembre de 2026</span>
        <h3 id="titulo-vacaciones-utiles" class="font-display text-[28px] leading-tight font-bold text-balance sm:text-[34px]">Vacaciones Útiles 2026</h3>
        <p class="text-[16px] leading-relaxed text-pretty text-marino-900/80">Idiomas para niñas y niños: inglés, francés, italiano, portugués, quechua ancashino, alemán y japonés. Cada afiche trae palabras y un juego para practicar en casa.</p>
        <x-publico.boton :href="InformacionDelCentro::ENLACE_DE_WHATSAPP">Informes y matrículas: {{ InformacionDelCentro::WHATSAPP }}</x-publico.boton>
    </div>
    @foreach (InformacionDelCentro::AFICHES_DE_VACACIONES_UTILES as $afiche => $tema)
        <a href="{{ RecursoPublico::url("images/noticias/vacaciones-utiles-2026/{$afiche}.webp") }}" target="_blank" rel="noopener" @class(['block', 'col-span-2' => $loop->first])>
            <img src="{{ RecursoPublico::url("images/noticias/vacaciones-utiles-2026/{$afiche}-600.webp") }}" alt="Vacaciones Útiles 2026: {{ $tema }}" width="600" height="750" loading="lazy" class="w-full">
        </a>
    @endforeach
</article>
<div class="grid grid-cols-[minmax(0,1fr)] gap-12 lg:grid-cols-[minmax(0,7fr)_minmax(0,5fr)] lg:gap-16">
    <ol class="border-t border-marino-900/15">
        @foreach (InformacionDelCentro::COMUNICADOS as $comunicado)
            <li data-revelar class="flex flex-col gap-2 border-b border-marino-900/15 py-6">
                <span class="text-[13.5px] font-medium text-real-600">{{ $comunicado['fecha'] }}</span>
                <h3 class="font-display text-[20px] leading-snug font-semibold text-balance">{{ $comunicado['titulo'] }}</h3>
                <p class="text-[15px] text-pretty text-marino-800/85">{{ $comunicado['detalle'] }}</p>
                @if ($comunicado['enlace'] !== '#oferta' || $visible('oferta'))
                    <a href="{{ $comunicado['enlace'] }}" class="self-start text-[14.5px] font-semibold text-real-600 underline underline-offset-3 hover:text-marino-900">{{ $comunicado['accion'] }}</a>
                @endif
            </li>
        @endforeach
    </ol>
    <div data-revelar class="flex flex-col gap-5">
        <img src="{{ RecursoPublico::url('images/portada/centro-de-idiomas.webp') }}" alt="Aprendizaje de idiomas asegurado. Inicio de clases todos los meses. Portugués, italiano, inglés, francés y quechua. Básico, intermedio y avanzado." width="1600" height="600" loading="lazy" class="w-full">
        <p class="text-[15px] text-marino-800/85">Los avisos del día se publican en las redes oficiales del Centro de Idiomas:</p>
        <ul class="flex flex-wrap gap-x-6 gap-y-2">
            @foreach (InformacionDelCentro::REDES as $red => $url)
                <li><a href="{{ $url }}" rel="noopener" class="font-semibold text-real-600 underline underline-offset-3 hover:text-marino-900">{{ $red }}</a></li>
            @endforeach
        </ul>
    </div>
</div>
