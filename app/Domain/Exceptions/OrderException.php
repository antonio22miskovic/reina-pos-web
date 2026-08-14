<?php

namespace App\Domain\Exceptions;

use Exception;

/**
 * Excepción de dominio para operaciones de órdenes y pagos.
 */
class OrderException extends Exception
{
    public static function planNotFound(string $code): self
    {
        return new self(sprintf('El plan "%s" no existe o está inactivo.', $code));
    }

    public static function amountInvalid(int $amount): self
    {
        return new self(sprintf('El monto %d centavos no es válido.', $amount));
    }

    public static function currencyUnsupported(string $currency): self
    {
        return new self(sprintf('La moneda "%s" no está soportada.', $currency));
    }

    public static function gatewayUnsupported(string $gateway): self
    {
        return new self(sprintf('La pasarela "%s" no está soportada.', $gateway));
    }
}