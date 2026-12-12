<?php

namespace App\Modules\Quotes\Rules;

use App\Modules\Money\Exceptions\InvalidAmount;
use App\Modules\Money\Money;
use Closure;

/**
 * The amount of a revision as Money (spec 0002 R-4), checked in the same validation pass as the other
 * fields so a form shows every error at once; the message names the rule that was broken. Shared by
 * every Action that writes a revision.
 */
final class Amount
{
    public static function rule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            try {
                Money::parse((string) $value);
            } catch (InvalidAmount $e) {
                $fail(__('quotes.amount.'.$e->reason));
            }
        };
    }
}
