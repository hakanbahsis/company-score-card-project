<?php

declare(strict_types=1);

namespace App\Modules\Money;

use App\Modules\Money\Exceptions\InvalidAmount;

/**
 * An amount of money as a whole number of kuruş (docs/conventions.md, Data rules). Pure PHP: no
 * framework; parsing and formatting work on digits and integers only.
 */
final class Money
{
    /** 10.000.000.000 TL, the largest amount a user may enter (spec 0002 R-4). */
    public const MAX_KURUS = 1_000_000_000_000;

    private const GROUPED = '/^(?<lira>\d{1,3}(?:\.\d{3})+|\d+)(?:,(?<kurus>\d{1,2}))?$/';

    private function __construct(private readonly int $kurus) {}

    public static function fromKurus(int $kurus): self
    {
        return new self($kurus);
    }

    /**
     * Parses a Turkish lira amount as typed: `1.100.000`, `1.100.000,50`, `1100000`, ` ₺1.100.000 `.
     * Thousands separators are optional but, when present, must group by three; the decimal
     * separator is a comma with at most two digits. The amount must be above zero and at most
     * MAX_KURUS. Nothing is rounded.
     *
     * @throws InvalidAmount
     */
    public static function parse(string $input): self
    {
        $text = trim($input);

        if (str_starts_with($text, '₺')) {
            $text = trim(substr($text, strlen('₺')));
        }

        if (preg_match(self::GROUPED, $text, $parts) !== 1) {
            throw InvalidAmount::format();
        }

        // One string of digits in kuruş: the lira digits, then exactly two kuruş digits.
        $digits = ltrim(str_replace('.', '', $parts['lira']).str_pad($parts['kurus'] ?? '', 2, '0'), '0');

        // Longer than the maximum cannot fit; checked on the string, before any arithmetic.
        if (strlen($digits) > strlen((string) self::MAX_KURUS)) {
            throw InvalidAmount::tooLarge();
        }

        $total = (int) $digits;

        if ($total === 0) {
            throw InvalidAmount::notPositive();
        }

        if ($total > self::MAX_KURUS) {
            throw InvalidAmount::tooLarge();
        }

        return new self($total);
    }

    public function kurus(): int
    {
        return $this->kurus;
    }

    /**
     * The full amount for tables: `₺1.100.000`, and `₺1.100.000,50` when there are kuruş.
     */
    public function format(): string
    {
        $absolute = abs($this->kurus);
        $lira = (string) intdiv($absolute, 100);
        $kurus = $absolute % 100;

        $grouped = implode('.', array_map('strrev', array_reverse(str_split(strrev($lira), 3))));
        $text = '₺'.$grouped.($kurus === 0 ? '' : ','.str_pad((string) $kurus, 2, '0', STR_PAD_LEFT));

        return $this->kurus < 0 ? '-'.$text : $text;
    }

    public function equals(self $other): bool
    {
        return $this->kurus === $other->kurus;
    }
}
