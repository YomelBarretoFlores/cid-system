<?php

declare(strict_types=1);

namespace App\Shared\Support\Pdf;

use Dompdf\Canvas;
use Dompdf\Dompdf;
use Dompdf\Frame;
use Spatie\LaravelPdf\Drivers\DomPdfDriver;
use Spatie\LaravelPdf\PdfOptions;

/**
 * DOMPDF keeps the whole document in memory until it prints, so a report of a thousand rows needed 260 MB.
 * Tables marked `data-larga` are printed in batches on one canvas; `data-fijo` blocks are repeated on every page.
 */
final class DomPdfPorTramos extends DomPdfDriver
{
    // Always taller than two pages, so the page a batch leaves unfinished holds nothing but its last rows.
    private const int FILAS = 120;

    #[\Override]
    public function generatePdf(string $html, ?string $headerHtml, ?string $footerHtml, PdfOptions $options): string
    {
        $documento = DocumentoLargo::de($html);

        if ($headerHtml !== null || $footerHtml !== null || ! $documento->superaLasFilas(self::FILAS)) {
            return parent::generatePdf($html, $headerHtml, $footerHtml, $options);
        }

        return $this->porTramos($documento, $options) ?? parent::generatePdf($html, $headerHtml, $footerHtml, $options);
    }

    // Null when the rows are so low that a batch fits on one page: it would never advance.
    private function porTramos(DocumentoLargo $documento, PdfOptions $options): ?string
    {
        $lienzo = null;
        $previo = '';

        foreach ($documento->tablas as $tabla) {
            $previo .= $tabla->antes.$tabla->apertura;
            $filas = $tabla->filas;
            $anchos = null;

            while (count($filas) > self::FILAS) {
                $tramo = $this->dibujar($documento->con($previo.$tabla->conAnchos(array_slice($filas, 0, self::FILAS), $anchos ?? []).$tabla->cierre), $options, $lienzo, esUltimo: false);

                if ($tramo->filasSinDibujar >= self::FILAS) {
                    return null;
                }

                $lienzo = $tramo->lienzo;
                $anchos ??= $tramo->anchos;
                $filas = array_slice($filas, self::FILAS - $tramo->filasSinDibujar);
                $previo = $tabla->apertura;
            }

            $previo .= $tabla->conAnchos($filas, $anchos ?? []).$tabla->cierre;
        }

        return (string) $this->dibujar($documento->con($previo.$documento->final), $options, $lienzo, esUltimo: true)->lienzo->output();
    }

    // The last page of a batch is not printed unless it ends the document: its rows open the next batch, on that same page.
    private function dibujar(string $html, PdfOptions $options, ?Canvas $lienzo, bool $esUltimo): TramoDibujado
    {
        $dompdf = $this->buildDompdf($html, null, null, $options);

        if ($lienzo instanceof Canvas) {
            $dompdf->setCanvas($lienzo);
            $dompdf->getFontMetrics()->setCanvas($lienzo);
        }

        $filasSinDibujar = 0;
        $anchos = [];
        $dompdf->setCallbacks([['event' => 'begin_page_render', 'f' => function (Frame $pagina) use (&$filasSinDibujar, &$anchos, $esUltimo): void {
            $filas = $this->filasDe($pagina);
            $deLaPagina = $filas === [] ? [] : $this->anchosDe($this->filaCompleta($filas));
            $anchos = count($deLaPagina) >= count($anchos) ? $deLaPagina : $anchos;

            if (! $esUltimo && $pagina === array_last($this->hijosDe($pagina->get_parent()))) {
                $filasSinDibujar = count($filas);
                $pagina->get_style()->set_prop('visibility', 'hidden');
            }
        }]]);
        $dompdf->render();
        $tramo = new TramoDibujado($dompdf->getCanvas(), $filasSinDibujar, $anchos);
        unset($dompdf);
        gc_collect_cycles();

        return $tramo;
    }

    /**
     * Rows of the last long table on the page.
     *
     * @return list<Frame>
     */
    private function filasDe(Frame $marco): array
    {
        $filas = [];

        foreach ($this->hijosDe($marco) as $hijo) {
            $encontradas = $hijo->get_style()->display === 'table-row-group' && $this->esDeTablaLarga($hijo)
                ? array_values(array_filter($this->hijosDe($hijo), fn (Frame $fila): bool => $fila->get_style()->display === 'table-row'))
                : $this->filasDe($hijo);
            $filas = $encontradas === [] ? $filas : $encontradas;
        }

        return $filas;
    }

    private function esDeTablaLarga(Frame $grupo): bool
    {
        $tabla = $grupo->get_parent()->get_node();

        return $tabla instanceof \DOMElement && $tabla->hasAttribute(DocumentoLargo::TABLA);
    }

    /**
     * The first row with the most cells, since others may merge some.
     *
     * @param  non-empty-list<Frame>  $filas
     */
    private function filaCompleta(array $filas): Frame
    {
        $celdas = array_map(fn (Frame $fila): int => count($this->hijosDe($fila)), $filas);

        return $filas[(int) array_search(max($celdas), $celdas, true)];
    }

    /**
     * Content widths in points, so every batch keeps the columns of the first one.
     *
     * @return list<float>
     */
    private function anchosDe(Frame $fila): array
    {
        return array_map(fn (Frame $celda): float => round($celda->get_content_box()['w'], 2), $this->hijosDe($fila));
    }

    /**
     * @return list<Frame>
     */
    private function hijosDe(Frame $marco): array
    {
        return array_values(array_filter(iterator_to_array($marco->get_children(), false)));
    }
}
