# Conventions

> Sadece gerçek kurallar: her kural araçla zorlanır (tercih edilen) ya da review'da kontrol edilir.

## Language
- Chat language (interviews, sessions): Türkçe (`tr`)
- Document language (docs/, specs, plans, ADRs, review and verify reports): Türkçe (`tr`)
- Always English (protocol, not prose): ANEW core files, template headings and field labels,
  `Status:` values (Draft / Approved / In progress / Shipped), `Approved by / on:`, `Source:`.
- Code identifiers, branch names, commit messages: **İngilizce**. Arayüz metinleri Türkçe, `lang/tr`
  dosyalarından gelir (kodda sabit Türkçe metin yok).
- Agent messages (handoff summaries, refusals, `Next:` lines): chat language; command names, file
  paths and protocol fields verbatim.

## Language & framework versions
- PHP ≥ 8.2 (makinede 8.4.14), Composer 2.x
- Laravel **12** — not: güvenlik desteği ~Şubat 2027'de biter; yükseltme kararı `specs/backlog.md`.
- Livewire 3, Tailwind CSS, Vite (Node 24 LTS sadece asset build için)
- MySQL **8.4 LTS** (geliştirmede Laragon), Pest (Laravel eklentisiyle), Larastan, Laravel Pint
- Kesin sürümler walking skeleton'da `composer.json` / `package.json` + lock dosyalarıyla sabitlenir.

## Naming
- Laravel standartları. Modül kodu `app/Modules/<Module>/`.
- Action'lar fiil ile başlar: `WinQuote`, `RecordCollection`, `SetMonthlyTarget`.
- Livewire component'leri PascalCase; enum'lar `<Thing>Status` (İngilizce değer, Türkçe etiket `lang/tr`).
- Testler: `tests/Unit/<Module>/`, `tests/Feature/<Module>/`, `tests/Arch/`.
- Branch adları: `docs/git.md`, Branching.

## Error handling
- Kural ihlali → modülün kendi domain exception'ı (`InvalidQuoteTransition`, `AllocationDoesNotMatchContract`,
  `RevisionIsImmutable`). Form hataları Laravel validation ile.
- Kullanıcıya asla stack trace, SQL, dosya yolu ya da exception mesajı gösterilmez; Türkçe, anlaşılır mesaj
  gösterilir, ayrıntı log'a yazılır (kişisel veri log'a yazılmaz — `docs/security.md`).

## Data rules
- **Para:** kuruş cinsinden `BIGINT` tam sayı. **Float ve `DECIMAL` yok.** Hesap sadece Money modülünde,
  tam sayıyla; bölmede kalan kuruş son taksite (BR-8). Girişte kuruşsuz varsayılan, bin ayracı
  (`1.100.000`); karnede kısaltma (`₺1,10M`), tablolarda tam tutar.
- **Dönem:** ayın ilk günü (`DATE`, `2026-11-01`), `Period` value object'iyle taşınır. Çeyrek/yıl kurumun
  mali yıl başlangıcına göre.
- **İş tarihleri** (tahsilat, gider, geçerlilik): `DATE`, saatsiz, kurumun yerel günü.
- **Zaman damgaları:** UTC saklanır, `Europe/Istanbul` gösterilir.
- **ID'ler:** `BIGINT` auto-increment; URL'de görünen kayıtlarda ayrıca ULID sütunu.
- **Sadece eklenen kayıtlar:** QuoteRevision ve EventLog'da `update`/`delete` model seviyesinde exception.
- **İnsan okunur numaralar** (`TKF-YYYY-NNN`, `İŞ-NNN`): kurum başına sayaç tablosundan, `lockForUpdate`
  ile, aynı transaction'da.
- **Durumlar:** PHP backed enum; geçiş sadece ilgili modülün Action'ı üzerinden.

## Known traps
- Livewire public property istemciden değiştirilebilir — ID'ler `#[Locked]`, her Action'da Policy yeniden kontrol — from bootstrap 2026-12-12
- Mass assignment — `$fillable` açık; `organization_id`, durum, sözleşme tutarı, numara alanları formdan doldurulamaz — from bootstrap 2026-12-12
- N+1 sorgu — `with()`; `Model::preventLazyLoading()` geliştirme ve testte açık — from bootstrap 2026-12-12
- Float ile para — kuruş tam sayı, hesap sadece Money'de — from bootstrap 2026-12-12
- `RefreshDatabase` canlı veritabanını silebilir — `phpunit.xml`'de `DB_DATABASE=scorecard_test`; `.env` ile aynıysa testler durur — from bootstrap 2026-12-12
- `env()` config cache'te `null` döner — `env()` sadece `config/*.php` içinde — from bootstrap 2026-12-12
- Kuyrukta oturum yok, global scope boş kalır — kurum job'a parametre, job başında kiracı bağlamı kurulur — from bootstrap 2026-12-12
- `unique`/`exists` doğrulama kuralları global scope'u atlar — her zaman `->where('organization_id', …)` — from bootstrap 2026-12-12
- Socialite ile hesap ele geçirme — sadece doğrulanmış ve davetli/mevcut e-posta bağlanır, otomatik kayıt yok — from bootstrap 2026-12-12
- Büyük Excel belleği tüketir — chunk okuma, kuyrukta işleme, geçersiz satır raporu, tamamı-ya-hiç transaction — from bootstrap 2026-12-12
- Çeyrek takvime değil mali yıla göre — hep `Period` + kurum ayarı — from bootstrap 2026-12-12
- Türkçe I/İ: `mb_strtolower('YAPI')` → `yapi`, `mb_strtolower('MICROSOFT')` Türkçe kuralla → `mıcrosoft`; MySQL `unicode_ci` de i/ı'yı tutarlı eşlemez — eşleşme anahtarında dört harf (`I`, `İ`, `ı`, `i`) tek harfe (`i`) katlanır, PHP'de üretilir, `utf8mb4_bin` sütunda karşılaştırılır — from plan 0002 R2, review round 1 M-2, 2026-12-12
- Var olmayan satıra `SELECT … FOR UPDATE` + INSERT, REPEATABLE READ'de gap lock yüzünden deadlock verir; transaction'da daha önce tutarlı (kilitsiz) bir okuma yapıldıysa `createOrFirst`'ün yedek okuması o eski anlık görüntüyü okur ve diğer isteğin satırını görmez — önce savepoint içinde oluştur (tekil ihlali yut), sonra kilitli okuyarak al — from spec 0002, review round 1 (M-1), round 2 (I-1)
- Route-model binding kiracı bağlamından önce çalışır — `ResolveTenant` priority listesinde `SubstituteBindings`'ten önce olmalı (B-8) — from spec 0001, review round 1 (L-3)
- Livewire public Eloquent model property sonraki istekte global scope olmadan geri yüklenir — model değil `#[Locked] int` id tutulur, her istekte kapsamlı sorguyla okunur; route-model binding yerine `{number}` gibi düz parametre (B-8) — from plan 0003 R2, 2026-12-12

## Enforced by tooling
<!-- Walking skeleton bunları scripts/check.conf'a bağlar; o zamana kadar plan. -->
- Laravel Pint (`--test`) — kod stili
- Larastan / PHPStan seviye 8 — tipler, null güvenliği
- Pest `arch()` — `docs/architecture.md` "Forbidden dependencies" 1–7
- `composer audit` — bilinen CVE'li bağımlılık check'i kırmızı yapar
