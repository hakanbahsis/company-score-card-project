<?php

namespace App\Modules\Customers\Models;

use App\Modules\Tenancy\Concerns\BelongsToOrganization;
use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A light customer card: only the name in this version (spec 0002 R-2).
 *
 * @property int $id
 * @property int $organization_id
 * @property string $name
 * @property string $name_key
 */
class Customer extends Model
{
    use BelongsToOrganization;

    /** @use HasFactory<CustomerFactory> */
    use HasFactory;

    public const NAME_MAX = 160;

    /** @var list<string> */
    protected $fillable = ['name'];

    /**
     * The key two names match on: spaces around dropped, letter case folded by Turkish rules
     * (I → ı, İ → i), so "BOREAS YAPI" and "boreas yapı" are the same customer (plan 0002, R2).
     */
    public static function keyFor(string $name): string
    {
        return mb_strtolower(str_replace(['I', 'İ'], ['ı', 'i'], trim($name)), 'UTF-8');
    }

    protected static function booted(): void
    {
        static::saving(function (Customer $customer): void {
            $customer->name = trim($customer->name);
            $customer->name_key = self::keyFor($customer->name);
        });
    }

    protected static function newFactory(): CustomerFactory
    {
        return CustomerFactory::new();
    }
}
