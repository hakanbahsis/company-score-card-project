<?php

namespace App\Modules\Audit\Actions;

use App\Modules\Access\Models\User;
use App\Modules\Audit\Models\EventLog;
use App\Modules\Tenancy\Transaction;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Appends one entry to the history (BR-15). It runs only inside the transaction of the change it
 * records, so a change and its entry are written together or not at all (spec 0003 R-6).
 */
final class RecordEvent
{
    public function __construct(private readonly Transaction $transaction) {}

    /**
     * @param  array<string, int|string|null>  $data  amounts as whole kuruş (int)
     */
    public function handle(User $actor, Model $subject, string $event, array $data): EventLog
    {
        if (! $this->transaction->isOpen()) {
            throw new LogicException('RecordEvent must run inside the transaction of the change it records.');
        }

        $entry = new EventLog;
        $entry->forceFill([
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'event' => $event,
            'data' => $data,
            'actor_id' => $actor->id,
            'actor_name' => $actor->name,
            'actor_role' => $actor->role,
        ])->save();

        return $entry;
    }
}
