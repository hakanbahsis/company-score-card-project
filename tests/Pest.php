<?php

use App\Modules\Access\Models\User;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
| Known traps: if the developer's .env points at the test database, RefreshDatabase would wipe the
| database they work in. Refuse to run at all in that case.
*/
$envFile = __DIR__.'/../.env';
if (is_file($envFile)) {
    $values = Dotenv\Dotenv::parse((string) file_get_contents($envFile));
    if (($values['DB_DATABASE'] ?? null) === 'scorecard_test') {
        throw new RuntimeException('.env must not use the test database (scorecard_test).');
    }
}

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/**
 * Creates a user in the given organization without leaving a context behind.
 *
 * @param  array<string, mixed>  $attributes
 */
function userIn(Organization $organization, array $attributes = []): User
{
    $tenant = app(TenantContext::class);
    $tenant->set($organization);

    try {
        return User::factory()->create($attributes);
    } finally {
        $tenant->clear();
    }
}
