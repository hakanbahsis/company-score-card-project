<?php

namespace App\Modules\Tenancy\Actions;

use App\Modules\Tenancy\Models\NumberSequence;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\UniqueConstraintViolationException;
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

        // Create the counter row first if it is missing, and only then lock it. Locking a row that
        // does not exist yet takes a gap lock (REPEATABLE READ); two requests both doing that and
        // then inserting deadlock (review round 1, M-1). The existence check takes no lock. When
        // two requests both create the row, the unique index lets one win; the loser's insert is
        // undone by its savepoint, and the locking read below sees the winner's committed row
        // (a plain read would not: it reads this transaction's snapshot, as createOrFirst does).
        if (! NumberSequence::query()->where('sequence_key', $key)->exists()) {
            try {
                $this->db->connection()->transaction(
                    fn () => NumberSequence::query()->create(['sequence_key' => $key, 'last_value' => 0]),
                );
            } catch (UniqueConstraintViolationException) {
                // Another request created it first.
            }
        }

        $sequence = $this->locked($key) ?? throw new LogicException("Number sequence '$key' vanished.");

        $sequence->last_value++;
        $sequence->save();

        return $sequence->last_value;
    }

    private function locked(string $key): ?NumberSequence
    {
        return NumberSequence::query()->where('sequence_key', $key)->lockForUpdate()->first();
    }
}
