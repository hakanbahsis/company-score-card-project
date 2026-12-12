<?php

use App\Modules\Tenancy\Models\Organization;

it('shows the organization, the user and role, four empty cards, the VAT note and the menu (AC-7)', function () {
    $organization = Organization::factory()->create(['name' => 'Vega Lojistik']);
    $user = userIn($organization, ['name' => 'Aslı Demir']);

    $html = $this->actingAs($user)->get('/karne')->assertOk()->getContent();

    $dom = new DOMDocument;
    @$dom->loadHTML('<?xml encoding="UTF-8">'.$html);
    $xpath = new DOMXPath($dom);
    $text = fn (string $query): string => trim((string) $xpath->evaluate("string($query)"));

    expect($text('//*[@data-testid="organization-name"]'))->toBe('Vega Lojistik')
        ->and($text('//*[@data-testid="user-name"]'))->toBe('Aslı Demir')
        ->and($text('//*[@data-testid="user-role"]'))->toBe('Sahip')
        ->and($text('//*[@data-testid="vat-note"]'))->toBe('Tüm tutarlar KDV hariç.');

    $cards = $xpath->query('//*[@data-testid="hero-card"]');
    expect($cards->length)->toBe(4);
    foreach ($cards as $card) {
        expect($card->textContent)->toContain('Henüz veri yok');
    }

    // Spec 0002 AC-10 adds Teklif Hattı (docs/testing.md, Lists that grow).
    $menuItems = $xpath->query('//*[@data-testid="main-nav"]/li');
    expect(array_map(fn ($li) => trim($li->textContent), iterator_to_array($menuItems)))->toBe(['Karne', 'Teklif Hattı']);
});
