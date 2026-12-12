<?php

namespace App\Modules\Tenancy\Concerns;

use App\Modules\Tenancy\Exceptions\OrganizationMismatch;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Scopes\OrganizationScope;
use App\Modules\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Every organization-owned model uses this trait (docs/architecture.md, Forbidden dependencies 2).
 */
trait BelongsToOrganization
{
    public static function bootBelongsToOrganization(): void
    {
        static::addGlobalScope(new OrganizationScope);

        static::creating(function (Model $model): void {
            $current = app(TenantContext::class)->id();
            $given = $model->getAttribute('organization_id');

            if ($given !== null && (int) $given !== $current) {
                throw new OrganizationMismatch;
            }

            $model->setAttribute('organization_id', $current);
        });

        static::updating(function (Model $model): void {
            if ($model->isDirty('organization_id')) {
                throw new OrganizationMismatch;
            }
        });
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
