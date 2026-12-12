<?php

namespace App\Modules\Tenancy\Exceptions;

use RuntimeException;

final class OrganizationMismatch extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('A record cannot be written for an organization other than the current one.');
    }
}
