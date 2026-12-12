<?php

namespace App\Modules\Tenancy\Auth;

use App\Modules\Tenancy\Scopes\OrganizationScope;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The guard must find the signed-in user before any organization context exists, so this provider
 * (and only this) reads users without the organization scope. Allowed bypass: docs/architecture.md,
 * Forbidden dependencies 3 (Tenancy module).
 */
final class TenantlessUserProvider extends EloquentUserProvider
{
    /**
     * @param  Model|null  $model
     * @return Builder<Model>
     */
    protected function newModelQuery($model = null)
    {
        return parent::newModelQuery($model)->withoutGlobalScope(OrganizationScope::class);
    }
}
