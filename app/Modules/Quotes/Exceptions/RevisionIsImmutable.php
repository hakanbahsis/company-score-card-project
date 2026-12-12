<?php

namespace App\Modules\Quotes\Exceptions;

use DomainException;

/**
 * BR-4: a revision is only ever added; it is never changed or deleted.
 */
final class RevisionIsImmutable extends DomainException
{
    public function __construct()
    {
        parent::__construct('A quote revision cannot be changed or deleted.');
    }
}
