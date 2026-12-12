<?php

namespace App\Modules\Quotes\Policies;

use App\Modules\Access\Enums\Role;
use App\Modules\Access\Models\User;

/**
 * docs/security.md, role matrix: every role reads; Owner and Sales write quotes.
 */
final class QuotePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return in_array($user->role, [Role::Owner, Role::Sales], true);
    }
}
