@use('App\Modules\Tramites\Support\InformacionDelCentro')
@php($primero = array_key_first(InformacionDelCentro::HORARIOS))
<div data-revelar x-data="{ curso: @js($primero) }" x-on:elegir-idioma.window="curso = $event.detail" class="grid grid-cols-[minmax(0,1fr)] gap-10 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)] lg:gap-14">
    <div class="flex min-w-0 flex-col gap-5">
        <p class="text-[14px] text-plomo">Listado oficial de cursos de {{ InformacionDelCentro::MES }}.</p>
        <div role="group" aria-label="Idioma" class="flex flex-wrap gap-2">
            @foreach (InformacionDelCentro::HORARIOS as $idioma => $grupos)
                <button type="button" x-on:click="curso = @js($idioma)" x-bind:aria-pressed="curso === @js($idioma)" @if ($loop->first) aria-pressed="true" @endif
                    class="min-h-11 rounded-[3px] border border-marino-900/25 bg-white px-4 text-[15px] font-medium transition-colors duration-200 hover:bg-celeste-50 aria-pressed:border-real-600 aria-pressed:bg-real-600 aria-pressed:text-white">{{ $idioma }} <span class="opacity-80">({{ count($grupos) }})</span></button>
            @endforeach
        </div>
        @foreach (InformacionDelCentro::HORARIOS as $idioma => $grupos)
            <table x-show="curso === @js($idioma)" @if (! $loop->first) x-cloak @endif class="tabla-publica">
                <caption class="sr-only">Horarios de {{ $idioma }}</caption>
                <thead>
                    <tr><th scope="col">Nivel y ciclo</th><th scope="col">Hora</th><th scope="col">Modalidad</th></tr>
                </thead>
                <tbody>
                    @foreach ($grupos as [$nivel, $hora, $modalidad])
                        <tr>
                            <td class="font-semibold">{{ $nivel }}</td>
                            <td class="tabular-nums">{{ $hora }}</td>
                            <td>{{ $modalidad }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endforeach
    </div>
    <aside class="self-start border-t-4 border-dorado-500 bg-marino-900 p-6 text-white sm:p-7">
        <h3 class="font-display text-[19px] font-bold">Ciclo de {{ InformacionDelCentro::MES }}</h3>
        <dl class="mt-3 flex flex-col text-[15px]">
            @foreach (InformacionDelCentro::FECHAS_DEL_CICLO as $actividad => $fecha)
                <div class="flex flex-wrap justify-between gap-x-4 border-b border-white/20 py-3 last:border-b-0">
                    <dt class="text-white/80">{{ $actividad }}</dt>
                    <dd class="font-semibold">{{ $fecha }}</dd>
                </div>
            @endforeach
        </dl>
    </aside>
</div>
