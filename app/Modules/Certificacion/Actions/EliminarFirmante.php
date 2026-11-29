<?php

declare(strict_types=1);

namespace App\Modules\Certificacion\Actions;

use App\Modules\Certificacion\Models\Firmante;
use App\Shared\Support\Database\Transaccion;
use App\Shared\Support\Exceptions\ReglaDeNegocioIncumplida;
use Carbon\CarbonImmutable;

final readonly class EliminarFirmante
{
    public function __invoke(int $firmanteId): void
    {
        Transaccion::ejecutar(function () use ($firmanteId): void {
            $firmante = Firmante::query()->whereKey($firmanteId)->lockForUpdate()->first()
                ?? throw new ReglaDeNegocioIncumplida('Ese firmante ya no existe; actualiza la página.');

            // Documents and actas issued before signatures were frozen still read the signers in force on their date.
            if (! self::aunNoVigente($firmante)) {
                throw new ReglaDeNegocioIncumplida('Solo se puede eliminar un firmante que aún no entra en el cargo; para retirarlo, ponle la fecha «Firma hasta».');
            }

            $firmante->delete();
        });
    }

    public static function aunNoVigente(Firmante $firmante): bool
    {
        return $firmante->vigente_desde->toDateString() > CarbonImmutable::today('America/Lima')->toDateString();
    }
}
