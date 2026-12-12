<?php

namespace App\Modules\Audit\Models;

use App\Modules\Access\Enums\Role;
use App\Modules\Audit\Exceptions\EventLogIsImmutable;
use App\Modules\Tenancy\Concerns\BelongsToOrganization;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * One entry of the append-only history (BR-15). The actor's name and role are kept as they were when
 * it happened (plan 0003 R7), so a later rename or role change does not rewrite history.
 *
 * @property int $id
 * @property string $subject_type
 * @property int $subject_id
 * @property string $event
 * @property array<string, int|string|null> $data
 * @property int $actor_id
 * @property string $actor_name
 * @property Role $actor_role
 * @property CarbonImmutable $created_at
 */
class EventLog extends Model
{
    use BelongsToOrganization;

    public const UPDATED_AT = null;

    /** @var list<string> nothing comes from a form; RecordEvent fills every field */
    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'actor_role' => Role::class,
            'created_at' => 'immutable_datetime',
            'subject_id' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new EventLogIsImmutable);
        static::deleting(fn () => throw new EventLogIsImmutable);
    }
}
