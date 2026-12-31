<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Support;

use App\Shared\Support\Exceptions\ReglaDeNegocioIncumplida;
use finfo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

// One replaceable file of the home page, checked by its real type and kept in the public disk under a name of its own.
final readonly class ArchivoSubido
{
    /**
     * @param  array<string, string>  $extensiones  MIME type => extension
     */
    public function __construct(private string $nombre, private string $formatos, private array $extensiones, private int $maximoKb) {}

    /**
     * The path the row keeps: a new upload is stored, an empty value drops the file and anything else keeps the current one.
     */
    public function elegido(mixed $valor, ?string $actual): ?string
    {
        return match (true) {
            $valor instanceof UploadedFile => $this->guardar($valor),
            $valor === null, $valor === '', $valor === [] => null,
            default => $actual,
        };
    }

    private function guardar(UploadedFile $archivo): string
    {
        $tipo = (string) new finfo(FILEINFO_MIME_TYPE)->file($archivo->getRealPath());
        throw_unless(array_key_exists($tipo, $this->extensiones), ReglaDeNegocioIncumplida::class, "{$this->nombre} debe ser {$this->formatos}.");
        throw_if(($archivo->getSize() ?: 0) > $this->maximoKb * 1024, ReglaDeNegocioIncumplida::class, "{$this->nombre} debe pesar hasta ".($this->maximoKb / 1024).' MB.');

        $ruta = Storage::disk(FotoDePortada::DISCO)->putFileAs('portada', $archivo, Str::ulid().'.'.$this->extensiones[$tipo]);
        throw_if($ruta === false, ReglaDeNegocioIncumplida::class, 'No pudimos guardar '.Str::lcfirst($this->nombre).'. Inténtalo de nuevo.');

        return $ruta;
    }
}
