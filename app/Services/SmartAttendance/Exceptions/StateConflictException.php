<?php

namespace App\Services\SmartAttendance\Exceptions;

use App\Models\MovementException;
use RuntimeException;

class StateConflictException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $errorCode = 'STATE_CONFLICT',
        public readonly ?MovementException $movementException = null,
        int $code = 409,
    ) {
        parent::__construct($message, $code);
    }
}
