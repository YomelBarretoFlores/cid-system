@use('App\Modules\Tramites\Support\InformacionDelCentro')
<div class="grid grid-cols-[minmax(0,1fr)] gap-x-14 gap-y-12 md:grid-cols-2">
    @foreach (InformacionDelCentro::COSTOS as $grupo => $conceptos)
        <table data-revelar class="tabla-publica self-start">
            <caption class="border-b-3 border-dorado-500 pb-3 text-left font-display text-[20px] font-semibold tracking-[-0.01em]">{{ $grupo }}</caption>
            <thead class="sr-only">
                <tr><th scope="col">Concepto</th><th scope="col">Monto</th></tr>
            </thead>
            <tbody>
                @foreach ($conceptos as [$concepto, $monto])
                    <tr>
                        <td class="pl-0!">{{ $concepto }}</td>
                        <td class="pr-0! text-right font-semibold whitespace-nowrap tabular-nums">{{ $monto }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endforeach
</div>
<p class="text-[14.5px] text-marino-800/85">También puede pagar en la Tesorería del local central de la UNASAM: Av. Centenario N.° 200, Independencia, Huaraz.</p>
