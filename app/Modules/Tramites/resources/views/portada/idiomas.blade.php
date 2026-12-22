@use('App\Modules\Tramites\Support\InformacionDelCentro')
@use('App\Shared\Ui\Formato')
<ol class="border-t border-marino-900/15">
    @foreach (InformacionDelCentro::IDIOMAS as ['nombre' => $nombre, 'ciclos' => $ciclos])
        @php($grupos = count(InformacionDelCentro::HORARIOS[$nombre] ?? []))
        <li data-idioma="{{ $nombre }}" class="flex flex-col gap-1.5 border-b border-marino-900/15 py-4">
            <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-2">
                <span class="flex items-center gap-3">
                    <x-ciln.hoja-bandera :idioma="str_starts_with($nombre, 'Quechua') ? 'Quechua' : $nombre" size="30" forma="rect" />
                    <span class="font-display text-[20px] leading-tight font-semibold tracking-[-0.02em]">{{ $nombre }}</span>
                </span>
                @if ($grupos > 0)
                    <span class="text-[14.5px] font-semibold">{{ $grupos }} {{ $grupos === 1 ? 'grupo' : 'grupos' }}@if ($visible('oferta')) · <a href="#oferta" class="text-real-600 underline underline-offset-3 hover:text-marino-900">Ver horarios</a>@endif</span>
                @else
                    <span class="text-[14.5px] text-marino-800/80">Sin grupos en {{ InformacionDelCentro::MES }}</span>
                @endif
            </div>
            <p class="pl-[42px] text-[15px] text-marino-800">
                @if ($ciclos)
                    {{ collect(['Básico', 'Intermedio', 'Avanzado'])->map(fn ($nivel, $indice) => $nivel.': '.$ciclos[$indice].' ciclos')->join(' · ') }}.
                @else
                    Informes sobre niveles y apertura de grupos en la oficina del centro.
                @endif
            </p>
        </li>
    @endforeach
</ol>
<p class="text-[15px] text-marino-800">Cada ciclo dura un mes.</p>
