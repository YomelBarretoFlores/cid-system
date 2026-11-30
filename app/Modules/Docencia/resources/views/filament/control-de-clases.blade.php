<x-filament-panels::page>
    {{ $this->table }}

    @php($noDictadas = $this->clasesNoDictadas())
    @if ($noDictadas !== [])
        <section aria-label="Clases no dictadas">
            <h2 class="titulo-formal">Clases no dictadas</h2>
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
                        @foreach ($noDictadas as $clase)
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
