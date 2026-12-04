<?php

namespace App\Services\SmartAttendance\Exceptions;

use RuntimeException;

class PolicyViolationException extends RuntimeException
{
    public function __construct(
        public readonly string $errorCode,
        string $message,
        int $code = 403,
    ) {
        parent::__construct($message, $code);
    }
}
