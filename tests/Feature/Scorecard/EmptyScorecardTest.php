<?php

use App\Modules\Tenancy\Models\Organization;

it('shows the organization, the user and role, four empty cards, the VAT note and only Karne in the menu (AC-7)', function () {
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

    $menuItems = $xpath->query('//*[@data-testid="main-nav"]/li');
    expect($menuItems->length)->toBe(1)
        ->and(trim($menuItems->item(0)->textContent))->toBe('Karne');
});
