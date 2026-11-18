<?php

namespace App\Exceptions;

use RuntimeException;

/** Mensajes controlados que pueden mostrarse sin revelar la respuesta del proveedor. */
class CvProcessingException extends RuntimeException
{
    public function __construct(string $message, public string $errorKey, public string $hint, public bool $retryable = false, int $code = 0)
    {
        parent::__construct($message, $code);
    }
}
