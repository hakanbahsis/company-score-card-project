# Spec 0003 — Teklif detayı, yeni sürüm ve geçmiş (EventLog)

- Status: In progress
- Mode: lite
- Plan: `specs/plans/0003-plan.md`
- Self-critique: done

## Intent
Sahip ve Satış, bir teklifin fiyatı ya da kapsamı değiştiğinde teklifi silip yeniden açmak yerine yeni bir
sürüm eklemek istiyor: R0'ın yanına R1, R2… eklenir, eski sürümler aynen durur ve teklifin geçerli tutarı
son sürümün tutarıdır (BR-4). Her teklifin sürümleri ve geçmişi tek bir detay sayfasında okunur; her
sürüm, kimin ne zaman eklediğiyle değişmez bir geçmişe (EventLog, BR-15) yazılır. Başarı: hiçbir sürüm
kaybolmaz ya da sessizce ezilmez ve Teklif Hattı her teklifin geçerli tutarını gösterir. Durum geçişleri
(gönderme, revizyon, kaybedildi, vazgeçildi) ve kayıp nedeni bu spec'te yoktur; spec 0004'te gelir ve bu
spec'in detay sayfasını ve geçmişini kullanır. Kazanıldı ve İş açma (BR-6) İş spec'iyle gelir.

## Requirements
- **R-1 Teklif detayı:** Teklif Hattı'ndaki her satır o teklifin detay sayfasına gider. Detayda: numara,
  müşteri, başlık, durum, geçerli tutar ve "KDV hariç" notu (BR-16); sürümler listesi; geçmiş.
- **R-2 Sürümler listesi:** Her sürüm için sürüm no (R0, R1, …), tutar, tarih ve kapsam notu gösterilir; en
  yeni sürüm üstte ve "geçerli" diye işaretlidir.
- **R-3 Yeni sürüm:** Sahip ve Satış, Taslak durumundaki teklife yeni sürüm ekleyebilir (diğer durumlar ve
  onlardaki sürüm kuralı spec 0004'te gelir). Sürüm numarası bir öncekinin bir fazlasıdır. Eski sürümler
  değişmez ve silinmez (BR-4). Geçerli tutar son sürümün tutarıdır; Teklif Hattı ve detay bu tutarı
  gösterir.
- **R-4 Sürüm bilgileri:** Tutar zorunludur ve spec 0002 R-4'teki tutar kurallarına uyar (biçim, ₺0,01 –
  ₺10.000.000.000, kuruş hassasiyeti). Kapsam notu isteğe bağlıdır, en fazla 2.000 karakter. Sürüm tarihi
  zorunludur; bugünden (İstanbul saati) ileri ve bir önceki sürümün tarihinden önce olamaz. Form, bir
  önceki sürümün tutarı ve kapsam notuyla, tarih bugünle dolu açılır. Başlık ve müşteri sürümle değişmez.
- **R-5 Değişmeyen sürüm:** Tutarı ve kapsam notu bir öncekiyle birebir aynı olan sürüm (yalnız tarihi
  farklı olsa da) reddedilir: "Bu sürüm bir öncekiyle aynı; tutarı ya da kapsam notunu değiştirin."
- **R-6 Geçmiş (EventLog):** Her yeni sürüm — bu spec'ten sonra açılan tekliflerin R0'ı dahil — geçmişe
  bir kayıt olarak eklenir: ne oldu (sürüm numarası ve tutarı), kim (ad ve rol), ne zaman. Kayıtlar
  değiştirilemez ve silinemez (BR-15). Başarısız ya da reddedilen bir işlem kayıt yazmaz; sürüm ve kaydı
  birlikte olur ya da hiçbiri olmaz. Bu spec'ten önce açılmış teklifler için geriye dönük kayıt üretilmez.
  Geçmiş en yeniden eskiye gösterilir; zaman `GG.AA.YYYY SS:DD`, İstanbul saatiyle.
- **R-7 Yetki:** Sürüm eklemek yalnız Sahip ve Satış'a açıktır (`docs/security.md`, "teklif yazmak").
  Finans ve Görüntüleyici detay sayfasını salt okunur görür; "Yeni sürüm" düğmesi görünmez ve işlemin
  doğrudan çağrılması reddedilir. Girişsiz kullanıcı giriş sayfasına gider.
- **R-8 Kiracı izolasyonu:** Bir kurumun kullanıcısı başka kurumun teklifinin detayını açamaz, ona sürüm
  ekleyemez, geçmişini göremez (BR-1). Bu durumda "bulunamadı" görür — yetki sayfası değil, çünkü o, teklifin
  var olduğunu sızdırır — ve diğer kurumun verisi değişmez.
