<?php

declare(strict_types=1);

use App\Shared\Support\RotuloDeGrupo;

it('does not repeat the word Grupo before a code that already starts with it', function (string $codigo, string $rotulo, string $delGrupo): void {
    expect(RotuloDeGrupo::de($codigo))->toBe($rotulo)
        ->and(RotuloDeGrupo::delGrupo($codigo))->toBe($delGrupo);
})->with([
    'code named Grupo' => ['Grupo A', 'Grupo A', 'del Grupo A'],
    'lowercase grupo' => ['grupo b', 'grupo b', 'del grupo b'],
    'plain code' => ['ING-01-A', 'Grupo ING-01-A', 'del grupo ING-01-A'],
    'code starting with Grupos' => ['GrupoX', 'Grupo GrupoX', 'del grupo GrupoX'],
]);
