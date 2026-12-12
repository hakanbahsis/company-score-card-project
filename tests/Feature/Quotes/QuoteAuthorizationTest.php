<?php

use App\Modules\Access\Enums\Role;
use App\Modules\Quotes\Actions\CreateDraftQuote;
use App\Modules\Quotes\Livewire\CreateQuote;
use App\Modules\Quotes\Models\Quote;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Livewire;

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

it('shows Teklif Hattı to every role and the form only to Owner and Sales (AC-8)', function (Role $role, bool $allowed) {
    $user = userIn(Organization::factory()->create(), ['role' => $role]);

    $this->actingAs($user)->get('/teklifler')->assertOk();
    $form = $this->actingAs($user)->get('/teklifler/yeni');

    if ($allowed) {
        $form->assertOk();
    } else {
        $form->assertForbidden()->assertSeeText('Bu işlem için yetkiniz yok');
    }
})->with([
    'Owner' => [Role::Owner, true],
    'Sales' => [Role::Sales, true],
    'Finance' => [Role::Finance, false],
    'Viewer' => [Role::Viewer, false],
]);

it('refuses the form component to Finance and Viewer, so nothing can be saved (AC-8)', function (Role $role) {
    $organization = Organization::factory()->create();
    $user = userIn($organization, ['role' => $role]);

    Livewire::actingAs($user)->test(CreateQuote::class)->assertForbidden();

    app(TenantContext::class)->set($organization);
    expect(Quote::query()->count())->toBe(0);
})->with([Role::Finance, Role::Viewer]);

it('sends a guest to the login page (AC-8)', function (string $url) {
    $this->get($url)->assertRedirect('/giris');
})->with(['/teklifler', '/teklifler/yeni']);