- **R-9 Aynı anda iki kullanıcı:** Kullanıcı formu açtıktan sonra başka biri aynı teklife sürüm eklemişse,
  kaydetme reddedilir, hiçbir şey yazılmaz ve "Teklif bu arada güncellendi, sayfayı yenileyin" mesajı
  görünür. Aynı anda gelen iki sürüm ekleme aynı numarayı almaz; aynı kişinin çift gönderimi de çift sürüm
  oluşturmaz.

## User experience
- **Flow:** Teklif Hattı → satıra tıkla → teklif detayı. (Sahip/Satış, Taslak teklif) "Yeni sürüm" → form
  (tutar, kapsam notu, tarih; önceki sürümle dolu) → Kaydet → detay, başarı mesajı, yeni sürüm listenin
  üstünde "geçerli" işaretiyle, geçerli tutar ve geçmiş güncel → Teklif Hattı'nda yeni tutar.
- **States:**
  - Teklif detayı: tek sürümlü · çok sürümlü · geçmişi olan · geçmişi olmayan (bu spec'ten önce açılmış;
    boş durum mesajı) · sürüm eklendikten sonra başarı mesajı · salt okunur görünüm (Finans/Görüntüleyici;
    "Yeni sürüm" yok) · başka kurumun teklifi (bulunamadı) · girişsiz erişim (giriş sayfası).
  - Yeni sürüm formu: önceki sürümle dolu form · gönderiliyor (düğme devre dışı) · doğrulama hatası (alan
    altında Türkçe mesaj, değerler korunur) · değişmeyen sürüm hatası · eşzamanlı değişiklik mesajı.
  - Teklif Hattı: satırdan detaya geçiş; geçerli tutar.
- **Design reference:** `docs/sirket-karnesi-domain-brief.pdf` v1.0 — teklif yaşam döngüsü ve Teklif Hattı
  bilgi mimarisi için. Detay sayfası için tasarım yok — yukarıdaki akış tasarımdır.
- **Accessibility:** Detaydan forma, formun doldurulması ve gönderimi yalnız klavyeyle yapılır; her alanın
  görünür etiketi vardır; hata mesajı ilgili alana bağlıdır; satırdan detaya geçiş klavyeyle erişilebilir
  bir bağlantıdır; metin kontrastı WCAG AA.

