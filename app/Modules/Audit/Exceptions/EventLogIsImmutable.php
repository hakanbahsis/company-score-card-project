<?php

namespace App\Modules\Audit\Exceptions;

use LogicException;

/**
 * An EventLog entry is never changed or deleted (BR-15; docs/domain.md, Key domain invariants).
 */
final class EventLogIsImmutable extends LogicException
{
    public function __construct()
    {
        parent::__construct('An EventLog entry cannot be changed or deleted.');
    }
}
