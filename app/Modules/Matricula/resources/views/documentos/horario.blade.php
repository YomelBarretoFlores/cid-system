@use('App\Shared\Ui\PaletaCiln')
@php($fondo = fn (int $color): string => 'background: '.($pdf ? PaletaCiln::color($color) : PaletaCiln::variable($color)).';')
{{-- One body for the PDF, the print view and the reports page, laid out like the SGA "Horario personalizado". --}}
<h2 class="titulo-formal">Cursos y docentes</h2>
<div class="overflow-x-auto">
    <table class="tabla-formal min-w-[720px]">
        <tbody>
            @foreach ($horario->grupos as $grupo)
                <tr>
                    <td rowspan="2" class="centro" style="{{ $fondo($grupo->color) }} width: 32px; font-weight: bold;">[{{ $grupo->numero }}]</td>
                    <td colspan="8" style="font-weight: bold;">{{ mb_strtoupper("{$grupo->idioma} · Ciclo {$grupo->cicloNumero} ({$grupo->nivel})") }}</td>
                </tr>
                <tr>
                    <td style="font-weight: bold;">Grupo</td>
                    <td>{{ $grupo->codigo }}</td>
                    <td style="font-weight: bold;">Docente</td>
                    <td>{{ $grupo->docente }}</td>
                    <td style="font-weight: bold;">Aula</td>
                    <td>
                        {{ $grupo->lugar() }}
                        @if ($grupo->enlaceVirtual !== null)
                            <br><a href="{{ $grupo->enlaceVirtual }}" target="_blank" rel="noopener noreferrer" class="enlace break-all">{{ $grupo->enlaceVirtual }}</a>
                        @elseif ($grupo->enLinea)
                            <br>El docente comparte el enlace de cada clase.
                        @endif
                    </td>
                    <td style="font-weight: bold;">Modalidad</td>
                    <td>{{ $grupo->modalidad }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<h2 class="titulo-formal">Mi horario</h2>
<x-horario.cuadricula :dias="$horario->dias" :franjas="$horario->franjas" :pdf="$pdf" vacio="No tiene clases programadas en este periodo." />
