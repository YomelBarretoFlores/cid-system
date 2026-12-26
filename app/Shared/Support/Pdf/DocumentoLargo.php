<?php

declare(strict_types=1);

namespace App\Shared\Support\Pdf;

// The HTML of a report cut at its long tables, so each batch can be printed as a small document with the same styles.
final readonly class DocumentoLargo
{
    public const string TABLA = 'data-larga';

    private const string FIJO = 'data-fijo';

    /**
     * @param  string  $inicio  everything up to the opening of the body, with the blocks repeated on every page
     * @param  list<TablaLarga>  $tablas
     */
    private function __construct(private string $inicio, public array $tablas, public string $final) {}

    public static function de(string $html): self
    {
        $cuerpo = strpos($html, '<body');
        $fin = strrpos($html, '</body>');

        if ($cuerpo === false || $fin === false) {
            return new self('', [], $html);
        }

        $cuerpo = (int) strpos($html, '>', $cuerpo) + 1;
        [$contenido, $fijos] = self::extraer(substr($html, $cuerpo, $fin - $cuerpo), 'div', self::FIJO);
        [, $tablas, $final] = self::extraer($contenido, 'table', self::TABLA);

        return new self(substr($html, 0, $cuerpo).implode('', array_column($fijos, 'elemento')), array_map(
            fn (array $tabla): TablaLarga => self::tabla($tabla['antes'], $tabla['elemento']),
            $tablas,
        ), $final);
    }

    public function superaLasFilas(int $maximo): bool
    {
        return array_any($this->tablas, fn (TablaLarga $tabla): bool => count($tabla->filas) > $maximo);
    }

    public function con(string $contenido): string
    {
        return "{$this->inicio}{$contenido}</body></html>";
    }

    /**
     * Plain searches: a year of payments is several megabytes of HTML, past the backtracking limit of a pattern.
     *
     * @return array{string, list<array{antes: string, elemento: string}>, string} the text without the elements, each one with what precedes it, and what follows the last
     */
    private static function extraer(string $html, string $etiqueta, string $marca): array
    {
        [$resto, $elementos, $desde, $buscar] = ['', [], 0, 0];

        while (($inicio = strpos($html, "<{$etiqueta}", $buscar)) !== false) {
            $buscar = (int) strpos($html, '>', $inicio) + 1;

            if (! str_contains(substr($html, $inicio, $buscar - $inicio), $marca)) {
                continue;
            }

            $buscar = (int) strpos($html, "</{$etiqueta}>", $buscar) + strlen("</{$etiqueta}>");
            $antes = substr($html, $desde, $inicio - $desde);
            $elementos[] = ['antes' => $antes, 'elemento' => substr($html, $inicio, $buscar - $inicio)];
            $resto .= $antes;
            $desde = $buscar;
        }

        $final = substr($html, $desde);

        return [$resto.$final, $elementos, $final];
    }

    private static function tabla(string $antes, string $html): TablaLarga
    {
        $cuerpo = (int) strpos($html, '<tbody>') + strlen('<tbody>');
        $fin = (int) strrpos($html, '</tbody>');
        $filas = array_slice(explode('</tr>', substr($html, $cuerpo, $fin - $cuerpo)), 0, -1);

        return new TablaLarga($antes, substr($html, 0, $cuerpo), array_map(fn (string $fila): string => "{$fila}</tr>", $filas), substr($html, $fin));
    }
}
