<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown inside the registration transaction when the request cannot be accepted.
 * The controller turns this into a field-specific validation error.
 */
class RegistrationRejected extends RuntimeException
{
    public function __construct(
        public readonly string $field,
        string $message,
    ) {
        parent::__construct($message);
    }
}
