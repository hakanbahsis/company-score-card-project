<?php

namespace App\Modules\Access\Exceptions;

use RuntimeException;

final class TooManyLoginAttempts extends RuntimeException
{
    public function __construct(public readonly int $retryAfterSeconds)
    {
        parent::__construct('Too many login attempts.');
    }
}
