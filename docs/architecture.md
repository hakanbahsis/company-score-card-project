# Architecture

> Karar verilmiş mimari (bootstrap, 2026-12-12). Agent'lar planlamadan önce bunu okur.

## System overview

Şirket Karnesi, 5–100 kişilik KOBİ'ler için sektör bağımsız, çok kiracılı (SaaS) bir yönetim karnesidir:
teklif → iş → gelir planı → tahsilat → hedef zincirini tek görünümde toplar. CRM değildir, muhasebe
programı değildir; tutarlar KDV hariç yönetim rakamlarıdır. Kurucu ilke: hedef gerçekleşmesi zincirden akar.

Stil: **tek Laravel 12 uygulaması içinde modüler monolit** (Blade + Livewire 3 + Tailwind, MySQL 8.4).
Kiracı modeli: **tek veritabanı, `organization_id` sütunu + global scope**; kiracı, giriş yapmış
kullanıcının kurumundan çözülür (v1'de kullanıcı = tek kurum); tenancy paketi yok, küçük kendi trait'imiz.
Gerekçe: kurum başına ≤10 kullanıcı, ≤2.000 teklif/yıl — servislere bölmek ya da kiracı başına veritabanı
operasyon yükünü katlar; izolasyon riski hassas alan kuralları ve arch testleriyle karşılanır.
Performans hedefi v1: karne < 2 sn. Modül kodu: `app/Modules/<Module>/` (Models, Actions, Policies,
Livewire, Enums); testleri `tests/Unit/<Module>/`, `tests/Feature/<Module>/`.

**v1 kapsamı:** 5 ekran (Karne, Teklif Hattı, İş ve Gelir, Giderler, Hedefler), zincirin tamamı, Excel içe
aktarım (müşteri, açık teklif, gider), 4 rol, haftalık e-posta özeti. Karne ekranı telefonda okunur
(responsive); giriş ekranları masaüstü. **v1 başarı ölçütü:** bir pilot şirket 4 hafta canlı — tekliflerin
≥%80'i sistemde, aylık kapanış ≤30 dk, GM karneyi haftada ≥2 kez açıyor.

## Modules / components and ownership

| Module | Single responsibility | Owns |
|---|---|---|
| Tenancy ⚠️ | Kurum, kurum ayarları, kapsam mekanizması | Organization, numara sayaçları |
| Access ⚠️ | Kayıt, giriş (parola, Google/Microsoft), davet, roller, Policy'ler | User, Invitation |
| Customers | Müşteri kartı | Customer |
| Quotes | Teklif, revizyon zinciri, numaralandırma, durum makinesi (BR-2…5) | Quote, QuoteRevision |
| Jobs | İş, gelir planı, dağıtım, tahsilat, kısmi bölme (BR-6…9, BR-17) | Job, RevenueLine |
| Expenses | Gider, tekrarlı gider önerisi (BR-13) | Expense |
| Targets | Ay hedefleri ve tarihçesi (BR-11, BR-12, BR-20) | Target, hedef tarihçesi |
| Money ⚠️ | Saf hesap: kuruş bölme, dağıtım, roll-up, projeksiyon | — (saf PHP) |
| Scorecard ⚠️ | Karne: sadece okur ve hesaplar (BR-14) | — |
| Audit | EventLog'a sadece ekleme (BR-15) | EventLog |
| Import | Excel'den müşteri, açık teklif, gider aktarımı | Import kayıtları |
| Digest | Haftalık karne e-postası | — |

## Communication rules

- Modüller birbirini **Action sınıfları üzerinden doğrudan çağrı** ile kullanır. Livewire component'leri
  ince kalır: girdi alır, Action çağırır, sonucu gösterir.
- Zincir adımları **tek veritabanı transaction'ında**: teklif KAZANILDI → İş açılır → gelir planı satırları
  → EventLog. Yarım zincir yoktur.
- Kuyruk (database driver) **sadece** Import ve Digest için; Digest scheduler ile haftalık tetiklenir.
  Kurum job'a açıkça parametre verilir (`docs/conventions.md`, Known traps). Testlerde kuyruk `sync`.
- Event/listener ile modüller arası iş akışı v1'de yoktur.

## Forbidden dependencies (make them testable)

Hepsi Pest `arch()` testleriyle (`tests/Arch`) her check'te zorlanır.

1. **Money** saf PHP'dir: Eloquent, `DB` ya da herhangi bir `Illuminate\*` kullanmaz.
2. Kiracıya ait her model `BelongsToOrganization` trait'ini kullanır.
3. `DB::` ham sorgusu ve `withoutGlobalScopes()` yasaktır — migration'lar ve Tenancy modülü hariç.
4. Livewire component'leri ve controller'lar para hesaplamaz; Money ya da Scorecard'ı çağırır.
5. Bir modül başka modülün modeline yazmaz; yazma o modülün Action'ı üzerinden.
6. **Scorecard** yazma yapmaz.
7. Dış kütüphaneler kendi modülünde kalır: Excel kütüphanesi sadece Import'ta, Socialite sadece Access'te.

## Deliberately out of scope

v1'de: muhasebe entegrasyonu (Paraşüt/Logo — v2), çoklu para birimi, teklif PDF'i, görev/aktivite takibi,
dış API, SSO, bildirimler (haftalık e-posta özeti hariç), bir kullanıcının birden çok kuruma üyeliği,
tahakkuk esası, ay kapanışı kilidi, faturalama/abonelik kodu, KDV dahil gösterim.
