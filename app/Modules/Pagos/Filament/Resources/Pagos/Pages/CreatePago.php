<?php

declare(strict_types=1);

namespace App\Modules\Pagos\Filament\Resources\Pagos\Pages;

use App\Modules\Academico\Enums\NivelCurricular;
use App\Modules\Pagos\Actions\RegistrarPago;
use App\Modules\Pagos\Actions\ValidarPago;
use App\Modules\Pagos\Data\RegistroDePago;
use App\Modules\Pagos\Filament\Resources\Pagos\PagoResource;
use App\Modules\Pagos\Models\Pago;
use App\Modules\Pagos\Support\AlertasDePago;
use App\Shared\Support\Exceptions\ReglaDeNegocioIncumplida;
use App\Shared\Support\Filament\AccionDeNegocio;
use Carbon\CarbonImmutable;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;

final class CreatePago extends CreateRecord
{
    #[\Override]
    protected static string $resource = PagoResource::class;

    #[\Override]
    protected static ?string $title = 'Registrar pago';

    #[\Override]
    protected static bool $canCreateAnother = false;

    private bool $validado = false;

    // The person page opens this form with the payer already chosen.
    protected function afterFill(): void
    {
        $persona = request()->query('persona');

        if (is_string($persona) && ctype_digit($persona)) {
            $this->data['persona_id'] = (int) $persona;
        }
    }

    /**
     * @param  array{persona_id: int|string, concepto_id: int|string, medio_pago_id: int|string, numero_operacion: string, fecha_pago: string, monto: int|float|string, recibo: UploadedFile, nivel?: string|null, programa_id?: int|string|null, validar_ahora?: bool}  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $registro = new RegistroDePago(
            personaId: (int) $data['persona_id'],
            conceptoId: (int) $data['concepto_id'],
            medioPagoId: (int) $data['medio_pago_id'],
            numeroOperacion: $data['numero_operacion'],
            fechaPago: CarbonImmutable::parse($data['fecha_pago']),
            monto: (string) $data['monto'],
            nivel: NivelCurricular::tryFrom((string) ($data['nivel'] ?? '')),
            programaId: is_numeric($data['programa_id'] ?? null) ? (int) $data['programa_id'] : null,
        );

        try {
            $pago = app(RegistrarPago::class)($registro, $data['recibo'], AccionDeNegocio::usuario());
        } catch (ReglaDeNegocioIncumplida $error) {
            AccionDeNegocio::notificarError($error);

            throw new Halt($error->getMessage(), $error->getCode(), $error);
        }

        return ($data['validar_ahora'] ?? false) === true ? $this->validarAhora($pago) : $pago;
    }

    // The payment is already saved; with a warning to review (the alerts the payment page shows) or a failed validation it stays pending and the reason is shown.
    private function validarAhora(Pago $pago): Pago
    {
        $alertas = AlertasDePago::de($pago);

        if ($alertas !== []) {
            $this->avisarPendiente(implode(' ', $alertas).' Revísalo y valídalo desde su ficha.');

            return $pago;
        }

        try {
            $validado = app(ValidarPago::class)($pago->id, AccionDeNegocio::usuario(), boletaOriginalVerificada: true);
            $this->validado = true;

            return $validado;
        } catch (ReglaDeNegocioIncumplida $error) {
            $this->avisarPendiente($error->getMessage().' Valídalo desde su ficha.');

            return $pago;
        }
    }

    private function avisarPendiente(string $motivo): void
    {
        Notification::make()->warning()->title('El pago quedó pendiente')->body($motivo)->persistent()->send();
    }

    protected function getCreatedNotificationTitle(): string
    {
        return $this->validado ? 'Pago registrado y validado' : 'Pago registrado';
    }

    protected function getRedirectUrl(): string
    {
        return PagoResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
