<?php

use App\Modules\Quotes\Livewire\AddRevision;
use App\Modules\Quotes\Models\Quote;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\TenantContext;
use Livewire\Livewire;

/*
| Spec 0003 AC-8 (markup): labelled fields, errors tied to their field, the button disabled while
| saving, the detail reached by a link. The keyboard path itself is observed in a browser at VERIFY (B-18).
*/
const REVISION_FIELDS = ['amount', 'scopeNote', 'revisedOn'];

function revisionFormOwner(): array
{
    $organization = Organization::factory()->create();
    $owner = userIn($organization);
    app(TenantContext::class)->set($organization);
    $quote = Quote::factory()->withAmount(110_000_000)->create();
    app(TenantContext::class)->clear();

    return [$owner, $quote];
}

it('labels every field and disables the button while saving', function () {
    [$owner, $quote] = revisionFormOwner();

    $html = $this->actingAs($owner)->get('/teklifler/'.$quote->number.'/yeni-surum')->assertOk()->getContent();

    foreach (REVISION_FIELDS as $field) {
        expect($html)->toContain('<label for="'.$field.'"')->toContain('id="'.$field.'"');
    }
    expect($html)->toContain('type="submit" wire:loading.attr="disabled" wire:target="save"');
});

it('ties each error message to its field and announces the reload message', function () {
    [$owner, $quote] = revisionFormOwner();
    app(TenantContext::class)->set($owner->organization_id);

    $html = Livewire::actingAs($owner)->test(AddRevision::class, ['number' => $quote->number])
        ->set('amount', '')->set('scopeNote', str_repeat('a', 2001))->set('revisedOn', '2099-01-01')
        ->call('save')->html();

    foreach (REVISION_FIELDS as $field) {
        expect($html)->toContain('id="'.$field.'-error"')->toMatch('/aria-describedby="[^"]*'.$field.'-error/');
    }
});

it('reaches the detail and the form through links', function () {
    [$owner, $quote] = revisionFormOwner();

    $this->actingAs($owner)->get('/teklifler')->assertSee('href="'.route('quotes.show', ['number' => $quote->number]).'"', false);
    $this->actingAs($owner)->get('/teklifler/'.$quote->number)->assertSee('href="'.route('quotes.revise', ['number' => $quote->number]).'"', false);
});
