<?php

namespace App\Domain\Exceptions;

use Exception;

class AdminActionException extends Exception
{
    public const REASON_MIN = 10;

    public static function reasonTooShort(int $min = self::REASON_MIN): self
    {
        return new self(sprintf('La razón debe tener al menos %d caracteres.', $min));
    }

    public static function durationTooLong(int $max): self
    {
        return new self(sprintf('La duración máxima es de %d días. Para períodos mayor, escalar a un super_admin.', $max));
    }

    public static function notSuspended(string $email): self
    {
        return new self(sprintf('El usuario %s no está suspendido.', $email));
    }
}