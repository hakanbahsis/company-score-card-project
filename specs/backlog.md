# Backlog — deferred findings

Findings triaged as **defer**: real, but fixed later by decision (`workflows/feature-development.md`,
step 7) — a human's, or `auto` by the Approvals rule (a Low/Info finding still reported after
fix-2 lands here with `Deferred by: auto`). Nothing lands here without that decision; noise is rejected in the triage record, not parked here.

- A criterion moved out at the ship gate (R-08, `→ moved to B-<n>`) lands here too, by the
  human's ship decision; the entry names the spec and criterion.
- One entry per finding, newest last. Delete the entry in the commit of the work that closes it.
- An entry that grows into new behavior becomes a spec (`specs/active/`), not a fix.

<!-- Format (labels stay English):
- **B-<n>** — <finding, one line> — Source: spec <NNNN>, review round <n> (<file:line>) — Severity: <…>
  — Recommendation: <the reviewer's action> — Deferred by: <name, or auto>, <YYYY-MM-DD>, <why>
  A decision deferred at bootstrap (its REPORT) uses Source: bootstrap <YYYY-MM-DD>.
-->

- **B-1** — Laravel 12 → 13 yükseltmesi (Laravel 12 güvenlik desteği ~Şubat 2027'de biter) — Source: bootstrap 2026-12-12 — Severity: Medium
  — Recommendation: ilk sürüm pilottan önce `/change` ile yükseltme; tarih sınırından önce planla — Deferred by: human, 2026-12-12, stack kararı Laravel 12
- **B-2** — Tahakkuk (hak ediş) esası parametresi (PDF §9) — Source: bootstrap 2026-12-12 — Severity: Info
  — Recommendation: pilot talebi gelirse spec; v1 sadece nakit esası (BR-10) — Deferred by: human, 2026-12-12, hesap riskini v1'de düşük tut
- **B-3** — Ay kapanışı kilidi (PDF §9) — Source: bootstrap 2026-12-12 — Severity: Info
  — Recommendation: pilot geri bildirimiyle karar; v1 serbest + EventLog (BR-18) — Deferred by: human, 2026-12-12, pilot belirleyecek
- **B-4** — Ek hedef metrikleri: yeni iş sayısı, marj, tahsilat oranı (PDF §9) — Source: bootstrap 2026-12-12 — Severity: Info
  — Recommendation: v2 spec'i; model metrik alanı taşıyor (BR-20) — Deferred by: human, 2026-12-12, v1 tek metrik
- **B-5** — Fiyatlama modeli: kurum başı mı, kullanıcı başı mı (PDF §9) — Source: bootstrap 2026-12-12 — Severity: Info
  — Recommendation: satış kararı; v1'de faturalama kodu yok — Deferred by: human, 2026-12-12, ürün davranışını etkilemiyor
- **B-6** — KDV dahil/hariç gösterim parametresi (PDF §9) — Source: bootstrap 2026-12-12 — Severity: Info
  — Recommendation: pilot talebiyle spec; v1 her zaman KDV hariç (BR-16) — Deferred by: human, 2026-12-12, tek gösterim karışıklığı önler
- **B-7** — Kayıt formunda rate limit yok: e-posta varlığı sınırsız denenebilir, sınırsız kurum oluşturulabilir — Source: spec 0001, review round 1 (routes/web.php:12, app/Modules/Access/Livewire/Register.php) — Severity: Low
  — Recommendation: kayıt için IP başına throttle (örn. 10/saat); AC-3 mesajı değişmez — Deferred by: hakanbahsis, 2026-12-12, bu spec'in kriterleri istemiyor
- **B-8** — `ResolveTenant` route-model binding'den (`SubstituteBindings`) sonra çalışıyor; kiracı modelini route'tan bağlayan ilk spec 500 (MissingTenantContext) alır — Source: spec 0001, review round 1 (bootstrap/app.php:15) — Severity: Low
  — Recommendation: `prependToPriorityList(SubstituteBindings::class, ResolveTenant::class)`; ilk bağlı route'u getiren spec'in planına — Deferred by: hakanbahsis, 2026-12-12, bu spec'te bağlı route yok
- **B-9** — `SESSION_SECURE_COOKIE` yapılandırılmamış (docs/security.md: secure + httpOnly) — Source: spec 0001, review round 1 (config/session.php:172) — Severity: Low
  — Recommendation: `.env.example`'a yorumlu satır; canlıya çıkış spec'inin DoD'sinde `true` — Deferred by: hakanbahsis, 2026-12-12, dağıtım kapsam dışı
- **B-10** — Proxy arkasında giriş sınırlaması aynı IP'yi görür (hedefli hesap kilitleme); TrustProxies yok — Source: spec 0001, review round 1 (app/Modules/Access/Actions/LogIn.php:24) — Severity: Info
  — Recommendation: dağıtım spec'inde `trustProxies(at: …)` — Deferred by: hakanbahsis, 2026-12-12, dağıtım topolojisine bağlı
- **B-11** — Karne 390 px genişlikte taşıyor (yan menü sabit genişlik) — Source: spec 0001, VERIFY round 1 (resources/views/components/layouts/app.blade.php; S-5b) — Severity: Info
  — Recommendation: Karne hesaplarını getiren spec'te telefon düzeni (brief §7: karne telefonda okunur) ve telefon genişliğinde ekran görüntüsü — Deferred by: hakanbahsis, 2026-12-12, spec 0001'de telefon düzeni kapsam dışı
- **B-13** — Tutarın sonundaki `₺` (`100 ₺`) kabul edilsin mi — R-4 metni iki türlü okunabiliyor — Source: spec 0002, review round 1, I-3 (app/Modules/Money/Money.php:39) — Severity: Info
  — Recommendation: Money girişini genişleten bir spec'te netleştir — Deferred by: hakanbahsis, 2026-12-12, bugünkü davranış AC-5 örnekleriyle uyumlu, kullanıcı açık bir alan hatası görür
- **B-14** — Revizyon değişmezliği yalnız model olaylarında (`query()->update` atlatır); `quotes.customer_id` / `quote_revisions.quote_id` FK'leri `organization_id` içermiyor — Source: spec 0002, review round 1, I-4 (app/Modules/Quotes/Models/QuoteRevision.php; create_quotes_tables migration) — Severity: Info
  — Recommendation: Audit/EventLog spec'inde composite FK veya DB trigger değerlendir — Deferred by: hakanbahsis, 2026-12-12, bugün bir yol yok; conventions model seviyesini istiyor
- **B-15** — Aynı kurum/yılın ilk numarası için üç ve daha fazla eşzamanlı istekte InnoDB deadlock'u (1213) bir isteğe 500 verir; veri güvende — Source: spec 0002, review round 2, L-1 (app/Modules/Tenancy/Transaction.php:26, NextNumber.php) — Severity: Low · Kiracı izolasyonu
  — Recommendation: `Transaction::run`'da deadlock'ta sınırlı yeniden deneme (`transaction(fn () => $callback(), 3)`), üç bağlantılı test; callback'in DB dışı yan etkisi olmamalı — Deferred by: hakanbahsis, 2026-12-12, spec kriteri (iki eşzamanlı istek) karşılanmış ve kanıtlı; kalan pencere çok nadir ve güvenli başarısız
- **B-16** — `FindOrCreateCustomer` Eloquent `createOrFirst` kullanıyor; yedek okuma kilitsiz, transaction'da daha önce tutarlı okuma yapıldıysa diğer isteğin satırını görmez ve ihlali yeniden fırlatır — Source: spec 0002, review round 2, I-1 (app/Modules/Customers/Actions/FindOrCreateCustomer.php:14-18) — Severity: Info · Kiracı izolasyonu
  — Recommendation: müşteri araması uzun bir transaction içinde (ör. BR-6 zinciri) ilk kez kullanılmadan önce NextNumber deseni: savepoint içinde ekle, ihlali yut, kilitli oku — Deferred by: hakanbahsis, 2026-12-12, bugünkü tek çağrı yerinde transaction'ın ilk sorgusu, erişilemiyor
- **B-17** — Kapsam taraması `routes/` içinde takma adlı facade (`use …\Facades\DB as Database`) ve görünümde sınıf adıyla çözümü (`app(\Illuminate\Database\DatabaseManager::class)`) yakalamıyor — Source: spec 0002, VERIFY round 1, I-1 (tests/Arch/ScopeBypassTest.php) — Severity: Info · Kiracı izolasyonu
  — Recommendation: taramayı rotalar ve görünümlerde bu iki kalıba genişlet, her biri kasıtlı kırmayla — Deferred by: hakanbahsis, 2026-12-12, R-11 listesinin dışında; app/ altındaki aynı yolu ArchitectureTest yakalıyor
- **B-18** — AC-12 testleri klavye davranışını değil işaretleme metnini sınıyor (Enter'ın yanlış seçeneği seçmesi yeşil kalıyor) — Source: spec 0002, VERIFY round 1, I-2 (tests/Feature/Quotes/QuoteFormAccessibilityTest.php) — Severity: Info
  — Recommendation: proje e2e/tarayıcı test katmanı kurulunca combobox klavye akışı için kalıcı tarayıcı testi — Deferred by: hakanbahsis, 2026-12-12, davranış kanıtı VERIFY'daki tarayıcı gözlemi
  — Note (review round 4, I-1; hakanbahsis, 2026-12-12): priority up — the combobox broke in three rounds and was caught only by one-off browser scripts; the first browser test journey: keyboard pick → Enter right after the name → success message on Teklif Hattı, and suggestions after a failed save
- **B-19** — Teklif Hattı sayfalamasında "Sonraki/Önceki" sonrası sayfa başına kaydırma yok (Livewire varsayılan görünümündeki scrollIntoView taşınmadı) — Source: spec 0002, review round 3, I-1 (resources/views/livewire/quotes/pagination.blade.php:10,14) — Severity: Info
  — Recommendation: düğmelere `x-on:click="$el.closest('section').scrollIntoView()"`, bir sonraki liste spec'inde — Deferred by: hakanbahsis, 2026-12-12, hiçbir kriteri etkilemiyor
- **B-20** — Tarih üst sınırı hatası ham ISO tarih gösteriyor ("2026-06-15 veya öncesi"), aynı formdaki diğer tarih hatası GG.AA.YYYY — Source: spec 0003, review round 1, L-3 (app/Modules/Quotes/Actions/AddRevision.php:42; lang/tr/validation.php:6) — Severity: Low
  — Recommendation: `before_or_equal` mesajında tarihi `d.m.Y` biçimle, teklif ve sürüm formu birlikte — Deferred by: hakanbahsis, 2026-12-12, hiçbir kriteri bozmuyor; 0002'den beri aynı
- **B-21** — EventLog `actor_id` → `users` `restrictOnDelete`: kayıt yazmış kullanıcı silinemez; ad saklamanın KVKK yönü kararsız — Source: spec 0003, review round 1, I-3a (database/migrations/2026_12_12_000004_create_event_logs_table.php:19) — Severity: Info
  — Recommendation: kullanıcı/davet yönetimi spec'inde `nullOnDelete` ve ad saklama kararı — Deferred by: hakanbahsis, 2026-12-12, bugün kullanıcı silme yok
- **B-22** — EventLog `subject_type` tam sınıf adı, morph map yok: sınıf taşınırsa değişmez geçmiş öznesinden kopar — Source: spec 0003, review round 1, I-3b (app/Modules/Audit/Actions/RecordEvent.php) — Severity: Info
  — Recommendation: `Relation::enforceMorphMap` ile kısa takma ad, ikinci özne tipi gelmeden — Deferred by: hakanbahsis, 2026-12-12, bugün tek özne tipi, geçiş ucuz
