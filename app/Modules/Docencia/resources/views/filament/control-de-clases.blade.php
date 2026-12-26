<x-filament-panels::page>
    {{ $this->table }}

    @php($noDictadas = $this->clasesNoDictadas())
    @if ($noDictadas !== [])
        <section aria-label="Clases no dictadas">
            <h2 class="titulo-formal">Clases no dictadas</h2>
            @if (count($noDictadas) > $this::NO_DICTADAS_VISIBLES)
                <p>Se muestran las {{ $this::NO_DICTADAS_VISIBLES }} más recientes de {{ count($noDictadas) }}. Elige un periodo, un docente o un grupo para ver las demás.</p>
            @endif
            <div class="overflow-x-auto">
                <table class="tabla-formal min-w-[640px]">
                    <thead>
                        <tr>
                            <th>FECHA</th>
                            <th>HORARIO</th>
                            <th>GRUPO</th>
                            <th>DOCENTE</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach (array_slice($noDictadas, 0, $this::NO_DICTADAS_VISIBLES) as $clase)
                            <tr>
                                <td>{{ $clase->fecha->format('d/m/Y') }}</td>
                                <td>{{ $clase->horario }}</td>
                                <td>{{ $clase->grupo }}</td>
                                <td>{{ $clase->docente }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</x-filament-panels::page>
