<?php

namespace Database\Factories;

use App\Modules\Quotes\Models\QuoteRevision;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QuoteRevision>
 */
class QuoteRevisionFactory extends Factory
{
    protected $model = QuoteRevision::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'revision' => 0,
            'amount' => fake()->numberBetween(100_000, 500_000_000),
            'scope_note' => null,
            'revised_on' => '2026-06-15',
        ];
    }
}
