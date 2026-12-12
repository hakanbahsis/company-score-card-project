<?php

namespace App\Modules\Quotes\Models;

use App\Modules\Customers\Models\Customer;
use App\Modules\Quotes\Enums\QuoteStatus;
use App\Modules\Tenancy\Concerns\BelongsToOrganization;
use Carbon\CarbonImmutable;
use Database\Factories\QuoteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $customer_id
 * @property string $number TKF-YYYY-NNN (BR-2)
 * @property int $year
 * @property int $sequence
 * @property string $title
 * @property QuoteStatus $status
 * @property CarbonImmutable $quoted_on
 * @property-read Customer $customer
 * @property-read QuoteRevision|null $latestRevision
 */
class Quote extends Model
{
    use BelongsToOrganization;

    /** @use HasFactory<QuoteFactory> */
    use HasFactory;

    /** History event of a new revision, R0 included (spec 0003 R-6); data: revision, amount (kuruş). */
    public const EVENT_REVISION_ADDED = 'quote.revision_added';

    /** @var list<string> number, status, customer and dates are set by the Action (Known traps). */
    protected $fillable = ['title'];

    protected function casts(): array
    {
        return [
            'status' => QuoteStatus::class,
            'quoted_on' => 'immutable_date',
            'year' => 'integer',
            'sequence' => 'integer',
        ];
    }

    public static function numberFor(int $year, int $sequence): string
    {
        return sprintf('TKF-%d-%03d', $year, $sequence);
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return HasMany<QuoteRevision, $this>
     */
    public function revisions(): HasMany
    {
        return $this->hasMany(QuoteRevision::class);
    }

    /**
     * The current version: its amount is the quote's amount (BR-4).
     *
     * @return HasOne<QuoteRevision, $this>
     */
    public function latestRevision(): HasOne
    {
        return $this->hasOne(QuoteRevision::class)->ofMany('revision', 'max');
    }

    protected static function newFactory(): QuoteFactory
    {
        return QuoteFactory::new();
    }
}
