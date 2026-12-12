<?php

use App\Modules\Access\Enums\Role;
use App\Modules\Quotes\Actions\CreateDraftQuote;
use App\Modules\Quotes\Models\Quote;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;

/*
| docs/security.md role matrix; spec 0002 R-7 / AC-8: Owner and Sales write quotes, Finance and
| Viewer only read. Checked in the Action itself, whatever the screen shows.
*/
function draftQuoteInput(): array
{
    return ['customerName' => 'Boreas Yapı', 'title' => 'Teklif', 'amount' => '1.000', 'scopeNote' => null, 'quotedOn' => CreateDraftQuote::today()->toDateString()];
}

it('lets only Owner and Sales create a quote through the Action', function (Role $role, bool $allowed) {
    $organization = Organization::factory()->create();
    $user = userIn($organization, ['role' => $role]);
    app(TenantContext::class)->set($organization);

    $attempt = fn () => app(CreateDraftQuote::class)->handle($user, draftQuoteInput());

    if ($allowed) {
        $attempt();
        expect(Quote::query()->count())->toBe(1);
    } else {
        expect($attempt)->toThrow(AuthorizationException::class);
        expect(Quote::query()->count())->toBe(0);
    }
})->with([
    'Owner' => [Role::Owner, true],
    'Sales' => [Role::Sales, true],
    'Finance' => [Role::Finance, false],
    'Viewer' => [Role::Viewer, false],
]);
