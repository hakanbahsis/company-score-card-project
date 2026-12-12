<?php

namespace App\Modules\Customers\Actions;

use App\Modules\Customers\Models\Customer;

/**
 * The current organization's customer with this name, created when there is none (spec 0002 R-2).
 * Safe when two requests create the same name at once: the unique key lets one win.
 */
final class FindOrCreateCustomer
{
    public function handle(string $name): Customer
    {
        return Customer::query()->createOrFirst(
            ['name_key' => Customer::keyFor($name)],
            ['name' => trim($name)],
        );
    }

    public function exists(string $name): bool
    {
        return Customer::query()->where('name_key', Customer::keyFor($name))->exists();
    }
}