## Constraints & out of scope
- Sensitive area: Kiracı izolasyonu
- Sensitive area: Kimlik ve yetki
- Arayüz yalnız Türkçe; tek para birimi; tutarlar KDV hariç (BR-16).
- **Out of scope → spec 0004 (durum geçişleri):** Gönderildi, Revizyonda, Kaybedildi, Vazgeçildi durumları
  ve geçişleri (BR-3; Taslak → Vazgeçildi dahil, `docs/domain.md` BR-3'e açıklama notuyla); Revizyonda'da
  sürüm ekleme ve Gönderildi/sonuçlanmış teklife sürüm yasağı; kayıp nedeni (BR-5: fiyat/rakip/zamanlama/
  diğer, "diğer"de açıklama zorunlu, en fazla 500 karakter); kesin sonuçta onay adımı (Vazgeç için
  "geri alınamaz" onayı; Kaybedildi'de neden formu onaydır); durum geçişlerinin geçmişe yazılması; Teklif
  Hattı'nda beş durumun Türkçe etiketi. Bu kararlar ANALYZE 0003'te alındı (hakanbahsis, 2026-12-12) ve
  0004'ün netleştirmesine girdi olarak taşınır.
- **Out of scope:** Kazanıldı sonucu ve İş açma (BR-6 — İş spec'iyle); teklif başlığı ve müşterisini
  düzenleme; teklif ve sürüm silme; teklif PDF'i ve e-posta; liste filtresi ve arama; hedef
  değişikliklerinin geçmişi (BR-12 — hedef spec'iyle); bu spec'ten önce açılmış tekliflere geriye dönük
  geçmiş.
- Split: proposed (0003 detay, yeni sürüm ve geçmiş / 0004 durum geçişleri ve kayıp nedeni) — accepted,
  hakanbahsis, 2026-12-12: iki kullanıcı yeteneği, ~14 kriter; 0003 tek başına değer taşır (bütün
  teklifler Taslak).

## Acceptance criteria
- [x] AC-1 — Detay: Teklif Hattı'ndaki satır detaya gider; detay numara, müşteri, başlık, durum ("Taslak"),
  geçerli tutar (`₺1.100.000,50` biçimi), KDV notu, sürümleri (no, tutar, tarih `GG.AA.YYYY`, not; en
  yenisi üstte, "geçerli" işaretli) ve geçmişi gösterir. Bu spec'ten önce açılmış teklifte geçmiş boş
  durum mesajını gösterir.
- [x] AC-2 — Yeni sürüm: R0 tutarı ₺1.100.000 olan Taslak teklife Sahip ₺1.050.000,50 ile sürüm ekler →
  R1; geçerli tutar ₺1.050.000,50 detayda ve Teklif Hattı'nda; R0 aynen durur; başarı mesajı görünür.
  İkinci sürüm R2 olur. Form önceki sürümün tutarı ve notuyla, tarih bugünle dolu açılır. Satış rolü de
  sürüm ekleyebilir.
- [x] AC-3 — Sürüm doğrulaması: boş tutar ("Tutar alanı zorunludur."), 0002 AC-5'in geçersiz tutar
  örnekleri, 2.001 karakterlik not, yarının tarihi ve bir önceki sürümden bir gün önceki tarih reddedilir;
  ₺0,01 ile ₺10.000.000.000, 2.000 karakter not, bugün ve bir önceki sürümün tarihi kabul edilir. Tutarı
  ve notu öncekiyle aynı sürüm (tarihi farklı olsa da) "Bu sürüm bir öncekiyle aynı…" mesajıyla reddedilir.
  Her retteki hata alan altında Türkçedir, değerler korunur, hiçbir sürüm ya da geçmiş kaydı oluşmaz.
- [x] AC-4 — Geçmiş: AC-2'deki her sürüm bir kayıt yazar (sürüm no, tutar, ad ve rol, `GG.AA.YYYY SS:DD`
  İstanbul saati); bu spec'ten sonra açılan teklifin R0'ı da kayıt yazar. Geçmiş en yeniden eskiye
  gösterilir. Reddedilen ya da yarıda kalan işlem ne sürüm ne kayıt yazar. Geçmiş kaydı ve sürüm
  değiştirilemez ve silinemez.
- [x] AC-5 — Yetki: Finans ve Görüntüleyici detayı görür, "Yeni sürüm" düğmesini görmez; formun açılması ve
  sürüm eklemenin doğrudan çağrılması Türkçe yetki sayfasıyla (403) reddedilir, kayıt oluşmaz. Girişsiz
  detay ve form giriş sayfasına yönlendirir.
- [x] AC-6 — Kiracı izolasyonu: A kurumunun kullanıcısı B'nin teklifinin detay ve form adresini açınca
  "bulunamadı" (404) görür; B'nin teklifine sürüm ekleme denemesi reddedilir; B'nin teklifi, sürümleri ve
  geçmişi değişmez; A'nın detay ve geçmişinde B'nin hiçbir kaydı görünmez.
- [x] AC-7 — Eşzamanlılık: iki kullanıcı aynı teklifin sürüm formunu açar; biri kaydeder (R1), diğeri sonra
  kaydetmeyi dener → reddedilir, "Teklif bu arada güncellendi, sayfayı yenileyin" görünür, tek R1 ve tek
  geçmiş kaydı vardır. Aynı anda gelen iki sürüm ekleme aynı numarayı almaz; aynı kişinin çift gönderimi
  tek sürüm oluşturur.
- [x] AC-8 — Erişilebilirlik: satırdan detaya, detaydan forma geçiş ve formun doldurulup gönderilmesi
  yalnız klavyeyle yapılır; her alan etiketli, hata mesajı alana bağlı, gönderim sırasında düğme devre
  dışı.
- [x] AC-9 — `./scripts/check --fast` ve `./scripts/check` yerelde yeşil, CI'da full profil yeşildir.

## Definition of Done
- [x] Every acceptance criterion mapped to proof (test or reproducible observation)
- [x] `scripts/check` green
- [x] Independent review done; real findings fixed, noise rejected with written rationale, deferred ones in `specs/backlog.md`
- [x] Docs / ADRs updated if behavior or architecture changed
- [x] Spec moved to `specs/done/` (it becomes immutable there)

## Scorecard (fill at ship — honest numbers make the process improvable)
| Metric | Value |
|---|---|
| Spec revisions | 0 (onaydan sonra değişmedi; AC-3'ün "Tutar alanı zorunludur." metni A-2 ile kodda karşılandı) |
| Fix rounds | 2 (fix-1 review r1, fix-2 VERIFY r1 — M-1 Türkçe 404) |
| Review findings: real / noise / deferred | 5 / 2 / 3 (review r1–r3 ve VERIFY r1–r2 toplamı; deferred → B-20, B-21, B-22; VERIFY I-2 B-20'ye bağlandı) |
| Regressions introduced | 0 |
| Bugs escaped to production | 0 (henüz üretimde değil) |
