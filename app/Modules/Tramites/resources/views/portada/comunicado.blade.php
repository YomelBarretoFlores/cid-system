<li id="{{ $noticia['codigo'] }}" class="flex scroll-mt-32 flex-col gap-2 border-b border-marino-900/15 py-6">
    <span class="text-[13.5px] font-medium text-real-600">{{ $noticia['fecha'] }}</span>
    <h3 class="font-display text-[20px] leading-snug font-semibold text-balance">{{ $noticia['titulo'] }}</h3>
    <p class="text-[15px] text-pretty whitespace-pre-line text-marino-800/85">{{ $noticia['detalle'] }}</p>
    @if ($conBoton($noticia))
        <a href="{{ $noticia['url'] }}" class="self-start text-[14.5px] font-semibold text-real-600 underline underline-offset-3 hover:text-marino-900">{{ $noticia['accion'] }}</a>
    @endif
</li>
