# Spec 0003 — Teklif durumu, yeni sürüm, kayıp nedeni ve teklif detayı

- Status: Draft
- Mode: lite
- Plan: `specs/plans/0003-plan.md`
- Self-critique: pending

## Intent
Sahip ve Satış, açtıkları teklifin satış sürecinde nerede olduğunu kayda geçirmek istiyor: gönderildi mi,
revizyonda mı, sonuçlandı mı. Fiyat ya da kapsam değişince teklif silinip yeniden açılmaz; R1, R2… diye
yeni sürüm eklenir ve geçerli tutar son sürümün tutarıdır. Kaybedilen her teklifin nedeni (fiyat, rakip,
zamanlama, diğer) kaydedilir; kurum neden kaybettiğini görür. Her teklifin sürümleri, durumu ve geçmişi
tek bir detay sayfasında okunur. Durum geçişleri ve sürümler değişmez bir geçmişe (EventLog) yazılır.
Başarı: Teklif Hattı'ndaki her teklifin durumu gerçeği yansıtır ve hiçbir sürüm ya da geçiş kaybolmaz.
**Kazanıldı** sonucu ve kazanılan tekliften İş açılması (BR-6) bu spec'te yoktur; İş spec'iyle birlikte gelir
— mimari yarım zinciri yasaklar.

