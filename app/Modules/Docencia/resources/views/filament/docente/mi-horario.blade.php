@use('App\Shared\Ui\PaletaCiln')
<x-filament-panels::page>
    @forelse ($horarios as $horario)
        <section aria-label="Horario de {{ $horario->periodo }}" class="flex min-w-0 flex-col gap-3">
            <h2 class="titulo-formal">{{ $horario->periodo }} ({{ $horario->desde->format('d/m/Y') }} al {{ $horario->hasta->format('d/m/Y') }})</h2>
            <div class="overflow-x-auto">
                <table class="tabla-formal compacta min-w-[720px]">
                    <thead>
                        <tr>
                            <th scope="col" class="w-12 centro">N.º</th>
                            <th scope="col">Grupo</th>
                            <th scope="col">Idioma y ciclo</th>
                            <th scope="col" class="centro">Aula</th>
                            <th scope="col">Horario</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($horario->grupos as $grupo)
                            <tr>
                                <td class="centro" style="background: {{ PaletaCiln::variable($grupo->color) }}; font-weight: bold;">[{{ $grupo->numero }}]</td>
                                <td>{{ $grupo->codigo }}</td>
                                <td>{{ $grupo->curso }}</td>
                                <td class="centro">{{ $grupo->aula }}</td>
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
