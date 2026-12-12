<?php

namespace App\Modules\Tenancy;

use App\Modules\Tenancy\Exceptions\MissingTenantContext;
use App\Modules\Tenancy\Models\Organization;

/**
 * The organization the current request (or job) acts for. Scoped per request.
 * Reading it without a value fails closed (BR-1).
 */
final class TenantContext
{
    private ?int $organizationId = null;

    public function set(Organization|int $organization): void
    {
        $this->organizationId = $organization instanceof Organization
            ? (int) $organization->getKey()
            : $organization;
    }

    public function has(): bool
    {
        return $this->organizationId !== null;
    }

    public function id(): int
    {
        if ($this->organizationId === null) {
            throw new MissingTenantContext;
        }

        return $this->organizationId;
    }

    public function clear(): void
    {
        $this->organizationId = null;
    }
}
