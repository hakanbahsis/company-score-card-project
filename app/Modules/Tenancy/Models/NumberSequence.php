<?php

namespace App\Modules\Tenancy\Models;

use App\Modules\Tenancy\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;

/**
 * One counter per organization and key, for human-readable numbers such as TKF-YYYY-NNN
 * (docs/conventions.md, Data rules). Only NextNumber writes it.
 *
 * @property int $id
 * @property int $organization_id
 * @property string $sequence_key
 * @property int $last_value
 */
class NumberSequence extends Model
{
    use BelongsToOrganization;

    /** @var list<string> */
    protected $fillable = ['sequence_key', 'last_value'];

    protected function casts(): array
    {
        return ['last_value' => 'integer'];
    }
}
