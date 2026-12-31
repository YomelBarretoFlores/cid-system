<?php

declare(strict_types=1);

namespace App\Modules\Academico\Filament\Resources\Periodos\Pages;

use App\Modules\Academico\Actions\AgregarPeriodoDePosgrado;
use App\Modules\Academico\Filament\Resources\Periodos\PeriodoResource;
use App\Modules\Academico\Filament\Resources\Periodos\Schemas\CamposDePosgrado;
use App\Modules\Academico\Filament\Resources\Periodos\Schemas\PeriodoForm;
use App\Shared\Support\Database\RestriccionUnica;
use App\Shared\Support\Database\Transaccion;
use App\Shared\Support\Exceptions\ReglaDeNegocioIncumplida;
use App\Shared\Support\Filament\AccionDeNegocio;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

final class CreatePeriodo extends CreateRecord
{
    #[\Override]
    protected static string $resource = PeriodoResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $propios = array_filter($data, fn (string $campo): bool => $campo !== 'con_posgrado' && ! str_starts_with($campo, PeriodoForm::PREFIJO_DE_POSGRADO), ARRAY_FILTER_USE_KEY);

        try {
            return Transaccion::ejecutar(fn (): Model => $this->crear($propios, $data), reintentar: false);
        } catch (ReglaDeNegocioIncumplida $error) {
            AccionDeNegocio::detener($error);
        } catch (UniqueConstraintViolationException $error) {
            // Another administrator created the same year and number after validation ran.
            throw RestriccionUnica::es($error, 'aca_periodos_anio_numero_tipo_unique')
                ? ValidationException::withMessages(['data.numero' => PeriodoForm::PERIODO_REPETIDO])
                : $error;
        }
    }

    /**
     * @param  array<string, mixed>  $propios
     * @param  array<string, mixed>  $data
     */
    private function crear(array $propios, array $data): Model
    {
        $periodo = parent::handleRecordCreation($propios);

        if (($data['con_posgrado'] ?? false) === true) {
            app(AgregarPeriodoDePosgrado::class)((int) $periodo->getKey(), CamposDePosgrado::datos($data, PeriodoForm::PREFIJO_DE_POSGRADO));
        }

        return $periodo;
    }

    protected function getRedirectUrl(): string
    {
        return PeriodoResource::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
