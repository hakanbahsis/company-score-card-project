<?php

use App\Modules\Access\Enums\Role;
use App\Modules\Audit\Models\EventLog;
use App\Modules\Quotes\Actions\AddRevision;
use App\Modules\Quotes\Actions\CreateDraftQuote;
use App\Modules\Quotes\Livewire\AddRevision as AddRevisionForm;
use App\Modules\Quotes\Livewire\QuoteDetail;
use App\Modules\Quotes\Models\Quote;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

/*
| BR-1; spec 0003 R-8 / AC-6: A never sees, revises or reads the history of B's quote; B's quote is
| "not found" for A, not forbidden.
*/
function twoOrganizationsWithTheSameNumber(): array
{
    $a = Organization::factory()->create();
    $b = Organization::factory()->create();
    $ownerA = userIn($a);
    $ownerB = userIn($b);
    $input = ['customerName' => 'Boreas Yapı', 'title' => 'Teklif', 'amount' => '1.000', 'scopeNote' => null, 'quotedOn' => CreateDraftQuote::today()->toDateString()];

    app(TenantContext::class)->set($a);
    $quoteA = app(CreateDraftQuote::class)->handle($ownerA, ['title' => 'A teklifi'] + $input);
    app(TenantContext::class)->set($b);
    $quoteB = app(CreateDraftQuote::class)->handle($ownerB, ['title' => 'B teklifi', 'amount' => '2.000'] + $input);
    $onlyB = app(CreateDraftQuote::class)->handle($ownerB, ['title' => 'Yalnız B'] + $input);
    app(TenantContext::class)->clear();

    return [$ownerA, $quoteA, $quoteB, $onlyB];
}

it('shows A its own quote under a number B also has, never B\'s (AC-6)', function () {
    [$ownerA, $quoteA, $quoteB] = twoOrganizationsWithTheSameNumber();
    expect($quoteA->number)->toBe($quoteB->number);

    $this->actingAs($ownerA)->get('/teklifler/'.$quoteA->number)->assertOk()
        ->assertSeeText('A teklifi')->assertDontSeeText('B teklifi')->assertDontSeeText('₺2.000');
});

it('answers 404, never 403, to every role of A for a number only B has: detail and form (AC-6, plan R9)', function (Role $role, string $suffix) {
    [$ownerA, , , $onlyB] = twoOrganizationsWithTheSameNumber();
    // Finance and Viewer may not open the form at all: a 403 here would tell them B's quote exists.
    $userA = $role === Role::Owner ? $ownerA : userIn(Organization::query()->findOrFail($ownerA->organization_id), ['role' => $role]);

    $this->actingAs($userA)->get('/teklifler/'.$onlyB->number.$suffix)
        ->assertNotFound()
        ->assertSeeText('Sayfa bulunamadı')
        ->assertSeeText('Aradığınız kayıt bulunamadı ya da kaldırılmış.')
        ->assertDontSeeText('Not Found');
})->with([
    'Owner' => [Role::Owner],
    'Finance' => [Role::Finance],
    'Viewer' => [Role::Viewer],
])->with(['detail' => [''], 'form' => ['/yeni-surum']]);

it('refuses A a revision on B\'s quote; B\'s quote, revisions and history stay as they were (AC-6)', function () {
    [$ownerA, , $quoteB] = twoOrganizationsWithTheSameNumber();
    app(TenantContext::class)->set($ownerA->organization_id);

    // Acting in A's context, B's quote is not found under the lock.
    expect(fn () => app(AddRevision::class)->handle($ownerA, $quoteB, 0, ['amount' => '5', 'scopeNote' => null, 'revisedOn' => CreateDraftQuote::today()->toDateString()]))
        ->toThrow(ModelNotFoundException::class);
    // Acting in B's context, A's user is refused.
    app(TenantContext::class)->set($quoteB->organization_id);
    expect(fn () => app(AddRevision::class)->handle($ownerA, $quoteB, 0, ['amount' => '5', 'scopeNote' => null, 'revisedOn' => CreateDraftQuote::today()->toDateString()]))
        ->toThrow(AuthorizationException::class);

    expect($quoteB->revisions()->pluck('amount')->all())->toBe([200_000])
        ->and(EventLog::query()->count())->toBe(2);
});

it('refuses an attempt to point A\'s form or detail at B\'s quote id (AC-6, plan R2)', function (string $component) {
    [$ownerA, $quoteA, $quoteB] = twoOrganizationsWithTheSameNumber();
    app(TenantContext::class)->set($ownerA->organization_id);

    expect(fn () => Livewire::actingAs($ownerA)->test($component, ['number' => $quoteA->number])->set('quoteId', $quoteB->id))
        ->toThrow(CannotUpdateLockedPropertyException::class);
})->with(['detail' => [QuoteDetail::class], 'form' => [AddRevisionForm::class]]);

it('keeps B\'s history out of A\'s detail (AC-6)', function () {
    [$ownerA, $quoteA] = twoOrganizationsWithTheSameNumber();

    $page = $this->actingAs($ownerA)->get('/teklifler/'.$quoteA->number)->assertOk();

    expect(substr_count($page->getContent(), 'data-testid="history-entry"'))->toBe(1);
    $page->assertDontSeeText('₺2.000');
    app(TenantContext::class)->set($ownerA->organization_id);
    expect(EventLog::query()->pluck('subject_id')->all())->toBe([$quoteA->id]);
});

it('refuses an attempt to change the revision the form was opened at (R-9, plan R2)', function () {
    [$ownerA, $quoteA] = twoOrganizationsWithTheSameNumber();
    app(TenantContext::class)->set($ownerA->organization_id);

    expect(fn () => Livewire::actingAs($ownerA)->test(AddRevisionForm::class, ['number' => $quoteA->number])->set('expectedRevision', 7))
        ->toThrow(CannotUpdateLockedPropertyException::class);
});
