@use('App\Modules\Tramites\Support\InformacionDelCentro')
<div class="flex flex-col gap-12">
    <div data-revelar class="flex flex-wrap items-center justify-between gap-6 border-l-4 border-dorado-500 bg-marino-900 p-6 text-white sm:p-8">
        <div class="flex max-w-[60ch] flex-col gap-2">
            <h3 class="font-display text-[22px] font-semibold">Formato Único de Trámite (FUT)</h3>
            <p class="text-[15px] text-pretty text-white/85">Es la solicitud para todos los trámites presenciales del centro. Descárguelo, imprímalo y llénelo con letra legible.</p>
        </div>
        <x-publico.boton variante="blanco" tamano="grande" :href="asset(InformacionDelCentro::FUT)" download>Descargar FUT (PDF)</x-publico.boton>
    </div>
    <div data-revelar class="flex flex-col gap-4">
        <h3 class="font-display text-[22px] font-semibold tracking-[-0.01em]">Cómo realizar un trámite</h3>
        <ol class="grid gap-x-8 gap-y-4 text-[15px] text-marino-800/90 sm:grid-cols-2 lg:grid-cols-4">
            @foreach (['Pague la tasa del trámite y conserve el recibo.', 'Descargue el FUT y llénelo.', 'Reúna los requisitos de la lista.', 'Presente todo en la oficina del centro, o solicítelo en línea desde el portal del estudiante.'] as $paso)
                <li class="flex gap-3 border-t border-marino-900/15 pt-4"><span class="font-display font-semibold text-real-600">{{ $loop->iteration }}.</span> {{ $paso }}</li>
            @endforeach
        </ol>
    </div>
    <div class="overflow-x-auto">
        <table class="tabla-publica min-w-[720px]">
            <caption class="sr-only">Requisitos y costo de cada trámite</caption>
            <thead>
                <tr><th scope="col">Trámite</th><th scope="col">Requisitos</th><th scope="col">Costo</th></tr>
            </thead>
            <tbody>
                @foreach (InformacionDelCentro::TRAMITES as $tramite)
                    <tr>
                        <td class="w-[32%]">
                            <span class="block font-semibold">{{ $tramite['nombre'] }}</span>
                            <span class="block text-[14px] text-pretty text-marino-800/80">{{ $tramite['para'] }}</span>
                        </td>
                        <td>
                            <ul class="list-disc pl-4 marker:text-real-600">
                                @foreach ($tramite['requisitos'] as $requisito)
                                    <li>{{ $requisito }}</li>
                                @endforeach
                            </ul>
                        </td>
                        <td class="w-[24%] font-semibold">
                            @foreach (explode(' · ', $tramite['costo']) as $costo)
                                <span class="block whitespace-nowrap">{{ $costo }}</span>
                            @endforeach
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
