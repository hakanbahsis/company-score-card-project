<?php

namespace App\Modules\Quotes\Models;

use App\Modules\Money\Money;
use App\Modules\Quotes\Exceptions\RevisionIsImmutable;
use App\Modules\Tenancy\Concerns\BelongsToOrganization;
use Carbon\CarbonImmutable;
use Database\Factories\QuoteRevisionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A version of a quote: R0, R1, … Append only (BR-4; docs/conventions.md, Data rules).
 *
 * @property int $id
 * @property int $quote_id
 * @property int $revision
 * @property int $amount kuruş
 * @property string|null $scope_note
 * @property CarbonImmutable $revised_on
 */
class QuoteRevision extends Model
{
    use BelongsToOrganization;

    /** @use HasFactory<QuoteRevisionFactory> */
    use HasFactory;

    /** @var list<string> quote_id, revision and amount are set by the Action, never mass assigned. */
    protected $fillable = ['scope_note'];

    protected function casts(): array
    {
        return ['revision' => 'integer', 'amount' => 'integer', 'revised_on' => 'immutable_date'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new RevisionIsImmutable);
        static::deleting(fn () => throw new RevisionIsImmutable);
    }

    public function money(): Money
    {
        return Money::fromKurus($this->amount);
    }

    /**
     * @return BelongsTo<Quote, $this>
     */
    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    protected static function newFactory(): QuoteRevisionFactory
    {
        return QuoteRevisionFactory::new();
    }
}
