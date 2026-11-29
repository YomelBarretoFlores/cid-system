<?php

declare(strict_types=1);

namespace App\Modules\Pagos\Enums;

enum PermisoPago: string
{
    case Ver = 'pagos.ver';
    case Registrar = 'pagos.registrar';
    case Validar = 'pagos.validar';
    // Validate at the window a payment one registered oneself, with the original voucher in hand (otherwise another person validates it).
    case ValidarPropios = 'pagos.validar_propios';
    case Anular = 'pagos.anular';
    case Configurar = 'pagos.configurar';
    case Reportar = 'pagos.reportar';

    /**
     * @return list<string>
     */
    public static function valores(): array
    {
        return array_column(self::cases(), 'value');
    }
}
