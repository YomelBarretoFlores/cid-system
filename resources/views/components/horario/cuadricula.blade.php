@props(['dias', 'franjas', 'pdf' => false, 'vacio'])
@use('App\Shared\Ui\PaletaCiln')
@php($fondo = fn (int $color): string => 'background: '.($pdf ? PaletaCiln::color($color) : PaletaCiln::variable($color)).';')
{{-- The week grid of the SGA "Horario personalizado", shared by the student's and the teacher's schedules: rows come from CuadriculaDelHorario. --}}
@if ($franjas === [])
    <p>{{ $vacio }}</p>
@else
    <div class="overflow-x-auto">
        <table class="tabla-formal min-w-[720px]">
            <thead>
                <tr>
                    <th style="width: 13%;">HORA</th>
                    @foreach ($dias as $dia)
                        <th>{{ mb_strtoupper($dia) }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($franjas as $franja)
                    @if ($franja->sinClases)
                        <tr><td colspan="{{ count($dias) + 1 }}" class="separador">SIN CLASES</td></tr>
                    @else
                        <tr>
                            <td class="centro" style="white-space: nowrap;">{{ $franja->horas }}</td>
                            @foreach (array_keys($dias) as $dia)
                                @php($celdas = $franja->celdas[$dia] ?? [])
                                <td class="centro" @if ($celdas !== []) style="{{ $fondo($celdas[0]->color) }}" @endif>
                                    @foreach ($celdas as $celda)
                                        {{ $celda->etiqueta() }}@if (! $loop->last)<br>@endif
                                    @endforeach
                                </td>
                            @endforeach
                        </tr>
                    @endif
                @endforeach
            </tbody>
        </table>
    </div>
@endif
