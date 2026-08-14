<?php

namespace App\Domain\Exceptions;

use App\Models\User;
use Exception;

/**
 * Excepción de dominio para violaciones de reglas de licenciamiento.
 */
class LicenseException extends Exception
{
    public static function userAlreadyHasActive(User $user): self
    {
        return new self(
            sprintf('El usuario %s ya tiene una licencia activa.', $user->email)
        );
    }

    public static function notFound(string $key): self
    {
        return new self(sprintf('No se encontró ninguna licencia con la key proporcionada.'));
    }

    public static function revoked(string $reason): self
    {
        return new self(sprintf('La licencia fue revocada: %s', $reason));
    }
}