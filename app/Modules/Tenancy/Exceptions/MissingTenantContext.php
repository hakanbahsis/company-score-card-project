<?php

namespace App\Modules\Tenancy\Exceptions;

use RuntimeException;

final class MissingTenantContext extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('No organization context is set; organization-owned records cannot be read or written.');
    }
}
