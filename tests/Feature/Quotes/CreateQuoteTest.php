<?php

use App\Modules\Access\Enums\Role;
use App\Modules\Access\Models\User;
use App\Modules\Customers\Models\Customer;
use App\Modules\Quotes\Actions\CreateDraftQuote;
use App\Modules\Quotes\Enums\QuoteStatus;
use App\Modules\Quotes\Models\Quote;
use App\Modules\Quotes\Models\QuoteRevision;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

/*
| Spec 0002 R-1…R-4 through the one way to create a quote (AC-1, AC-2, AC-4).
*/
function quoteActor(Role $role = Role::Owner): User
{
    $organization = Organization::factory()->create();
    $user = userIn($organization, ['role' => $role]);
    app(TenantContext::class)->set($organization);

    return $user;
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function quoteInput(array $overrides = []): array
{
    return array_merge([
        'customerName' => 'Boreas Yapı',
        'title' => 'Merkez ofis yenileme',
        'amount' => '1.100.000,50',
        'scopeNote' => 'Zemin ve aydınlatma',
        'quotedOn' => CreateDraftQuote::today()->toDateString(),
    ], $overrides);
}

it('opens a draft quote with its R0 revision for an Owner and a Sales user', function (Role $role) {
    $this->travelTo(CarbonImmutable::parse('2026-06-15 10:00', 'Europe/Istanbul'));
    $actor = quoteActor($role);

    $quote = app(CreateDraftQuote::class)->handle($actor, quoteInput());

    $quote = Quote::query()->with('latestRevision', 'customer')->findOrFail($quote->id);
    expect($quote->status)->toBe(QuoteStatus::Draft)
        ->and($quote->number)->toBe('TKF-2026-001')
        ->and($quote->title)->toBe('Merkez ofis yenileme')
        ->and($quote->quoted_on->toDateString())->toBe('2026-06-15')
        ->and($quote->customer->name)->toBe('Boreas Yapı')
        ->and($quote->revisions()->count())->toBe(1)
        ->and($quote->latestRevision?->revision)->toBe(0)
        ->and($quote->latestRevision?->amount)->toBe(110_000_050)
        ->and($quote->latestRevision?->scope_note)->toBe('Zemin ve aydınlatma');
})->with([Role::Owner, Role::Sales]);

it('links the quote to the existing customer whatever the letter case and spaces (AC-2)', function () {
    $actor = quoteActor();
    $first = app(CreateDraftQuote::class)->handle($actor, quoteInput(['customerName' => 'Boreas Yapı']));

    $second = app(CreateDraftQuote::class)->handle($actor, quoteInput(['customerName' => ' boreas YAPI ']));

    expect($second->customer_id)->toBe($first->customer_id)
        ->and(Customer::query()->count())->toBe(1);
});

it('accepts a 160-character customer name and rejects 161 (AC-2)', function () {
    $actor = quoteActor();

    app(CreateDraftQuote::class)->handle($actor, quoteInput(['customerName' => str_repeat('ş', 160)]));

    expect(fn () => app(CreateDraftQuote::class)->handle($actor, quoteInput(['customerName' => str_repeat('ğ', 161)])))
        ->toThrow(ValidationException::class);
    expect(Customer::query()->count())->toBe(1);
});

it('creates neither the quote nor a new customer when the quote cannot be created (AC-2, R-1)', function () {
    $actor = quoteActor();
    Quote::creating(fn () => throw new RuntimeException('teklif yazılamadı'));

    try {
        expect(fn () => app(CreateDraftQuote::class)->handle($actor, quoteInput(['customerName' => 'Yeni Müşteri'])))
            ->toThrow(RuntimeException::class);
    } finally {
        Quote::flushEventListeners();
    }

    expect(Customer::query()->count())->toBe(0)
        ->and(Quote::query()->count())->toBe(0)
        ->and(QuoteRevision::query()->count())->toBe(0);
});

it('rejects invalid input field by field and creates nothing (AC-4)', function (array $overrides, string $field) {
    $this->travelTo(CarbonImmutable::parse('2026-06-15 10:00', 'Europe/Istanbul'));
    $actor = quoteActor();

    try {
        app(CreateDraftQuote::class)->handle($actor, quoteInput($overrides));
        $this->fail('accepted');
    } catch (ValidationException $e) {
        expect(array_keys($e->errors()))->toBe([$field]);
    }

    expect(Quote::query()->count())->toBe(0)
        ->and(QuoteRevision::query()->count())->toBe(0)
        ->and(Customer::query()->count())->toBe(0);
})->with([
    'customer missing' => [['customerName' => ''], 'customerName'],
    'customer only spaces' => [['customerName' => '   '], 'customerName'],
    'title missing' => [['title' => ''], 'title'],
    'title 121 characters' => [['title' => str_repeat('a', 121)], 'title'],
    'amount missing' => [['amount' => ''], 'amount'],
    'amount zero' => [['amount' => '0'], 'amount'],
    'amount malformed' => [['amount' => '1.10.000'], 'amount'],
    'note 2001 characters' => [['scopeNote' => str_repeat('n', 2001)], 'scopeNote'],
    'date missing' => [['quotedOn' => ''], 'quotedOn'],
    'date tomorrow' => [['quotedOn' => '2026-06-16'], 'quotedOn'],
    'date before 2000' => [['quotedOn' => '1999-12-31'], 'quotedOn'],
    'date malformed' => [['quotedOn' => '15.06.2026'], 'quotedOn'],
]);

it('accepts the boundaries: 120-character title, 2000-character note, today and 2000-01-01 (AC-4)', function () {
    $this->travelTo(CarbonImmutable::parse('2026-06-15 10:00', 'Europe/Istanbul'));
    $actor = quoteActor();

    app(CreateDraftQuote::class)->handle($actor, quoteInput(['title' => str_repeat('a', 120), 'scopeNote' => str_repeat('n', 2000), 'quotedOn' => '2026-06-15']));
    app(CreateDraftQuote::class)->handle($actor, quoteInput(['quotedOn' => '2000-01-01', 'scopeNote' => '']));

    expect(Quote::query()->count())->toBe(2)
        ->and(QuoteRevision::query()->whereNull('scope_note')->count())->toBe(1);
});

it('takes "today" in Istanbul, not UTC (plan R6)', function () {
    // 22:30 UTC on 15 June is already 16 June in Istanbul.
    $this->travelTo(CarbonImmutable::parse('2026-06-15 22:30', 'UTC'));
    $actor = quoteActor();

    $quote = app(CreateDraftQuote::class)->handle($actor, quoteInput(['quotedOn' => '2026-06-16']));

    expect($quote->quoted_on->toDateString())->toBe('2026-06-16');
    expect(fn () => app(CreateDraftQuote::class)->handle($actor, quoteInput(['quotedOn' => '2026-06-17'])))
        ->toThrow(ValidationException::class);
});