## Requirements
- **R-1 Durumlar:** Teklif şu durumlardan birindedir: Taslak, Gönderildi, Revizyonda, Kaybedildi,
  Vazgeçildi (Kazanıldı bu spec'te yoktur). Kaybedildi ve Vazgeçildi kesindir: o tekliften başka geçiş ve
  sürüm yapılamaz.
- **R-2 Geçişler:** Yalnız şu geçişler yapılabilir; diğer her geçiş reddedilir ve hiçbir şey değişmez:
  - Taslak → Gönderildi ("Gönder"), Taslak → Vazgeçildi ("Vazgeç").
  - Gönderildi → Revizyonda ("Revizyona al"), Revizyonda → Gönderildi ("Yeniden gönder"; yeni sürüm
    şartı yoktur).
  - Gönderildi veya Revizyonda → Kaybedildi ("Kaybedildi olarak işaretle") ya da → Vazgeçildi ("Vazgeç").
  - Taslak → Vazgeçildi, BR-3'ün harfiyen okunuşunda yoktur; hiç gönderilmemiş taslağın bırakılması
    için eklenir (karar: hakanbahsis, 2026-12-12; `docs/domain.md` BR-3'e açıklama notu düşülür).
- **R-3 Yeni sürüm:** Taslak ve Revizyonda durumundaki teklife yeni sürüm eklenebilir; Gönderildi ve
  sonuçlanmış teklife eklenemez (Gönderildi'deki teklif önce revizyona alınır). Sürüm numarası bir
  öncekinin bir fazlasıdır (R0 → R1 → R2 …). Eski sürümler değişmez ve silinmez (BR-4). Teklifin geçerli
  tutarı son sürümün tutarıdır; Teklif Hattı ve detay sayfası bu tutarı gösterir.
- **R-4 Sürüm bilgileri:** Tutar zorunludur ve spec 0002 R-4'teki tutar kurallarına uyar (biçim, 0,01 –
  10.000.000.000 TL, kuruş hassasiyeti). Kapsam notu isteğe bağlıdır (en fazla 2.000 karakter). Sürüm tarihi
  zorunludur; bugünden (İstanbul saati) ileri ve bir önceki sürümün tarihinden önce olamaz. Form bir önceki
  sürümün tutarı ve kapsam notuyla, tarih bugünle dolu açılır. Başlık ve müşteri sürümle değişmez.
  [NEEDS CLARIFICATION: Tutarı ve kapsam notu bir öncekiyle birebir aynı olan sürüm kabul edilsin mi?]
- **R-5 Kayıp nedeni:** Kaybedildi'ye geçişte dört nedenden biri zorunludur: fiyat, rakip, zamanlama,
  diğer (BR-5). "Diğer" seçilirse açıklama zorunludur; diğer nedenlerde isteğe bağlıdır; açıklama en fazla
  500 karakterdir. Vazgeçildi için neden istenmez.
- **R-6 Geçmiş (EventLog):** Her durum geçişi ve her yeni sürüm — yeni açılan tekliflerin R0'ı dahil —
  geçmişe bir kayıt olarak eklenir: ne oldu (eski → yeni durum ya da sürüm numarası ve tutarı), kim, ne
  zaman; kayıp geçişinde neden ve açıklama. Kayıtlar değiştirilemez ve silinemez (BR-15). Başarısız ya da
  reddedilen bir işlem kayıt yazmaz; işlem ve kaydı birlikte olur ya da hiçbiri olmaz. Bu spec'ten önce
  açılmış teklifler için geriye dönük kayıt üretilmez.
- **R-7 Teklif detayı:** Teklif Hattı'ndaki her satır o teklifin detay sayfasına gider. Detayda: numara,
  müşteri, başlık, durum, geçerli tutar, "KDV hariç" notu (BR-16); sürümler listesi (sürüm no, tutar,
  tarih, kapsam notu); kaybedildiyse neden ve açıklama; geçmiş. Yalnız o durumda izin verilen eylemler
  gösterilir.
- **R-8 Yetki:** Durum değiştirmek ve sürüm eklemek yalnız Sahip ve Satış'a açıktır (`docs/security.md`,
  "teklif yazmak, sonuçlandırmak"). Finans ve Görüntüleyici detay sayfasını salt okunur görür; eylem
  düğmeleri görünmez ve işlemin doğrudan çağrılması reddedilir. Girişsiz kullanıcı giriş sayfasına gider.
- **R-9 Kiracı izolasyonu:** Bir kurumun kullanıcısı başka kurumun teklifinin detayını açamaz, ona geçiş ya
  da sürüm yapamaz, geçmişini göremez (BR-1); bu durumda "bulunamadı" görür ve diğer kurumun verisi
  değişmez.
- **R-10 Aynı anda iki kullanıcı:** Kullanıcı, sayfayı açtıktan sonra başka biri tarafından değiştirilmiş
  bir teklif üzerinde işlem yaparsa işlem reddedilir, hiçbir şey yazılmaz ve "Teklif bu arada güncellendi,
  sayfayı yenileyin" mesajı görünür. Hiçbir geçiş ya da sürüm sessizce ezilmez.
- **R-11 Liste:** Teklif Hattı'nın durum sütunu her durumu Türkçe gösterir (Taslak, Gönderildi, Revizyonda,
  Kaybedildi, Vazgeçildi).

## User experience
- **Flow:** Teklif Hattı → satıra tıkla → teklif detayı. Detayda (Sahip/Satış) duruma göre eylem
  düğmeleri: Gönder · Revizyona al · Yeniden gönder · Yeni sürüm · Kaybedildi olarak işaretle · Vazgeç.
  "Yeni sürüm" bir form açar (tutar, kapsam notu, tarih; önceki sürümle dolu) → Kaydet → detay, yeni sürüm
  listede ve geçerli tutar güncel. "Kaybedildi olarak işaretle" neden seçimi ve açıklama alanı açar →
  Onayla → detay, durum Kaybedildi. [NEEDS CLARIFICATION: Kesin sonuçlara (Kaybedildi, Vazgeçildi) geçişte
  ayrı bir onay adımı olsun mu?]
