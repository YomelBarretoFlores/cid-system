@use('App\Modules\Tramites\Support\InformacionDelCentro')
<div data-revelar class="flex flex-col gap-8">
    <dl class="grid gap-px border border-marino-900/15 bg-marino-900/15 sm:grid-cols-3">
        @foreach (['Matrícula del ciclo de diciembre' => '24 al 30 de noviembre', 'Inicio del ciclo de diciembre' => '24 de noviembre', 'Próximos ciclos' => 'Inicio de clases todos los meses'] as $dato => $valor)
            <div class="flex flex-col gap-1 border-t-3 border-dorado-500 bg-white p-5">
                <dt class="text-[13.5px] text-marino-800/80">{{ $dato }}</dt>
                <dd class="font-display text-[19px] font-semibold">{{ $valor }}</dd>
            </div>
        @endforeach
    </dl>
    <div class="overflow-x-auto">
        <table class="tabla-publica min-w-[560px]">
            <caption class="pb-3 text-left text-[14px] text-marino-800/80">Listado oficial de cursos de {{ InformacionDelCentro::MES }}.</caption>
            <thead>
                <tr><th scope="col">Nivel y ciclo</th><th scope="col">Hora</th><th scope="col">Modalidad</th></tr>
            </thead>
            @foreach (InformacionDelCentro::HORARIOS as $idioma => $grupos)
                <tbody>
                    <tr>
                        <th scope="rowgroup" colspan="3" class="bg-marino-900 px-4 py-2.5 text-left font-display text-[16px] font-semibold text-white">{{ $idioma }}</th>
                    </tr>
                    @foreach ($grupos as [$nivel, $hora, $modalidad])
                        <tr>
                            <td class="font-semibold">{{ $nivel }}</td>
                            <td class="whitespace-nowrap tabular-nums">{{ $hora }}</td>
                            <td>{{ $modalidad }}</td>
                        </tr>
                    @endforeach
                </tbody>
            @endforeach
        </table>
    </div>
</div>
