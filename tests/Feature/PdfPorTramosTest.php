<?php

declare(strict_types=1);

use App\Shared\Support\Pdf\DocumentoLargo;
use Spatie\LaravelPdf\Drivers\DomPdfDriver;
use Spatie\LaravelPdf\Drivers\PdfDriver;
use Spatie\LaravelPdf\Facades\Pdf;

// Helvetica keeps the text readable inside the PDF, so the test can follow every row.
/** @param list<int> $unidas rows with their two first cells merged */
function pdfDeTabla(int $filas, string $despues = '', array $unidas = []): string
{
    $cuerpo = implode('', array_map(fn (int $n): string => in_array($n, $unidas, true)
        ? "<tr><td colspan=\"2\">fila-{$n}</td></tr>"
        : "<tr><td>fila-{$n}</td><td style=\"text-align: center\">dato</td></tr>", $filas > 0 ? range(1, $filas) : []));
    $ruta = tempnam(sys_get_temp_dir(), 'ciln-pdf-').'.pdf';
    Pdf::html(<<<HTML
        <html><head><style>@page { size: A4 landscape; margin: 1cm; } body { font-family: Helvetica; font-size: 8pt; } td, th { padding: 3pt; } table { width: 100%; } .pie { position: fixed; bottom: 0; }</style></head>
        <body><h1>Inicio</h1><table data-larga><thead><tr><th>Encabezado</th><th>Dato</th></tr></thead><tbody>{$cuerpo}</tbody></table>{$despues}<div class="pie" data-fijo>Pie</div></body></html>
        HTML)->landscape()->save($ruta);
    $pdf = (string) file_get_contents($ruta);
    unlink($ruta);

    return $pdf;
}

function contenidoDelPdf(string $pdf): string
{
    preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $pdf, $flujos);

    return implode("\n", array_map(fn (string $flujo): string => (string) @gzuncompress($flujo), $flujos[1]));
}

/** @return list<string> */
function textosDelPdf(string $pdf): array
{
    preg_match_all('/\((.*?)\)\]? TJ/i', contenidoDelPdf($pdf), $textos);

    return $textos[1];
}

$paginas = fn (string $pdf): int => preg_match_all('/\/Type \/Page\b(?!s)/', $pdf);

it('prints every row of a long table once and in order, with its heading and footer on every page', function () use ($paginas): void {
    $pdf = pdfDeTabla(500, '<p>Cierre</p>');
    $textos = textosDelPdf($pdf);
    $filas = array_values(array_filter($textos, fn (string $texto): bool => str_starts_with($texto, 'fila-')));
    $total = $paginas($pdf);

    expect($filas)->toBe(array_map(fn (int $n): string => "fila-{$n}", range(1, 500)))
        ->and($total)->toBeGreaterThan(8)
        ->and(array_count_values($textos))->toMatchArray(['Inicio' => 1, 'Cierre' => 1, 'Encabezado' => $total, 'Pie' => $total]);
});

it('leaves the same pages as printing the whole table at once', function (): void {
    $porTramos = textosDelPdf(pdfDeTabla(500));
    app()->instance('laravel-pdf.driver.dompdf', new DomPdfDriver);
    app()->forgetInstance(PdfDriver::class);

    expect($porTramos)->toBe(textosDelPdf(pdfDeTabla(500)));
});

it('keeps every column in the same place on every page', function (array $unidas): void {
    preg_match_all('/BT ([\d.]+) [\d.]+ Td[^\n]*\((Encabezado|Dato)\)/', contenidoDelPdf(pdfDeTabla(500, unidas: $unidas)), $encabezados, PREG_SET_ORDER);
    $posiciones = collect($encabezados)->groupBy(2)->map(fn ($apariciones) => $apariciones->map(fn (array $aparicion): int => (int) round((float) $aparicion[1]))->unique()->values()->all());

    expect($posiciones)->toHaveKeys(['Encabezado', 'Dato'])
        ->and($posiciones['Encabezado'])->toHaveCount(1)
        ->and($posiciones['Dato'])->toHaveCount(1);
})->with(['plain rows' => [[]], 'any row may merge cells' => [range(80, 130)]]);

it('prints two long tables one after the other', function (): void {
    $otra = '<h2>Segunda</h2><table data-larga><thead><tr><th>Otro</th></tr></thead><tbody>'.implode('', array_map(fn (int $n): string => "<tr><td>otra-{$n}</td></tr>", range(1, 300))).'</tbody></table>';
    $textos = textosDelPdf(pdfDeTabla(300, $otra));
    $esperado = [...array_map(fn (int $n): string => "fila-{$n}", range(1, 300)), 'Segunda', ...array_map(fn (int $n): string => "otra-{$n}", range(1, 300))];

    expect(array_values(array_filter($textos, fn (string $texto): bool => preg_match('/^(fila-|otra-|Segunda)/', $texto) === 1)))->toBe($esperado);
});

it('does not need more memory as the table grows', function (): void {
    $medir = function (int $filas): int {
        gc_collect_cycles();
        memory_reset_peak_usage();
        $base = memory_get_usage();
        pdfDeTabla($filas);

        return memory_get_peak_usage() - $base;
    };
    $medir(10);

    expect($medir(1200))->toBeLessThan($medir(300) * 1.5);
});

it('still prints in batches when the document has several megabytes', function (): void {
    $fila = '<tr><td>'.str_repeat('texto ', 40).'</td></tr>';
    $documento = DocumentoLargo::de('<html><body><h1>Año</h1><table data-larga><thead><tr><th>A</th></tr></thead><tbody>'.str_repeat($fila, 20000).'</tbody></table><p>Fin</p></body></html>');

    expect($documento->tablas)->toHaveCount(1)
        ->and($documento->tablas[0]->filas)->toHaveCount(20000)
        ->and($documento->tablas[0]->antes)->toBe('<h1>Año</h1>')
        ->and($documento->final)->toBe('<p>Fin</p>');
});

it('prints rows so low that a whole batch fits on one page', function (): void {
    $filas = implode('', array_map(fn (int $n): string => "<tr><td>fila-{$n}</td></tr>", range(1, 400)));
    $ruta = tempnam(sys_get_temp_dir(), 'ciln-pdf-').'.pdf';
    Pdf::html("<html><head><style>@page { size: A4 portrait; margin: 1cm; } body { font-family: Helvetica; font-size: 3pt; line-height: 1; } td { padding: 0; } table { border-collapse: collapse; }</style></head><body><table data-larga><thead><tr><th>A</th></tr></thead><tbody>{$filas}</tbody></table></body></html>")->portrait()->save($ruta);
    $textos = textosDelPdf((string) file_get_contents($ruta));
    unlink($ruta);

    expect(array_values(array_filter($textos, fn (string $texto): bool => str_starts_with($texto, 'fila-'))))->toBe(array_map(fn (int $n): string => "fila-{$n}", range(1, 400)));
});
