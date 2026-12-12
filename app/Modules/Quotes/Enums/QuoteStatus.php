<?php

namespace App\Modules\Quotes\Enums;

/**
 * BR-3. Only the draft state exists until the state machine's spec adds the others.
 */
enum QuoteStatus: string
{
    case Draft = 'draft';

    public function label(): string
    {
        return __('quotes.status.'.$this->value);
    }
}
