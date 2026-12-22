<?php

declare(strict_types=1);

use App\Shared\Ui\RecursoPublico;
use Illuminate\Support\Facades\File;

it('changes the address of a public file when its content changes, so no cache serves the old one', function (): void {
    $this->app->usePublicPath($carpeta = sys_get_temp_dir().'/recurso-publico-'.uniqid());
    File::ensureDirectoryExists($carpeta);

    File::put($carpeta.'/foto.jpg', 'antes');
    $antes = RecursoPublico::url('foto.jpg');
    File::put($carpeta.'/foto.jpg', 'ahora');
    $ahora = RecursoPublico::url('foto.jpg');
    File::deleteDirectory($carpeta);

    expect($antes)->toStartWith(asset('foto.jpg').'?v=')->not->toBe($ahora)
        ->and(RecursoPublico::url('foto.jpg'))->toBe(asset('foto.jpg'));
});
