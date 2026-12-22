@use('App\Modules\Tramites\Support\InformacionDelCentro')
@use('Carbon\CarbonImmutable')
<ol class="grid grid-cols-[minmax(0,1fr)] gap-6 lg:grid-cols-3 lg:gap-y-0">
    @foreach (InformacionDelCentro::PROGRAMAS as $programa)
        @php($inicio = $programa['inicio'] === null ? null : CarbonImmutable::parse($programa['inicio'], 'America/Lima'))
        <li data-revelar style="--orden: {{ $loop->index }}" class="flex flex-col border border-marino-900/15 bg-white lg:row-span-4 lg:grid lg:grid-rows-subgrid lg:gap-0">
            <div class="flex flex-col gap-2 bg-marino-900 p-6 text-white">
                <h3 class="font-display text-[20px] leading-snug font-bold text-balance">{{ $programa['nombre'] }}</h3>
                <p class="text-[15px] text-pretty text-white/85">{{ $programa['para'] }}</p>
            </div>
            <p class="flex flex-col bg-dorado-500 px-6 py-3 text-marino-950">
                <span class="text-[13.5px]">Inicio de clases</span>
                <span class="font-display text-[18px] font-bold">
                    @if ($inicio?->endOfDay()->gte($ahora))
                        {{ ucfirst($inicio->locale('es')->isoFormat('dddd D [de] MMMM')) }}
                    @else
                        {{ $inicio === null ? 'Consulte la próxima apertura' : 'Todos los meses' }}
                    @endif
                </span>
            </p>
            <dl class="flex flex-col px-6 pt-2 text-[15px]">
                @foreach ($programa['datos'] as $dato => $valor)
                    <div class="grid grid-cols-[8.5rem_minmax(0,1fr)] gap-3 border-b border-marino-900/10 py-2.5">
                        <dt class="text-plomo">{{ $dato }}</dt>
                        <dd class="font-medium">{{ $valor }}</dd>
                    </div>
                @endforeach
            </dl>
            <div class="mt-auto flex flex-col gap-4 p-6">
                <p class="flex items-baseline justify-between gap-3">
                    <span class="text-[15px]">Total del primer mes</span>
                    <span class="font-display text-[26px] font-bold text-real-600 tabular-nums">{{ $programa['primerMes'] }}</span>
                </p>
                @if ($programa['inicio'] === null)
                    <x-publico.boton variante="claro" :href="InformacionDelCentro::ENLACE_DE_WHATSAPP" rel="noopener">Pedir informes<span class="sr-only"> de {{ $programa['nombre'] }} por WhatsApp</span></x-publico.boton>
                @else
                    <x-publico.boton :href="route('estudiante.registro')">Matricularme<span class="sr-only"> en {{ $programa['nombre'] }}</span></x-publico.boton>
                @endif
            </div>
        </li>
    @endforeach
</ol>
<p class="max-w-[80ch] text-[15px] text-pretty text-marino-800">Para el ciclo acelerado, presente en la oficina del centro su recibo y una copia de su DNI con su número de WhatsApp. Nota mínima aprobatoria: {{ InformacionDelCentro::NOTA_MINIMA }}. Informes por WhatsApp: <a href="{{ InformacionDelCentro::ENLACE_DE_WHATSAPP }}" rel="noopener" class="font-semibold text-real-600 underline underline-offset-3 hover:text-marino-900">{{ InformacionDelCentro::WHATSAPP }}</a>.</p>
