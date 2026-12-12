<?php

use App\Modules\Money\Exceptions\InvalidAmount;
use App\Modules\Money\Money;

/*
| Spec 0002 R-4, AC-5: amounts as typed, to whole kuruş, nothing rounded.
*/
it('parses a Turkish lira amount to whole kuruş', function (string $typed, int $kurus) {
    expect(Money::parse($typed)->kurus())->toBe($kurus);
})->with([
    'grouped lira' => ['1.100.000', 110_000_000],
    'grouped with kuruş' => ['1.100.000,50', 110_000_050],
    'one kuruş, the smallest' => ['0,01', 1],
    'one digit of kuruş means tens' => ['12,5', 1_250],
    'the largest' => ['10.000.000.000', 1_000_000_000_000],
    'ungrouped' => ['1100000', 110_000_000],
    'lira sign and spaces around' => [' ₺1.100.000 ', 110_000_000],
    'lira sign then a space' => ['₺ 999', 99_900],
    'small grouped' => ['1.000', 100_000],
    'leading zeros' => ['007', 700],
    'many leading zeros, still small' => ['0000000000000001', 100],
]);

it('rejects an amount that is not a valid Turkish lira amount', function (string $typed, string $reason) {
    try {
        Money::parse($typed);
    } catch (InvalidAmount $e) {
        expect($e->reason)->toBe($reason)
            ->and($e->getMessage())->toBe('Invalid amount: '.$reason);

        return;
    }

    $this->fail("'$typed' was accepted");
})->with([
    'zero' => ['0', InvalidAmount::NOT_POSITIVE],
    'zero with kuruş' => ['0,00', InvalidAmount::NOT_POSITIVE],
    'negative' => ['-5', InvalidAmount::FORMAT],
    'three kuruş digits' => ['1.100.000,505', InvalidAmount::FORMAT],
    'one kuruş above the largest' => ['10.000.000.000,01', InvalidAmount::TOO_LARGE],
    'far above the largest' => ['999999999999999999999', InvalidAmount::TOO_LARGE],
    'letters' => ['abc', InvalidAmount::FORMAT],
    'empty' => ['', InvalidAmount::FORMAT],
    'spaces only' => ['   ', InvalidAmount::FORMAT],
    'wrong grouping' => ['1.10.000', InvalidAmount::FORMAT],
    'dot as the decimal separator' => ['1100000.50', InvalidAmount::FORMAT],
    'comma as thousands separator' => ['1,100,000', InvalidAmount::FORMAT],
    'trailing comma' => ['100,', InvalidAmount::FORMAT],
    'space inside' => ['1 100 000', InvalidAmount::FORMAT],
    'sign at the end' => ['100₺', InvalidAmount::FORMAT],
]);

it('formats the full amount, with kuruş only when there are any', function (int $kurus, string $shown) {
    expect(Money::fromKurus($kurus)->format())->toBe($shown);
})->with([
    [110_000_000, '₺1.100.000'],
    [110_000_050, '₺1.100.000,50'],
    [110_000_005, '₺1.100.000,05'],
    [1, '₺0,01'],
    [0, '₺0'],
    [99_900, '₺999'],
    [100_000, '₺1.000'],
    [1_000_000_000_000, '₺10.000.000.000'],
    [-150, '-₺1,50'],
    [-1, '-₺0,01'],
]);

it('round-trips what it formats', function (string $typed) {
    expect(Money::parse(Money::parse($typed)->format())->kurus())->toBe(Money::parse($typed)->kurus());
})->with(['1.100.000,50', '0,01', '10.000.000.000', '1.000']);

it('compares by value', function () {
    expect(Money::fromKurus(5)->equals(Money::parse('0,05')))->toBeTrue()
        ->and(Money::fromKurus(5)->equals(Money::fromKurus(6)))->toBeFalse();
});
