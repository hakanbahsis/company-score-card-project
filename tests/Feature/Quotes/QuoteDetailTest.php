<?php

use App\Modules\Access\Enums\Role;
use App\Modules\Quotes\Actions\AddRevision;
use App\Modules\Quotes\Actions\CreateDraftQuote;
use App\Modules\Quotes\Models\Quote;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\TenantContext;
use Carbon\CarbonImmutable;

/*
| Spec 0003 R-1, R-2, R-6 / AC-1: the quote detail, reached from Teklif Hattı.
*/
function detailPage(string $html): DOMXPath
{
    $dom = new DOMDocument;
    @$dom->loadHTML('<?xml encoding="UTF-8">'.$html);

    return new DOMXPath($dom);
}

/** @return list<string> */
function texts(DOMXPath $xpath, string $testId): array
{
    $found = [];
    foreach ($xpath->query('//*[@data-testid="'.$testId.'"]') ?: [] as $node) {
        $found[] = trim((string) preg_replace('/\s+/u', ' ', $node->textContent));
    }

    return $found;
}

it('goes from Teklif Hattı to the detail with its revisions, newest first, and its history (AC-1)', function () {
    $this->travelTo(CarbonImmutable::parse('2026-06-15 10:05', 'Europe/Istanbul'));
    $organization = Organization::factory()->create();
    $owner = userIn($organization, ['name' => 'Aslı Demir', 'role' => Role::Owner]);
    app(TenantContext::class)->set($organization);
    $quote = app(CreateDraftQuote::class)->handle($owner, [
        'customerName' => 'Boreas Yapı', 'title' => 'Merkez ofis', 'amount' => '1.100.000', 'scopeNote' => 'İlk kapsam', 'quotedOn' => '2026-06-10',
    ]);
    $this->travelTo(CarbonImmutable::parse('2026-06-15 14:30', 'Europe/Istanbul'));
    app(AddRevision::class)->handle($owner, $quote, 0, ['amount' => '1.100.000,50', 'scopeNote' => 'Kapsam arttı', 'revisedOn' => '2026-06-15']);
    app(TenantContext::class)->clear();

    $list = detailPage($this->actingAs($owner)->get('/teklifler')->getContent());
    expect($list->query('//*[@data-testid="quote-row"]//a[@href="'.route('quotes.show', ['number' => 'TKF-2026-001']).'"]')?->length)->toBe(1);

    $page = detailPage($this->actingAs($owner)->get('/teklifler/TKF-2026-001')->assertOk()->getContent());
    expect(texts($page, 'quote-number'))->toBe(['TKF-2026-001'])
        ->and(texts($page, 'quote-summary')[0])->toContain('Boreas Yapı')->toContain('Merkez ofis')->toContain('Taslak')
        ->and(texts($page, 'current-amount'))->toBe(['₺1.100.000,50'])
        ->and(texts($page, 'vat-note'))->toBe(['Tüm tutarlar KDV hariç'])
        ->and(texts($page, 'revision-row'))->toBe([
            'R1 Geçerli ₺1.100.000,50 15.06.2026 Kapsam arttı',
            'R0 ₺1.100.000 10.06.2026 İlk kapsam',
        ])
        ->and(texts($page, 'history-entry'))->toBe([
            '15.06.2026 14:30 · R1 sürümü eklendi: ₺1.100.000,50 · Aslı Demir (Sahip)',
            '15.06.2026 10:05 · R0 sürümü eklendi: ₺1.100.000 · Aslı Demir (Sahip)',
        ]);
});

it('says there is no history for a quote opened before the history existed (AC-1)', function () {
    $organization = Organization::factory()->create();
    $owner = userIn($organization);
    app(TenantContext::class)->set($organization);
    $quote = Quote::factory()->withAmount(110_000_000)->create();
    app(TenantContext::class)->clear();

    $page = detailPage($this->actingAs($owner)->get('/teklifler/'.$quote->number)->assertOk()->getContent());

    expect(texts($page, 'history-empty'))->toBe(['Bu teklif için geçmiş kaydı yok.'])
        ->and(texts($page, 'revision-row'))->toHaveCount(1)
        ->and(texts($page, 'current'))->toBe(['Geçerli']);
});

it('answers 404 for a number that does not exist', function () {
    $owner = userIn(Organization::factory()->create());

    $this->actingAs($owner)->get('/teklifler/TKF-2026-999')->assertNotFound()->assertSeeText('Sayfa bulunamadı');
});
