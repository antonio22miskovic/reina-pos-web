<?php

namespace App\Domain\Exceptions;

use Exception;

/**
 * Excepción de dominio para violaciones en el registro de usuarios.
 */
class UserRegistrationException extends Exception
{
    public static function emailAlreadyTaken(string $email): self
    {
        return new self(sprintf('El email %s ya está registrado. Inicia sesión en su lugar.', $email));
    }

    public static function passwordTooShort(int $minLength): self
    {
        return new self(sprintf('La contraseña debe tener al menos %d caracteres.', $minLength));
    }
}