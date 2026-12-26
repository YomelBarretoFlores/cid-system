<?php

declare(strict_types=1);

namespace App\Shared\Support\Pdf;

final readonly class TablaLarga
{
    /**
     * @param  string  $apertura  the table tag, its heading and the opening of the body
     * @param  list<string>  $filas
     */
    public function __construct(public string $antes, public string $apertura, public array $filas, public string $cierre) {}

    /**
     * @param  list<string>  $filas
     * @param  list<float>  $anchos
     */
    public function conAnchos(array $filas, array $anchos): string
    {
        if ($filas !== [] && $anchos !== []) {
            $filas[0] = (string) preg_replace_callback('/<td\b/i', function () use (&$anchos): string {
                $ancho = array_shift($anchos);

                return $ancho === null ? '<td' : "<td width=\"{$ancho}pt\"";
            }, $filas[0]);
        }

        return implode('', $filas);
    }
}
