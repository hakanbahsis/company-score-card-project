<?php

use App\Modules\Access\Enums\Role;
use App\Modules\Access\Models\User;
use App\Modules\Audit\Models\EventLog;
use App\Modules\Quotes\Actions\AddRevision;
use App\Modules\Quotes\Models\Quote;
use App\Modules\Quotes\Models\QuoteRevision;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/*
| Spec 0003 R-3…R-6 / AC-2, AC-3, AC-4 through the one way to add a revision.
*/

/**
 * A draft quote with R0 of ₺1.100.000 dated 2026-06-10, in a fresh organization; "today" is
 * 2026-06-15 in Istanbul.
 *
 * @return array{0: User, 1: Quote}
 */
function draftWithR0(Role $role = Role::Owner): array
{
    test()->travelTo(CarbonImmutable::parse('2026-06-15 10:00', 'Europe/Istanbul'));
    $organization = Organization::factory()->create();
    $actor = userIn($organization, ['role' => $role, 'name' => 'Aslı Demir']);
    app(TenantContext::class)->set($organization);
    $quote = Quote::factory()->withAmount(110_000_000)->create(['quoted_on' => '2026-06-10']);

    return [$actor, $quote];
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function revisionInput(array $overrides = []): array
{
    return array_merge(['amount' => '1.050.000,50', 'scopeNote' => 'Kapsam daraldı', 'revisedOn' => '2026-06-15'], $overrides);
}

function addRevision(User $actor, Quote $quote, int $expected, array $input): QuoteRevision
{
    return app(AddRevision::class)->handle($actor, $quote, $expected, $input);
}

it('adds R1 and R2; the latest is the current amount and R0 stays as it was (AC-2)', function (Role $role) {
    [$actor, $quote] = draftWithR0($role);

    $r1 = addRevision($actor, $quote, 0, revisionInput());
    $r2 = addRevision($actor, $quote, 1, revisionInput(['amount' => '1.000.000', 'scopeNote' => null]));

    $revisions = $quote->revisions()->orderBy('revision')->get();
    expect([$r1->revision, $r2->revision])->toBe([1, 2])
        ->and($revisions->map(fn (QuoteRevision $r) => [$r->revision, $r->amount, $r->revised_on->toDateString(), $r->scope_note])->all())
        ->toBe([
            [0, 110_000_000, '2026-06-10', null],
            [1, 105_000_050, '2026-06-15', 'Kapsam daraldı'],
            [2, 100_000_000, '2026-06-15', null],
        ])
        ->and(Quote::query()->with('latestRevision')->findOrFail($quote->id)->latestRevision?->amount)->toBe(100_000_000);
})->with([Role::Owner, Role::Sales]);

it('records each revision in the history with its actor (AC-4)', function () {
    [$actor, $quote] = draftWithR0();

    addRevision($actor, $quote, 0, revisionInput());

    $entry = EventLog::query()->sole();
    expect($entry->subject_id)->toBe($quote->id)
        ->and($entry->event)->toBe(Quote::EVENT_REVISION_ADDED)
        ->and($entry->data)->toEqual(['revision' => 1, 'amount' => 105_000_050])
        ->and($entry->actor_name)->toBe('Aslı Demir')
        ->and($entry->actor_role)->toBe(Role::Owner);
});

it('rejects invalid input field by field and writes nothing (AC-3)', function (array $overrides, string $field, ?string $message) {
    [$actor, $quote] = draftWithR0();

    try {
        addRevision($actor, $quote, 0, revisionInput($overrides));
        $this->fail('the revision was accepted');
    } catch (ValidationException $e) {
        expect(array_keys($e->errors()))->toBe([$field]);
        if ($message !== null) {
            expect($e->errors()[$field][0])->toBe($message);
        }
    }

    expect(QuoteRevision::query()->count())->toBe(1)
        ->and(EventLog::query()->count())->toBe(0);
})->with([
    'empty amount' => [['amount' => ''], 'amount', 'Tutar alanı zorunludur.'],
    'zero' => [['amount' => '0'], 'amount', null],
    'negative' => [['amount' => '-5'], 'amount', null],
    'three kuruş digits' => [['amount' => '1.100.000,505'], 'amount', null],
    'above the maximum' => [['amount' => '10.000.000.000,01'], 'amount', null],
    'letters' => [['amount' => 'abc'], 'amount', null],
    'wrong grouping' => [['amount' => '1.10.000'], 'amount', null],
    'dot as decimal' => [['amount' => '1100000.50'], 'amount', null],
    '2001-character note' => [['scopeNote' => str_repeat('a', 2001)], 'scopeNote', 'Kapsam notu en fazla 2000 karakter olabilir.'],
    'tomorrow' => [['revisedOn' => '2026-06-16'], 'revisedOn', 'Sürüm tarihi 2026-06-15 veya öncesi olmalıdır.'],
    'a day before the previous revision' => [['revisedOn' => '2026-06-09'], 'revisedOn', 'Sürüm tarihi bir önceki sürümün tarihinden (10.06.2026) önce olamaz.'],
    'same amount and note as before' => [['amount' => '1.100.000', 'scopeNote' => null, 'revisedOn' => '2026-06-12'], 'amount', 'Bu sürüm bir öncekiyle aynı; tutarı ya da kapsam notunu değiştirin.'],
    'same amount, note only spaces' => [['amount' => '1.100.000', 'scopeNote' => '   '], 'amount', 'Bu sürüm bir öncekiyle aynı; tutarı ya da kapsam notunu değiştirin.'],
]);

it('accepts the boundaries: ₺0,01, ₺10.000.000.000, a 2000-character note, today and the previous date (AC-3)', function () {
    [$actor, $quote] = draftWithR0();

    addRevision($actor, $quote, 0, revisionInput(['amount' => '0,01', 'revisedOn' => '2026-06-10']));
    addRevision($actor, $quote, 1, revisionInput(['amount' => '10.000.000.000', 'scopeNote' => Str::repeat('ş', 2000), 'revisedOn' => '2026-06-15']));
    // Same amount as before with another note is a change.
    addRevision($actor, $quote, 2, revisionInput(['amount' => '10.000.000.000', 'scopeNote' => 'Yeni not']));

    expect($quote->revisions()->orderBy('revision')->pluck('amount')->all())->toBe([110_000_000, 1, 1_000_000_000_000, 1_000_000_000_000]);
});

it('takes "today" in Istanbul: after 21:00 UTC the next day is allowed (AC-3)', function () {
    [$actor, $quote] = draftWithR0();
    $this->travelTo(CarbonImmutable::parse('2026-06-15 21:30', 'UTC'));

    expect(addRevision($actor, $quote, 0, revisionInput(['revisedOn' => '2026-06-16']))->revised_on->toDateString())->toBe('2026-06-16');
});

it('writes neither revision nor history when the history entry cannot be written (AC-4)', function () {
    [$actor, $quote] = draftWithR0();
    EventLog::creating(fn () => throw new RuntimeException('geçmiş yazılamadı'));

    try {
        expect(fn () => addRevision($actor, $quote, 0, revisionInput()))->toThrow(RuntimeException::class);
    } finally {
        EventLog::flushEventListeners();
    }

    expect(QuoteRevision::query()->count())->toBe(1)
        ->and(EventLog::query()->count())->toBe(0);
});

/*
| The form (AC-2, AC-3, AC-7 on screen).
*/
it('opens the form filled from the latest revision and today, saves, and shows the detail with the new revision (AC-2)', function () {
    [$actor, $quote] = draftWithR0(Role::Sales);

    $form = Livewire\Livewire::actingAs($actor)->test(App\Modules\Quotes\Livewire\AddRevision::class, ['number' => $quote->number])
        ->assertSet('amount', '₺1.100.000')
        ->assertSet('scopeNote', '')
        ->assertSet('revisedOn', '2026-06-15');

    $form->set('amount', '1.050.000,50')->set('scopeNote', 'Kapsam daraldı')->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('quotes.show', ['number' => $quote->number]));

    app(TenantContext::class)->clear();
    $page = $this->actingAs($actor)->get('/teklifler/'.$quote->number)->assertOk();
    $page->assertSeeText('R1 sürümü eklendi.');
    $list = $this->actingAs($actor)->get('/teklifler')->assertOk();
    $list->assertSeeText('₺1.050.000,50');
});

