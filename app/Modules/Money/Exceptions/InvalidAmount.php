<?php

declare(strict_types=1);

namespace App\Modules\Money\Exceptions;

use DomainException;

/**
 * An amount the user typed that is not a valid positive Turkish lira amount (spec 0002 R-4).
 * The reason says which rule it broke, so the form can show the matching message.
 */
final class InvalidAmount extends DomainException
{
    public const FORMAT = 'format';

    public const NOT_POSITIVE = 'not_positive';

    public const TOO_LARGE = 'too_large';

    private function __construct(public readonly string $reason)
    {
        parent::__construct('Invalid amount: '.$reason);
    }

    public static function format(): self
    {
        return new self(self::FORMAT);
    }

    public static function notPositive(): self
    {
        return new self(self::NOT_POSITIVE);
    }

    public static function tooLarge(): self
    {
        return new self(self::TOO_LARGE);
    }
}
