<?php

use App\Modules\Customers\Actions\FindOrCreateCustomer;
use App\Modules\Customers\Actions\SuggestCustomers;
use App\Modules\Customers\Models\Customer;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\TenantContext;

/*
| Spec 0002 R-2 / AC-2 (G1, G6), plan R2 and review round 1 M-2: one customer per name in an
| organization, matched without letter case, with the dotted and dotless i as one letter, and without
| the spaces around it.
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
    'dotted i instead of dotless' => ['Boreas Yapi'],
    'upper case with dotted İ' => ['BOREAS YAPİ'],
]);

it('treats the dotted and dotless i as one letter, so Latin names in capitals match too (M-2)', function (string $first, string $second) {
    $existing = app(FindOrCreateCustomer::class)->handle($first);

    expect(app(FindOrCreateCustomer::class)->handle($second)->id)->toBe($existing->id)
        ->and(Customer::query()->count())->toBe(1);
})->with([
    ['İzmir Lojistik', 'izmir lojistik'],
    ['İzmir Lojistik', 'IZMIR LOJISTIK'],
    ['Microsoft', 'MICROSOFT'],
    ['IBM', 'ibm'],
    ['Işık Tekstil', 'ışık tekstil'],
    ['Işık Tekstil', 'IŞIK TEKSTIL'],
]);

it('still tells different names apart', function () {
    app(FindOrCreateCustomer::class)->handle('Boreas Yapı');

    expect(app(FindOrCreateCustomer::class)->handle('Boreas Yapım')->name)->toBe('Boreas Yapım')
        ->and(Customer::query()->count())->toBe(2);
});

it('creates a new customer for a new name, stored without the spaces around', function () {
    $customer = app(FindOrCreateCustomer::class)->handle('  Kuzey Enerji  ');

    expect($customer->name)->toBe('Kuzey Enerji')
        ->and(Customer::query()->count())->toBe(1)
        ->and(app(FindOrCreateCustomer::class)->exists('KUZEY ENERJİ'))->toBeTrue()
        ->and(app(FindOrCreateCustomer::class)->exists('KUZEY ENERJI'))->toBeTrue()
        ->and(app(FindOrCreateCustomer::class)->exists('Kuzey Enerjisi'))->toBeFalse()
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
