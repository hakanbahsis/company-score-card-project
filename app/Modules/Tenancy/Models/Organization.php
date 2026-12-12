<?php

namespace App\Modules\Tenancy\Models;

use Database\Factories\OrganizationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * The tenant itself; it is not organization-scoped.
 *
 * @property int $id
 * @property string $name
 * @property string $currency
 * @property int $fiscal_year_start_month
 */
class Organization extends Model
{
    /** @use HasFactory<OrganizationFactory> */
    use HasFactory;

    public const DEFAULT_CURRENCY = 'TRY';

    public const DEFAULT_FISCAL_YEAR_START_MONTH = 1;

    /** @var list<string> */
    protected $fillable = ['name'];

    /** @var array<string, mixed> */
    protected $attributes = [
        'currency' => self::DEFAULT_CURRENCY,
        'fiscal_year_start_month' => self::DEFAULT_FISCAL_YEAR_START_MONTH,
    ];

    protected function casts(): array
    {
        return ['fiscal_year_start_month' => 'integer'];
    }

    protected static function newFactory(): OrganizationFactory
    {
        return OrganizationFactory::new();
    }
}
