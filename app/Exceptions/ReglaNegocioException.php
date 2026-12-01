<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Se lanza cuando una operación viola una regla de negocio del ERS.
 * El mensaje está pensado para mostrarse tal cual al usuario.
 */
class ReglaNegocioException extends RuntimeException
{
}
