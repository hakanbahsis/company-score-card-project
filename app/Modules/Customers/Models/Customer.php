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
     * The key two names match on: spaces around dropped, letter case folded, and the dotted and
     * dotless i treated as one letter (I, İ, ı, i → i). So "BOREAS YAPI", "boreas yapı" and
     * "Boreas Yapi" are one customer, and so are "MICROSOFT" and "Microsoft" (plan 0002 R2;
     * review round 1, M-2).
     */
    public static function keyFor(string $name): string
    {
        return str_replace('ı', 'i', mb_strtolower(str_replace(['I', 'İ'], 'i', trim($name)), 'UTF-8'));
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
