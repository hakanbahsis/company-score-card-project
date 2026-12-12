<?php

namespace App\Modules\Tenancy\Actions;

use App\Modules\Tenancy\Models\NumberSequence;
use Illuminate\Database\DatabaseManager;
use LogicException;

/**
 * Takes the next number of the current organization's counter for a key (BR-2). The counter row is
 * locked until the caller's transaction ends, so two requests never get the same number, and a
 * failed transaction gives its number back: numbers are neither repeated nor skipped.
 */
final class NextNumber
{
    public function __construct(private readonly DatabaseManager $db) {}

    public function take(string $key): int
    {
        if ($this->db->connection()->transactionLevel() === 0) {
            throw new LogicException('NextNumber must run inside the transaction that uses the number.');
        }

        $sequence = $this->locked($key);

        if ($sequence === null) {
            // The first number for this key: two requests may race to create the row; the unique
            // index lets one win and the other read it (createOrFirst), then both lock it.
            NumberSequence::query()->createOrFirst(['sequence_key' => $key], ['last_value' => 0]);
            $sequence = $this->locked($key) ?? throw new LogicException("Number sequence '$key' vanished.");
        }

        $sequence->last_value++;
        $sequence->save();

        return $sequence->last_value;
    }

    private function locked(string $key): ?NumberSequence
    {
        return NumberSequence::query()->where('sequence_key', $key)->lockForUpdate()->first();
    }
}
