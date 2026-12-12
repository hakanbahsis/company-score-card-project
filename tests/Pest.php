<?php

use App\Modules\Access\Models\User;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\TenantContext;
use Illuminate\Database\Connection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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

/**
 * A second connection ("another request") and an organization it has committed, visible to both
 * (plan 0002 R4, plan 0003 R5). Every row the second connection commits for that organization is
 * removed after RefreshDatabase has rolled back (which releases any lock); the cleanup is registered
 * (through $afterRollback, the test's beforeApplicationDestroyed) before the first insert, so a
 * failed insert leaves nothing behind (review round 1, I-5).
 *
 * @return array{0: Connection, 1: int}
 */
function committedOrganization(Closure $afterRollback): array
{
    config(['database.connections.locker' => config('database.connections.mysql')]);
    $locker = DB::connection('locker');
    $organizationId = null;

    $afterRollback(function () use ($locker, &$organizationId): void {
        if ($organizationId !== null) {
            foreach (['event_logs', 'quote_revisions', 'quotes', 'customers', 'number_sequences', 'users'] as $table) {
                $locker->table($table)->where('organization_id', $organizationId)->delete();
            }
            $locker->table('organizations')->where('id', $organizationId)->delete();
        }
        DB::purge('locker');
    });

    $organizationId = (int) $locker->table('organizations')->insertGetId([
        'name' => 'Kilit A.Ş.', 'currency' => 'TRY', 'fiscal_year_start_month' => 1,
        'created_at' => now(), 'updated_at' => now(),
    ]);

    return [$locker, $organizationId];
}
