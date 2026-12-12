<?php

namespace App\Modules\Customers\Actions;

use App\Modules\Customers\Models\Customer;

/**
 * The current organization's customers whose name starts with what was typed (spec 0002, G6).
 */
final class SuggestCustomers
{
    public const LIMIT = 8;

    /**
     * @return list<string>
     */
    public function handle(string $typed): array
    {
        $key = Customer::keyFor($typed);

        if ($key === '') {
            return [];
        }

        /** @var list<string> */
        return Customer::query()
            ->where('name_key', 'like', addcslashes($key, '\\%_').'%')
            ->orderBy('name_key')
            ->limit(self::LIMIT)
            ->pluck('name')
            ->all();
    }
}