- **States:**
  - Teklif detayı: her durum için ayrı görünüm (Taslak · Gönderildi · Revizyonda · Kaybedildi (neden
    görünür) · Vazgeçildi), yalnız izin verilen eylemlerle · salt okunur görünüm (Finans/Görüntüleyici) ·
    tek sürümlü ve çok sürümlü teklif · geçmişi olmayan (bu spec'ten önce açılmış) teklif · işlem sonrası
    başarı mesajı · eşzamanlı değişiklik mesajı · başka kurumun teklifi (bulunamadı) · girişsiz erişim.
  - Yeni sürüm formu: önceki sürümle dolu form · gönderiliyor (düğme devre dışı) · doğrulama hatası (alan
    altında Türkçe mesaj, değerler korunur).
  - Kayıp nedeni formu: neden seçilmemiş hatası · "diğer" + boş açıklama hatası · gönderiliyor.
  - Teklif Hattı: durum sütununda beş durumun Türkçe etiketi; satırdan detaya geçiş.
- **Design reference:** `docs/sirket-karnesi-domain-brief.pdf` v1.0 — teklif yaşam döngüsü ve Teklif Hattı
  bilgi mimarisi için. Detay sayfası için tasarım yok — yukarıdaki akış tasarımdır.
- **Accessibility:** Detaydaki her eylem ve her form yalnız klavyeyle kullanılabilir; her alanın görünür
  etiketi vardır; hata mesajı ilgili alana bağlıdır; neden seçimi etiketli bir seçim grubudur; metin
  kontrastı WCAG AA.

## Constraints & out of scope
- Sensitive area: Kiracı izolasyonu
- Sensitive area: Kimlik ve yetki
- Arayüz yalnız Türkçe; tek para birimi; tutarlar KDV hariç (BR-16).
- **Out of scope:** Kazanıldı sonucu ve İş açma (BR-6 — İş spec'iyle); teklif başlığı ve müşterisini
  düzenleme; teklif ve sürüm silme; teklif PDF'i ve e-posta ile gönderme ("Gönder" yalnız durumu kayda
  geçirir); kayıp nedenlerinin raporu ve Karne kartları; liste filtresi ve arama; hedef değişikliklerinin
  geçmişi (BR-12 — hedef spec'iyle); 0002'den önce açılmış tekliflere geriye dönük geçmiş.
- [NEEDS CLARIFICATION: Spec iki kullanıcı yeteneği taşıyor ve kriter sayısı ~15 — bölünsün mü?]

## Acceptance criteria
- [ ] AC-1 — Gönderme ve revizyon döngüsü: Sahip, Taslak teklifi gönderir → Gönderildi; revizyona alır →
  Revizyonda; yeni sürüm eklemeden yeniden gönderir → Gönderildi. Her adımda detay yeni durumu ve başarı
  mesajını gösterir, Teklif Hattı'nın durum sütunu güncellenir. Satış rolü aynı adımları yapabilir.
- [ ] AC-2 — Yeni sürüm: R0 tutarı ₺1.100.000 olan Taslak teklife ₺1.050.000,50 ile sürüm eklenir → R1,
  geçerli tutar ₺1.050.000,50 (detayda ve Teklif Hattı'nda), R0 aynen durur; Revizyonda teklife sürüm
  eklenince R2 olur. Form önceki sürümün tutarı ve notuyla, tarih bugünle dolu açılır.
- [ ] AC-3 — Sürüm sınırları: Gönderildi, Kaybedildi ve Vazgeçildi teklife sürüm eklenemez (düğme yok,
  doğrudan çağrı reddedilir, kayıt oluşmaz). Sürüm tarihi: bugün ve bir önceki sürümün tarihi kabul;
  yarın ve bir önceki sürümden bir gün önce reddedilir. Tutar: 0002 AC-5'in geçersiz örnekleri reddedilir;
  2.001 karakterlik not reddedilir, 2.000 kabul. Her hatada alan altında Türkçe mesaj, değerler korunur,
  hiçbir sürüm ya da geçmiş kaydı oluşmaz.
- [ ] AC-4 — Kaybedildi: Gönderildi ve Revizyonda tekliften "rakip" nedeniyle → Kaybedildi; detay nedeni
  gösterir. Neden seçilmeden ve "diğer" + boş açıklama ile reddedilir; 500 karakterlik açıklama kabul, 501
  reddedilir. Taslak teklif Kaybedildi yapılamaz.
- [ ] AC-5 — Vazgeçildi: Taslak, Gönderildi ve Revizyonda tekliften neden istenmeden → Vazgeçildi.
- [ ] AC-6 — Geçersiz geçişler: Kaybedildi ve Vazgeçildi tekliften hiçbir geçiş yapılamaz; Taslak →
  Revizyonda, Gönderildi → Taslak ve herhangi bir duruma Kazanıldı reddedilir. Her retteki teklif ve
  geçmişi değişmez; detayda yalnız izin verilen eylemler görünür.
- [ ] AC-7 — Geçmiş: AC-1'deki üç geçiş, AC-2'deki sürüm ve AC-4'teki kayıp, her biri tam bir kayıt yazar
  (ne, kim, ne zaman; kayıpta neden); bu spec'ten sonra açılan teklifin R0'ı da kayıt yazar. Detay geçmişi
  en yeniden eskiye gösterir. Reddedilen ya da başarısız işlem kayıt yazmaz; işlem yarıda kalırsa ne durum
  ne kayıt değişir. Geçmiş kaydı değiştirilemez ve silinemez. Bu spec'ten önce açılmış teklifte geçmiş boş
  durum mesajını gösterir.
- [ ] AC-8 — Detay sayfası: Teklif Hattı'ndaki satır detaya gider; detay numara, müşteri, başlık, durum,
  geçerli tutar, KDV notu, sürümler (no, tutar `₺…` biçiminde, tarih `GG.AA.YYYY`, not) ve geçmişi
  gösterir.
- [ ] AC-9 — Yetki: Finans ve Görüntüleyici detayı görür, hiçbir eylem düğmesi görmez; her eylemin ve
  sürüm eklemenin doğrudan çağrılması Türkçe yetki sayfasıyla (403) reddedilir, kayıt oluşmaz. Girişsiz
  detay sayfası giriş sayfasına yönlendirir.
- [ ] AC-10 — Kiracı izolasyonu: A kurumunun kullanıcısı B'nin teklifinin detay adresini açınca
  "bulunamadı" görür; B'nin teklifine geçiş ve sürüm denemesi reddedilir; B'nin teklifi, sürümleri ve
  geçmişi değişmez; A'nın geçmişinde B'nin kaydı görünmez.
- [ ] AC-11 — Eşzamanlılık: iki kullanıcı aynı Gönderildi teklifin detayını açar; biri revizyona alır,
  diğeri sonra "Kaybedildi" dener → reddedilir, "Teklif bu arada güncellendi, sayfayı yenileyin" görünür,
  durum Revizyonda kalır, tek geçmiş kaydı vardır. Aynı anda gelen iki sürüm ekleme aynı numarayı almaz.
- [ ] AC-12 — Liste: Teklif Hattı'nda beş durumun her biri Türkçe etiketiyle görünür.
- [ ] AC-13 — Erişilebilirlik: detaydaki eylemler, yeni sürüm formu ve kayıp nedeni formu yalnız klavyeyle
  kullanılır; her alan etiketli, hata mesajı alana bağlı, gönderim sırasında düğme devre dışı.
- [ ] AC-14 — `./scripts/check --fast` ve `./scripts/check` yerelde yeşil, CI'da full profil yeşildir.

## Definition of Done
- [ ] Every acceptance criterion mapped to proof (test or reproducible observation)
- [ ] `scripts/check` green
- [ ] Independent review done; real findings fixed, noise rejected with written rationale, deferred ones in `specs/backlog.md`
- [ ] Docs / ADRs updated if behavior or architecture changed
- [ ] Spec moved to `specs/done/` (it becomes immutable there)

## Scorecard (fill at ship — honest numbers make the process improvable)
| Metric | Value |
|---|---|
| Spec revisions | |
| Fix rounds | |
| Review findings: real / noise / deferred | |
| Regressions introduced | |
| Bugs escaped to production | |
