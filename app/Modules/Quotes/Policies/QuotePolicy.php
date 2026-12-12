<?php

namespace App\Modules\Quotes\Policies;

use App\Modules\Access\Enums\Role;
use App\Modules\Access\Models\User;
use App\Modules\Quotes\Enums\QuoteStatus;
use App\Modules\Quotes\Models\Quote;

/**
 * docs/security.md, role matrix: every role reads; Owner and Sales write quotes. Another
 * organization's quote never reaches a policy: the organization scope does not find it (spec 0003 R-8).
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

    public function view(User $user, Quote $quote): bool
    {
        return true;
    }

    /** Spec 0003 R-3: a new revision goes on a draft quote; other statuses come with spec 0004. */
    public function addRevision(User $user, Quote $quote): bool
    {
        // Draft is the only status until spec 0004 adds the others.
        // @phpstan-ignore identical.alwaysTrue
        return $this->create($user) && $quote->status === QuoteStatus::Draft;
    }
}
