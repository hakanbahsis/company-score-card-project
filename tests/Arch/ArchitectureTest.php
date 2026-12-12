<?php

use App\Modules\Tenancy\Concerns\BelongsToOrganization;
use App\Modules\Tenancy\Models\Organization;
use Illuminate\Database\Eloquent\Model;

/*
| docs/architecture.md, Forbidden dependencies 2 and 3 (AC-9).
*/

/** Models that are not organization-owned: the tenant itself. Adding one is a spec decision. */
const TENANTLESS_MODELS = [Organization::class];

/*
| One expectation per forbidden class: Pest 4 does not check an array subject with toBeUsedIn
| (VERIFY round 1, H-1). Each is proven red by a deliberate break.
*/
const RAW_DATABASE_ACCESS = [
    'Illuminate\Support\Facades\DB',
    'Illuminate\Database\DatabaseManager',
    'Illuminate\Database\ConnectionInterface',
    'Illuminate\Database\ConnectionResolverInterface',
    'Illuminate\Database\Connection',
    'Illuminate\Database\Query\Builder',
];

arch('raw database access is used only in the Tenancy module')
    ->expect('App')
    ->not->toUse(RAW_DATABASE_ACCESS)
    ->ignoring('App\Modules\Tenancy');

it('makes every model under app/Modules organization-owned', function () {
    $root = dirname(__DIR__, 2);
    $models = [];

    foreach (glob($root.'/app/Modules/*/Models/*.php') ?: [] as $file) {
        $relative = substr($file, strlen($root.'/app/'), -4);
        $class = 'App\\'.str_replace('/', '\\', $relative);

        if (is_subclass_of($class, Model::class)) {
            $models[] = $class;
        }
    }

    expect($models)->not->toBeEmpty();

    foreach (array_diff($models, TENANTLESS_MODELS) as $class) {
        expect(in_array(BelongsToOrganization::class, class_uses_recursive($class), true))
            ->toBeTrue("$class must use BelongsToOrganization");
    }
});
