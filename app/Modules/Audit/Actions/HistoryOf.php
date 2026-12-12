<?php

namespace App\Modules\Audit\Actions;

use App\Modules\Audit\Models\EventLog;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * The history of one record, newest first (spec 0003 R-6), within the current organization.
 */
final class HistoryOf
{
    /**
     * @return Collection<int, EventLog>
     */
    public function handle(Model $subject): Collection
    {
        return EventLog::query()
            ->where('subject_type', $subject->getMorphClass())
            ->where('subject_id', $subject->getKey())
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
    }
}
