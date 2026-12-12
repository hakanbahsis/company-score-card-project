<?php

namespace App\Modules\Tenancy\Scopes;

use App\Modules\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Limits every query of an organization-owned model to the current organization.
 * Without a context it throws instead of returning every organization's rows.
 */
final class OrganizationScope implements Scope
{
    /**
     * @param  Builder<Model>  $builder
     */
    public function apply(Builder $builder, Model $model): void
    {
        $builder->where($model->qualifyColumn('organization_id'), app(TenantContext::class)->id());
    }
}
