<?php

use App\Modules\Access\Enums\Role;
use App\Modules\Customers\Models\Customer;
use App\Modules\Quotes\Models\Quote;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\TenantContext;

/*
| Spec 0002 R-6, R-9 / AC-6, AC-7, AC-10: Teklif Hattı.
*/
function listPage(string $html): DOMXPath
{
    $dom = new DOMDocument;
    @$dom->loadHTML('<?xml encoding="UTF-8">'.$html);

    return new DOMXPath($dom);
}

/**
 * @return list<list<string>>
 */
function quoteRows(DOMXPath $xpath): array
{
    $rows = [];
    foreach ($xpath->query('//*[@data-testid="quote-row"]') ?: [] as $row) {
        $cells = [];
        foreach ($xpath->query('td', $row) ?: [] as $cell) {
            $cells[] = trim($cell->textContent);
        }
        $rows[] = $cells;
    }

    return $rows;
}

it('lists number, customer, title, status, amount and date, newest first, with the VAT note (AC-6)', function () {
    $organization = Organization::factory()->create();
    $owner = userIn($organization);
    app(TenantContext::class)->set($organization);
    Quote::factory()->withAmount(110_000_000)->for(customerNamed('Boreas Yapı'))->create(['title' => 'Eski', 'quoted_on' => '2026-05-02', 'number' => 'TKF-2026-001', 'sequence' => 1]);
    Quote::factory()->withAmount(110_000_050)->for(customerNamed('Kuzey Enerji'))->create(['title' => 'Aynı gün önce', 'quoted_on' => '2026-06-15', 'number' => 'TKF-2026-002', 'sequence' => 2]);
    Quote::factory()->withAmount(5)->for(customerNamed('Vega Lojistik'))->create(['title' => 'Aynı gün sonra', 'quoted_on' => '2026-06-15', 'number' => 'TKF-2026-003', 'sequence' => 3]);
    app(TenantContext::class)->clear();

    $xpath = listPage($this->actingAs($owner)->get('/teklifler')->assertOk()->getContent());

    $headers = array_map(fn ($th) => trim($th->textContent), iterator_to_array($xpath->query('//*[@data-testid="quotes-table"]//th')));
    expect($headers)->toBe(['Numara', 'Müşteri', 'Başlık', 'Durum', 'Tutar', 'Tarih'])
        ->and(quoteRows($xpath))->toBe([
            ['TKF-2026-003', 'Vega Lojistik', 'Aynı gün sonra', 'Taslak', '₺0,05', '15.06.2026'],
            ['TKF-2026-002', 'Kuzey Enerji', 'Aynı gün önce', 'Taslak', '₺1.100.000,50', '15.06.2026'],
            ['TKF-2026-001', 'Boreas Yapı', 'Eski', 'Taslak', '₺1.100.000', '02.05.2026'],
        ])
        ->and(trim($xpath->evaluate('string(//*[@data-testid="vat-note"])')))->toBe('Tüm tutarlar KDV hariç');
});

it('shows 25 quotes a page; the 26th is on the second page (AC-6)', function () {
    $organization = Organization::factory()->create();
    $owner = userIn($organization);
    app(TenantContext::class)->set($organization);
    foreach (range(1, 26) as $day) {
        Quote::factory()->withAmount(100)->create(['quoted_on' => sprintf('2026-03-%02d', $day), 'number' => sprintf('TKF-2026-%03d', $day), 'sequence' => $day]);
    }
    app(TenantContext::class)->clear();

    $firstPage = $this->actingAs($owner)->get('/teklifler');
    $secondPage = $this->actingAs($owner)->get('/teklifler?page=2');
    $first = quoteRows(listPage($firstPage->getContent()));
    $second = quoteRows(listPage($secondPage->getContent()));

    // The paging is in Turkish, like the rest of the interface (VERIFY round 1, L-4).
    $firstPage->assertSeeText('26 tekliften 1–25 arası')->assertSeeText('Sonraki')->assertDontSeeText('Showing');
    $secondPage->assertSeeText('26 tekliften 26–26 arası')->assertSeeText('Önceki')->assertDontSeeText('results');

    expect($first)->toHaveCount(25)
        ->and($first[0][0])->toBe('TKF-2026-026')
        ->and($second)->toHaveCount(1)
        ->and($second[0][0])->toBe('TKF-2026-001');
});

it('shows the empty state, with the new-quote button for Owner and Sales (AC-7)', function (Role $role, bool $button) {
    $user = userIn(Organization::factory()->create(), ['role' => $role]);

    $xpath = listPage($this->actingAs($user)->get('/teklifler')->assertOk()->getContent());

    expect(trim($xpath->evaluate('string(//*[@data-testid="quotes-empty"])')))->toContain('Henüz teklif yok.')
        ->and($xpath->query('//*[@data-testid="new-quote"]')->length)->toBe($button ? 1 : 0)
        ->and($xpath->query('//*[@data-testid="quote-row"]')->length)->toBe(0);
})->with([
    'Owner' => [Role::Owner, true],
    'Sales' => [Role::Sales, true],
    'Finance' => [Role::Finance, false],
    'Viewer' => [Role::Viewer, false],
]);

it('has Karne and Teklif Hattı in the menu, both working, the current page marked (AC-10)', function () {
    $owner = userIn(Organization::factory()->create());

    $xpath = listPage($this->actingAs($owner)->get('/teklifler')->getContent());
    $items = $xpath->query('//*[@data-testid="main-nav"]/li/a');

    expect(array_map(fn ($a) => trim($a->textContent), iterator_to_array($items)))->toBe(['Karne', 'Teklif Hattı'])
        ->and(trim($xpath->evaluate('string(//*[@data-testid="main-nav"]//a[@aria-current="page"])')))->toBe('Teklif Hattı');

    foreach ($items as $link) {
        $this->actingAs($owner)->get($link->getAttribute('href'))->assertOk();
    }
});

function customerNamed(string $name): Customer
{
    return Customer::query()->create(['name' => $name]);
}
