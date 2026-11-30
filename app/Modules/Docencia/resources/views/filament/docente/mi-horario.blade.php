@use('App\Shared\Ui\PaletaCiln')
<x-filament-panels::page>
    @forelse ($horarios as $horario)
        <section aria-label="Horario de {{ $horario->periodo }}">
            <h2 class="titulo-formal">{{ $horario->periodo }} ({{ $horario->desde->format('d/m/Y') }} al {{ $horario->hasta->format('d/m/Y') }})</h2>
            <div class="overflow-x-auto">
                <table class="tabla-formal min-w-[720px]">
                    <thead>
                        <tr>
                            <th style="width: 48px;">N.º</th>
                            <th>GRUPO</th>
                            <th>IDIOMA Y CICLO</th>
                            <th>AULA</th>
                            <th>HORARIO</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($horario->grupos as $grupo)
                            <tr>
                                <td class="centro" style="background: {{ PaletaCiln::variable($grupo->color) }}; font-weight: bold;">[{{ $grupo->numero }}]</td>
                                <td>{{ $grupo->codigo }}</td>
                                <td>{{ $grupo->curso }}</td>
                                <td>{{ $grupo->aula }}</td>
                                <td>{{ $grupo->horario === [] ? 'Sin horario' : implode(' / ', $grupo->horario) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-horario.cuadricula :dias="$horario->dias" :franjas="$horario->franjas" vacio="Tus grupos de este periodo aún no tienen horario." />
        </section>
    @empty
        <x-filament::empty-state heading="No tienes grupos a cargo en este momento." icon="heroicon-o-calendar-days" />
    @endforelse
</x-filament-panels::page>