it('keeps what was typed and shows each error under its field (AC-3)', function () {
    [$actor, $quote] = draftWithR0();

    Livewire\Livewire::actingAs($actor)->test(App\Modules\Quotes\Livewire\AddRevision::class, ['number' => $quote->number])
        ->set('amount', '')->set('scopeNote', str_repeat('a', 2001))->set('revisedOn', '2026-06-16')
        ->call('save')
        ->assertHasErrors(['amount', 'scopeNote', 'revisedOn'])
        ->assertSee('Tutar alanı zorunludur.')
        ->assertSet('scopeNote', str_repeat('a', 2001))
        ->assertSet('revisedOn', '2026-06-16');

    expect(QuoteRevision::query()->count())->toBe(1);
});

it('tells the user to reload when someone added a revision after the form was opened (AC-7)', function () {
    [$actor, $quote] = draftWithR0();
    $stale = Livewire\Livewire::actingAs($actor)->test(App\Modules\Quotes\Livewire\AddRevision::class, ['number' => $quote->number]);
    addRevision($actor, $quote, 0, revisionInput());

    $stale->set('amount', '900.000')->call('save')
        ->assertHasErrors('form')
        ->assertSee('Teklif bu arada güncellendi, sayfayı yenileyin.')
        ->assertNoRedirect();

    expect($quote->revisions()->pluck('revision')->all())->toBe([0, 1])
        ->and(EventLog::query()->count())->toBe(1);
});

it('shows the Action\'s refusals under their field and keeps what was typed (AC-3)', function (array $typed, string $field, string $message) {
    [$actor, $quote] = draftWithR0();

    $form = Livewire\Livewire::actingAs($actor)->test(App\Modules\Quotes\Livewire\AddRevision::class, ['number' => $quote->number]);
    foreach ($typed as $name => $value) {
        $form->set($name, $value);
    }
    $form->call('save')
        ->assertHasErrors([$field])
        ->assertSee($message)
        ->assertNoRedirect();
    foreach ($typed as $name => $value) {
        $form->assertSet($name, $value);
    }

    expect(QuoteRevision::query()->count())->toBe(1);
})->with([
    'same as the previous revision' => [['amount' => '1.100.000', 'scopeNote' => '', 'revisedOn' => '2026-06-12'], 'amount', 'Bu sürüm bir öncekiyle aynı; tutarı ya da kapsam notunu değiştirin.'],
    'before the previous revision' => [['amount' => '900.000', 'scopeNote' => 'Daraldı', 'revisedOn' => '2026-06-09'], 'revisedOn', 'Sürüm tarihi bir önceki sürümün tarihinden (10.06.2026) önce olamaz.'],
]);
