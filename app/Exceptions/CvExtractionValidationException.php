<?php

namespace App\Exceptions;

/** Diagnósticos internos: rutas y reglas, nunca valores del CV ni texto del proveedor. */
class CvExtractionValidationException extends CvProcessingException
{
    public function __construct(string $message, string $errorKey, string $hint, public readonly array $issues = [])
    {
        parent::__construct($message, $errorKey, $hint, true);
    }
}
