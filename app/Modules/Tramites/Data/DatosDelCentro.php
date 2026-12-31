<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Data;

use App\Modules\Tramites\Models\TextosDePortada;
use App\Modules\Tramites\Support\InformacionDelCentro;

/**
 * What the home page announces of the center: what staff saved, or what the system was published with.
 *
 * @phpstan-type Programa array{nombre: string, para: string, inicio: string|null, dias: string, horario: string, duracion: string, modalidad: string, matricula: string, pension: string}
 * @phpstan-type TramiteExplicado array{grupo: string, nombre: string, para: string, requisitos: list<string>, costo: string, aviso: string|null}
 * @phpstan-type IdiomaAnunciado array{nombre: string, saludo: string, lugar: string, foto: string|null, ciclos: array{int, int, int}|null}
 */
final readonly class DatosDelCentro
{
    /**
     * @param  list<Programa>  $programas
     * @param  list<TramiteExplicado>  $tramites
     * @param  list<IdiomaAnunciado>  $idiomas
     */
    public function __construct(
        public array $programas = InformacionDelCentro::PROGRAMAS,
        public string $notaDeProgramas = InformacionDelCentro::NOTA_DE_PROGRAMAS,
        public string $whatsapp = InformacionDelCentro::WHATSAPP,
        public string $lugarDePago = InformacionDelCentro::LUGAR_DE_PAGO,
        public array $tramites = InformacionDelCentro::TRAMITES,
        public ?string $fut = null,
        public array $idiomas = InformacionDelCentro::IDIOMAS,
    ) {}

    public static function desde(TextosDePortada $textos): self
    {
        return new self(
            $textos->programas ?? InformacionDelCentro::PROGRAMAS,
            $textos->nota_programas ?? InformacionDelCentro::NOTA_DE_PROGRAMAS,
            $textos->whatsapp ?? InformacionDelCentro::WHATSAPP,
            $textos->lugar_de_pago ?? InformacionDelCentro::LUGAR_DE_PAGO,
            $textos->tramites ?? InformacionDelCentro::TRAMITES,
            $textos->fut,
            $textos->idiomas ?? InformacionDelCentro::IDIOMAS,
        );
    }

    // The published programs repeat fees, so they give way to the registered ones; the ones staff wrote are theirs to keep or hide.
    public function programasEditados(): bool
    {
        return $this->programas != InformacionDelCentro::PROGRAMAS;
    }
}
