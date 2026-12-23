@use('App\Modules\Certificacion\Enums\EstadoFinal')
@use('App\Modules\Certificacion\Support\SiglasDeColumnas')
@use('App\Shared\Ui\Formato')
@php
    $siglas = $acta->esAncha() ? SiglasDeColumnas::de($acta->columnas()) : [];
    $conteo = fn (EstadoFinal $estado): int => count(array_filter($acta->filas, fn ($fila): bool => $fila->estadoFinal === $estado));
@endphp
<x-pdf.documento titulo="ACTA FINAL DE EVALUACIÓN" :codigo="$codigo" :numero="'Acta N.º '.$codigo" :denominacion="$denominacion ?? null">
    <table style="width: 100%; margin: -12px 0 8px;">
        <tr>
            <td style="text-align: right;">
                <span class="sans" style="border: 1px solid #24663e; color: #24663e; padding: 3px 8px; font-size: 7.5pt; font-weight: bold; letter-spacing: 1px;">CERRADA · {{ $acta->validadaEn?->setTimezone('America/Lima')->format('d/m/Y') }}</span>
            </td>
        </tr>
    </table>

    <table class="datos">
        <tr>
            <th style="width: 9%;">Idioma</th><td>{{ $acta->idioma }}</td>
            <th style="width: 11%;">Nivel / ciclo</th><td>{{ $acta->nivel->etiqueta() }} · {{ $acta->numerosDeCiclo() }}</td>
            <th style="width: 8%;">Grupo</th><td style="white-space: nowrap;">{{ $acta->grupoCodigo }}</td>
            <th style="width: 9%;">Periodo</th><td>{{ $acta->periodo }}</td>
        </tr>
        <tr>
            <th>Docente</th><td colspan="5">{{ $acta->docente }} ({{ $acta->docenteCodigo() }})</td>
            <th>Evaluación</th><td>{{ $acta->esquema }}</td>
        </tr>
    </table>

    @if ($acta->esAncha())
        <style>
            table.notas th { font-size: 5.5pt; padding: 3px 1px; }
            table.notas td { font-size: 6.5pt; padding: 3px 1px; }
        </style>
    @endif
    <table class="lista notas" style="margin-top: 10px;">
        <thead>
            <tr>
                <th class="centro">N.°</th>
                <th>Documento</th>
                <th>Apellidos y nombres</th>
                @foreach ($acta->columnas() as $componente)
                    <th class="centro">{{ $siglas[$componente->codigo] ?? $componente->nombre }}</th>
                @endforeach
                @if ($acta->esAcelerada())
                    <th class="centro">Promedio ciclo {{ Formato::romano($acta->cicloNumero) }}</th>
                    <th>En letras</th>
                    <th>Condición ciclo {{ Formato::romano($acta->cicloNumero) }}</th>
                    <th class="centro">Promedio ciclo {{ Formato::romano((int) $acta->cicloNumeroHasta) }}</th>
                    <th>En letras</th>
                    <th>Condición ciclo {{ Formato::romano((int) $acta->cicloNumeroHasta) }}</th>
                @else
                    <th class="centro">Promedio</th>
                    <th>En letras</th>
                    <th>Condición</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @foreach ($acta->filas as $fila)
                <tr>
                    <td class="centro">{{ $loop->iteration }}</td>
                    <td>{{ $fila->documento }}</td>
                    <td style="text-transform: uppercase;">{{ $fila->estudiante }}</td>
                    @foreach ($acta->columnas() as $componente)
                        <td class="centro">{{ $fila->celda($componente) }}</td>
                    @endforeach
                    <td class="centro"><strong>{{ $fila->promedio ?? '—' }}</strong></td>
                    <td>{{ Formato::notaEnLetras($fila->promedio) }}</td>
                    <td @if ($fila->estadoFinal !== EstadoFinal::Aprobado) style="font-weight: bold;" @endif>{{ $fila->estadoFinal->etiqueta() }}</td>
                    @if ($acta->esAcelerada())
                        <td class="centro"><strong>{{ $fila->promedioHasta ?? '—' }}</strong></td>
                        <td>{{ Formato::notaEnLetras($fila->promedioHasta) }}</td>
                        <td @if ($fila->estadoFinalHasta !== EstadoFinal::Aprobado) style="font-weight: bold;" @endif>{{ $fila->estadoFinalHasta?->etiqueta() }}</td>
                    @endif
                </tr>
            @endforeach
        </tbody>
    </table>

    @if ($siglas !== [])
        <p class="nota-al-pie">{{ implode('; ', array_map(fn ($componente): string => "{$siglas[$componente->codigo]}: {$componente->nombre}", $acta->columnas())) }}.</p>
    @endif

    <table style="width: 100%; margin-top: 8px;">
        <tr>
            <td style="vertical-align: top;">
                <table class="lista" style="width: auto;">
                    <tr>
                        <th>Matriculados</th><td class="centro">{{ count($acta->filas) }}</td>
                        <th>Aprobados</th><td class="centro">{{ $conteo(EstadoFinal::Aprobado) }}</td>
                        <th>Desaprobados</th><td class="centro">{{ $conteo(EstadoFinal::Desaprobado) }}</td>
                        <th>NSP</th><td class="centro">{{ $conteo(EstadoFinal::Nsp) }}</td>
                    </tr>
                </table>
            </td>
            <td class="nota-al-pie" style="text-align: right; vertical-align: top; width: 45%;">
                Escala 0 a {{ Formato::nota($acta->notaMaxima) }}; aprobatoria {{ Formato::nota($acta->notaMinimaAprobatoria) }}. NSP: sin ninguna nota registrada.
                Validada por el docente el {{ $acta->validadaEn ? Formato::fechaCorta($acta->validadaEn) : '—' }} y cerrada.
            </td>
        </tr>
    </table>

    <table style="width: 100%; margin-top: 4px; page-break-inside: avoid;">
        <tr>
            <td style="width: 90px; vertical-align: bottom;">
                @isset($qr)
                    <img src="{{ $qr }}" alt="" width="74" height="74">
                @endisset
            </td>
            <td><x-pdf.firmas :firmas="$firmas ?? []" :espacio="18" /></td>
        </tr>
    </table>
</x-pdf.documento>
