<?php

use App\Modules\Customers\Actions\SuggestCustomers;
use App\Modules\Customers\Models\Customer;
use App\Modules\Quotes\Actions\CreateDraftQuote;
use App\Modules\Quotes\Livewire\CreateQuote;
use App\Modules\Quotes\Models\Quote;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Exceptions\PublicPropertyNotFoundException;
use Livewire\Livewire;

/*
| BR-1; spec 0002 R-8 / AC-9: no organization sees, suggests or links another's customers or quotes.
*/
function isolationInput(string $customer): array
{
    return ['customerName' => $customer, 'title' => 'Teklif', 'amount' => '1.000', 'scopeNote' => null, 'quotedOn' => CreateDraftQuote::today()->toDateString()];
}

it('opens a new customer in A when A types the name of a customer of B', function () {
    $a = Organization::factory()->create();
    $b = Organization::factory()->create();
    $ownerA = userIn($a);
    $ownerB = userIn($b);

    app(TenantContext::class)->set($b);
    $quoteB = app(CreateDraftQuote::class)->handle($ownerB, isolationInput('Boreas Yapı'));

    app(TenantContext::class)->set($a);
    $quoteA = app(CreateDraftQuote::class)->handle($ownerA, isolationInput('Boreas Yapı'));

    expect($quoteA->customer_id)->not->toBe($quoteB->customer_id)
        ->and(Customer::query()->pluck('id')->all())->toBe([$quoteA->customer_id])
        ->and(app(SuggestCustomers::class)->handle('bor'))->toBe(['Boreas Yapı'])
        ->and(Quote::query()->pluck('id')->all())->toBe([$quoteA->id]);

    app(TenantContext::class)->set($b);
    expect(Customer::query()->pluck('id')->all())->toBe([$quoteB->customer_id])
        ->and(Quote::query()->sole()->number)->toBe('TKF-'.CreateDraftQuote::today()->format('Y').'-001');
});

it('refuses a user acting in an organization context that is not their own', function () {
    $a = Organization::factory()->create();
    $b = Organization::factory()->create();
    $ownerA = userIn($a);

    app(TenantContext::class)->set($b);

    expect(fn () => app(CreateDraftQuote::class)->handle($ownerA, isolationInput('Boreas Yapı')))
        ->toThrow(AuthorizationException::class);
    expect(Quote::query()->count())->toBe(0)
        ->and(Customer::query()->count())->toBe(0);
});

it('lists and suggests only the own organization records on screen', function () {
    $a = Organization::factory()->create();
    $b = Organization::factory()->create();
    $ownerA = userIn($a);
    $ownerB = userIn($b);
    app(TenantContext::class)->set($b);
    app(CreateDraftQuote::class)->handle($ownerB, isolationInput('Boreas Yapı'));
    app(TenantContext::class)->set($a);
    app(CreateDraftQuote::class)->handle($ownerA, isolationInput('Bora Tekstil'));
    app(TenantContext::class)->clear();

    $list = $this->actingAs($ownerA)->get('/teklifler')->assertOk();
    $list->assertSeeText('Bora Tekstil')->assertDontSeeText('Boreas Yapı');

    app(TenantContext::class)->set($a);
    Livewire::actingAs($ownerA)->test(CreateQuote::class)
        ->set('customerName', 'bor')
        ->assertSee('Bora Tekstil')
        ->assertDontSee('Boreas Yapı')
        // B's customer name is a new customer for A: the hint does not reveal that B has it (VERIFY L-3).
        ->set('customerName', 'Boreas Yapı')
        ->assertSeeHtml('data-testid="new-customer-hint"')
        ->set('customerName', 'bora tekstil')
        ->assertDontSeeHtml('data-testid="new-customer-hint"');
});

it('refuses an attempt to send a customer or quote id to the form; B stays as it was (plan R5)', function (string $property) {
    $a = Organization::factory()->create();
    $b = Organization::factory()->create();
    $ownerA = userIn($a);
    $ownerB = userIn($b);
    app(TenantContext::class)->set($b);
    $quoteB = app(CreateDraftQuote::class)->handle($ownerB, isolationInput('Boreas Yapı'));

    app(TenantContext::class)->set($a);
    expect(fn () => Livewire::actingAs($ownerA)->test(CreateQuote::class)->set($property, $quoteB->id))
        ->toThrow(PublicPropertyNotFoundException::class);

    app(TenantContext::class)->set($b);
    expect(Quote::query()->sole()->customer_id)->toBe($quoteB->customer_id)
        ->and(Customer::query()->count())->toBe(1);
})->with(['customerId', 'quoteId', 'organization_id']);
