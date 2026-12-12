<?php

namespace App\Modules\Quotes\Exceptions;

use RuntimeException;

/**
 * Someone else changed the quote after this user opened it (spec 0003 R-9): nothing is written and
 * the user is asked to reload, so no revision is ever overwritten silently.
 */
final class QuoteChanged extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('The quote was changed after it was opened.');
    }
}
