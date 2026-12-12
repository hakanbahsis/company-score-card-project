<?php

namespace Database\Factories;

use App\Modules\Customers\Models\Customer;
use App\Modules\Quotes\Enums\QuoteStatus;
use App\Modules\Quotes\Models\Quote;
use App\Modules\Quotes\Models\QuoteRevision;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;

/**
 * A draft quote, numbered in creation order; withAmount() adds its R0 revision. Needs an organization context.
 * Tests of the numbering itself go through CreateDraftQuote, not this factory.
 *
 * @extends Factory<Quote>
 */
class QuoteFactory extends Factory
{
    protected $model = Quote::class;

    private static int $sequence = 0;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // Far above the numbers CreateDraftQuote hands out in a test, so the two never collide.
        $sequence = 100_000 + ++self::$sequence;

        return [
            'customer_id' => Customer::factory(),
            'title' => fake()->sentence(4),
            'number' => Quote::numberFor(2026, $sequence),
            'year' => 2026,
            'sequence' => $sequence,
            'status' => QuoteStatus::Draft,
            'quoted_on' => '2026-06-15',
        ];
    }

    /**
     * With its R0 revision of this amount, in kuruş, dated like the quote.
     */
    public function withAmount(int $kurus): static
    {
        return $this->has(
            QuoteRevision::factory()->state(fn (array $attributes, ?Model $quote) => [
                'amount' => $kurus,
                'revised_on' => $quote instanceof Quote ? $quote->quoted_on->toDateString() : '2026-06-15',
            ]),
            'revisions',
        );
    }
}
