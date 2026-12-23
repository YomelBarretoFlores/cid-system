@use('App\Modules\Certificacion\Contracts\DatosInstitucionales')
@use('App\Shared\Ui\Formato')
@use('Carbon\CarbonImmutable')
{{-- The CILN proficiency exam record of the previous system: what was examined, the grade with its date, and what the level consists of. --}}
@php
    $institucion ??= app(DatosInstitucionales::class)();
    $detalle = $documento->detalle;
    $nivel = mb_strtoupper((string) $documento->nivel?->etiqueta());
    $idioma = mb_strtoupper($documento->idioma);
    $enLetras = fn (string $nota): string => Formato::notaEnLetras($nota).' ('.Formato::nota($nota).')';
    $fecha = CarbonImmutable::parse($detalle['fecha_examen']);
    $emitido = $documento->emitido_en->setTimezone('America/Lima');
@endphp
<x-pdf.documento :titulo="trim('CONSTANCIA '.$documento->numeroOficial())" membrete="institucional" :institucion="$institucion" :denominacion="$denominacion ?? null">
    <p><strong>EL DIRECTOR DEL {{ mb_strtoupper($institucion->centro) }} DE LA {{ preg_replace('/^(UNIVERSIDAD NACIONAL)\s+(.+)$/u', '$1 "$2"', mb_strtoupper($institucion->universidad)) }}, QUIEN SUSCRIBE AL FINAL,</strong></p>

    <p style="font-size: 12pt; margin: 14px 0;"><strong>HACE CONSTAR:</strong></p>

    <p style="text-align: justify;">
        Que <strong>{{ mb_strtoupper($documento->estudiante_nombre) }}</strong>, con {{ $documento->estudiante_documento }}, ha rendido el
        <strong>Examen de Suficiencia del Idioma {{ $idioma }}, nivel {{ $nivel }}</strong>, en el {{ $institucion->centro }} de la UNASAM,
        habiendo obtenido en su examen la nota que a continuación se indica:
    </p>

    <table class="lista" style="width: 60%; margin: 14px auto;">
        <thead>
            <tr><th style="text-align: center;" colspan="2">NIVEL {{ $nivel }}</th></tr>
            <tr><th style="text-align: center;">NOTA</th><th style="text-align: center;">FECHA DEL EXAMEN</th></tr>
        </thead>
        <tbody>
            <tr><td class="centro"><strong>{{ Formato::nota($detalle['nota']) }} ({{ Formato::notaEnLetras($detalle['nota']) }})</strong></td><td class="centro">{{ $fecha->format('d/m/Y') }}</td></tr>
        </tbody>
    </table>

    <p style="text-align: justify;">
        El curso del <strong>IDIOMA {{ $idioma }}</strong>, en el <strong>NIVEL {{ $nivel }}</strong>, consta de
        {{ $enLetras((string) $detalle['ciclos_del_nivel']) }} {{ $detalle['ciclos_del_nivel'] === 1 ? 'ciclo' : 'ciclos' }}, siendo la nota mínima aprobatoria de {{ $enLetras($detalle['nota_minima']) }}.
        Hace un total de <strong>{{ $detalle['horas_del_nivel'] }}</strong> horas académicas.
    </p>

    <p style="text-align: justify;">{{ $documento->texto('cierre') }}</p>

    <p style="text-align: right; margin-top: 20px;">{{ $institucion->ciudad }}, {{ $emitido->day }} de {{ Formato::mes($emitido->month) }} de {{ $emitido->year }}</p>

    <x-pdf.firmas :firmas="$firmas ?? []" :cargos="['Director del Centro de Idiomas']" :espacio="60" />
    <x-pdf.verificacion :codigo="$documento->codigo" :qr="$qr" :url="$verificacion" :emitido-el="$emitidoEl" />
</x-pdf.documento>
