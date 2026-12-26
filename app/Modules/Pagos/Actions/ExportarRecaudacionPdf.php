<?php

declare(strict_types=1);

namespace App\Modules\Pagos\Actions;

use App\Modules\Pagos\Data\ReporteDeRecaudacion;
use App\Shared\Support\Exceptions\ReglaDeNegocioIncumplida;
use Spatie\LaravelPdf\Enums\Orientation;
use Spatie\LaravelPdf\Facades\Pdf;
use Spatie\LaravelPdf\PdfBuilder;

final readonly class ExportarRecaudacionPdf
{
    // About eight seconds of work; a longer list would keep a web process busy and nobody prints it.
    private const int FILAS_MAXIMAS = 3000;

    public function __invoke(ReporteDeRecaudacion $reporte): PdfBuilder
    {
        throw_if($reporte->operaciones > self::FILAS_MAXIMAS, ReglaDeNegocioIncumplida::class, sprintf(
            'El detalle tiene %d operaciones y el PDF admite hasta %d. Elige un rango de fechas menor o descarga el CSV.', $reporte->operaciones, self::FILAS_MAXIMAS,
        ));

        return Pdf::view('pagos::pdf.recaudacion', ['reporte' => $reporte])
            ->format('a4')
            ->orientation(Orientation::Landscape)
            ->download($reporte->nombreDeArchivo('pdf'));
    }
}
