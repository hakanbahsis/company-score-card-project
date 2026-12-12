<?php

use App\Modules\Customers\Models\Customer;
use App\Modules\Quotes\Livewire\CreateQuote;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\TenantContext;
use Livewire\Livewire;

/*
| Spec 0002 UX accessibility / AC-12.
*/
const QUOTE_FIELDS = ['customerName', 'title', 'amount', 'scopeNote', 'quotedOn'];

it('labels every field, offers suggestions as a keyboard combobox and disables the button while saving', function () {
    $owner = userIn(Organization::factory()->create());

    $html = $this->actingAs($owner)->get('/teklifler/yeni')->assertOk()->getContent();

    foreach (QUOTE_FIELDS as $field) {
        expect($html)->toContain('<label for="'.$field.'"')->toContain('id="'.$field.'"');
    }
    expect($html)
        ->toContain('role="combobox"')
        ->toContain('aria-controls="customer-suggestions"')
        ->toContain('id="customer-suggestions" role="listbox"')
        ->toContain('@keydown.arrow-down.prevent')
        ->toContain('@keydown.enter')
        // Disabled only while saving, not while suggestions load (VERIFY round 1, L-2).
        ->toContain('type="submit" wire:loading.attr="disabled" wire:target="save"');

    // Labels read as labels: each starts with a capital letter (VERIFY round 1, I-3).
    foreach (['Müşteri', 'Başlık', 'Tutar', 'Kapsam notu', 'Teklif tarihi'] as $label) {
        expect($html)->toMatch('/<label [^>]*>'.preg_quote($label, '/').'/u');
    }
});

it('ties each error message to its field', function () {
    $organization = Organization::factory()->create();
    $owner = userIn($organization);
    app(TenantContext::class)->set($organization);

    $html = Livewire::actingAs($owner)->test(CreateQuote::class)
        ->set('quotedOn', '')
        ->call('save')
        ->html();

    foreach (['customerName', 'title', 'amount', 'quotedOn'] as $field) {
        expect($html)->toContain('id="'.$field.'-error"')->toContain('aria-invalid="true"');
        expect($html)->toMatch('/aria-describedby="[^"]*'.$field.'-error/');
    }
});

it('marks each suggestion as an option the keyboard can reach', function () {
    $organization = Organization::factory()->create();
    $owner = userIn($organization);
    app(TenantContext::class)->set($organization);
    Customer::query()->create(['name' => 'Boreas Yapı']);

    $html = Livewire::actingAs($owner)->test(CreateQuote::class)->set('customerName', 'bo')->html();

    expect($html)->toContain('id="customer-option-0" role="option"')->toContain('Boreas Yapı');
});
