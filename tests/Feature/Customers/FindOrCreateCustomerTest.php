<?php

use App\Modules\Customers\Actions\FindOrCreateCustomer;
use App\Modules\Customers\Actions\SuggestCustomers;
use App\Modules\Customers\Models\Customer;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\TenantContext;

/*
| Spec 0002 R-2 / AC-2 (G1, G6) and plan R2: one customer per name in an organization, matched by
| Turkish letter case and without the spaces around it.
*/
beforeEach(function () {
    app(TenantContext::class)->set(Organization::factory()->create());
});

it('finds the existing customer whatever the letter case or spaces around', function (string $typed) {
    $existing = app(FindOrCreateCustomer::class)->handle('Boreas Yapı');

    $found = app(FindOrCreateCustomer::class)->handle($typed);

    expect($found->id)->toBe($existing->id)
        ->and(Customer::query()->count())->toBe(1)
        ->and($found->name)->toBe('Boreas Yapı');
})->with([
    'same' => ['Boreas Yapı'],
    'lower case and spaces' => [' boreas yapı '],
    'upper case, Turkish dotless I' => ['BOREAS YAPI'],
    'mixed' => ['bOREAS yAPı'],
]);

it('folds the Turkish dotted capital İ to i', function () {
    $existing = app(FindOrCreateCustomer::class)->handle('İzmir Lojistik');

    expect(app(FindOrCreateCustomer::class)->handle('izmir lojistik')->id)->toBe($existing->id)
        ->and(app(FindOrCreateCustomer::class)->handle('IZMIR LOJISTIK')->id)->not->toBe($existing->id);
});

it('creates a new customer for a new name, stored without the spaces around', function () {
    $customer = app(FindOrCreateCustomer::class)->handle('  Kuzey Enerji  ');

    expect($customer->name)->toBe('Kuzey Enerji')
        ->and(Customer::query()->count())->toBe(1)
        ->and(app(FindOrCreateCustomer::class)->exists('KUZEY ENERJİ'))->toBeTrue()
        ->and(app(FindOrCreateCustomer::class)->exists('KUZEY ENERJI'))->toBeFalse()
        ->and(app(FindOrCreateCustomer::class)->exists('kuzey enerji'))->toBeTrue();
});

it('suggests the organization customers whose name starts with what was typed', function () {
    foreach (['Boreas Yapı', 'Bora Tekstil', 'Kuzey Enerji', 'boru%_dünyası'] as $name) {
        app(FindOrCreateCustomer::class)->handle($name);
    }

    expect(app(SuggestCustomers::class)->handle('BOR'))->toBe(['Bora Tekstil', 'Boreas Yapı', 'boru%_dünyası'])
        ->and(app(SuggestCustomers::class)->handle('bor%'))->toBe([])
        ->and(app(SuggestCustomers::class)->handle('boru%_'))->toBe(['boru%_dünyası'])
        ->and(app(SuggestCustomers::class)->handle('  '))->toBe([]);
});

it('suggests at most eight customers', function () {
    foreach (range(1, 10) as $n) {
        app(FindOrCreateCustomer::class)->handle("Firma $n");
    }

    expect(app(SuggestCustomers::class)->handle('firma'))->toHaveCount(SuggestCustomers::LIMIT);
});
