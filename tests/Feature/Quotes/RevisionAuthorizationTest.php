<?php

use App\Modules\Access\Enums\Role;
use App\Modules\Audit\Models\EventLog;
use App\Modules\Quotes\Actions\AddRevision;
use App\Modules\Quotes\Livewire\AddRevision as AddRevisionForm;
use App\Modules\Quotes\Models\Quote;
use App\Modules\Quotes\Models\QuoteRevision;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Livewire;

/*
| Spec 0003 R-7 / AC-5: every role reads the detail; only Owner and Sales add a revision — the button,
| the form and the Action each refuse the others.
*/
function quoteOfRole(Role $role): array
{
    $organization = Organization::factory()->create();
    $user = userIn($organization, ['role' => $role]);
    app(TenantContext::class)->set($organization);
    $quote = Quote::factory()->withAmount(110_000_000)->create();
    app(TenantContext::class)->clear();

    return [$user, $quote];
}

it('shows the detail to every role and the new-revision button only to Owner and Sales (AC-5)', function (Role $role, bool $writes) {
    [$user, $quote] = quoteOfRole($role);

    $page = $this->actingAs($user)->get('/teklifler/'.$quote->number)->assertOk();

    $writes ? $page->assertSee('data-testid="new-revision"', false) : $page->assertDontSee('data-testid="new-revision"', false);
})->with([
    'Owner' => [Role::Owner, true],
    'Sales' => [Role::Sales, true],
    'Finance' => [Role::Finance, false],
    'Viewer' => [Role::Viewer, false],
]);

it('refuses the form to Finance and Viewer with the Turkish 403 page', function (Role $role) {
    [$user, $quote] = quoteOfRole($role);

    $this->actingAs($user)->get('/teklifler/'.$quote->number.'/yeni-surum')
        ->assertForbidden()
        ->assertSeeText('Bu işlem için yetkiniz yok');
    Livewire::actingAs($user)->test(AddRevisionForm::class, ['number' => $quote->number])->assertForbidden();
})->with([Role::Finance, Role::Viewer]);

it('refuses a direct call of the Action by Finance and Viewer; nothing is written', function (Role $role) {
    [$user, $quote] = quoteOfRole($role);
    app(TenantContext::class)->set($user->organization_id);

    expect(fn () => app(AddRevision::class)->handle($user, $quote, 0, ['amount' => '1.000', 'scopeNote' => null, 'revisedOn' => now('Europe/Istanbul')->toDateString()]))
        ->toThrow(AuthorizationException::class);
    expect(QuoteRevision::query()->count())->toBe(1)
        ->and(EventLog::query()->count())->toBe(0);
})->with([Role::Finance, Role::Viewer]);

it('sends a guest from the detail and the form to the login page', function (string $suffix) {
    [, $quote] = quoteOfRole(Role::Owner);

    $this->get('/teklifler/'.$quote->number.$suffix)->assertRedirect('/giris');
})->with(['detail' => [''], 'form' => ['/yeni-surum']]);
