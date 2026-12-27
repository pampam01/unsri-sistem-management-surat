<?php

namespace App\Exceptions;

use RuntimeException;

class VersionConflictException extends RuntimeException
{
    public function __construct(string $message = 'Data sudah berubah oleh proses lain. Silakan muat ulang.')
    {
        parent::__construct($message, 409);
    }
}
