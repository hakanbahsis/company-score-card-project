# Spec 0002 — Taslak teklif oluşturma ve Teklif Hattı listesi, Money temeli, B-12

- Status: Draft
- Mode: lite
- Plan: `specs/plans/0002-plan.md`
- Self-critique: pending (G1–G8 insan onayında)

## Intent
Kurum Sahibi ve satış ekibi verdikleri teklifleri tek yerde görmek istiyor. Bugün teklifler dağınık
dosyalarda duruyor; "açıkta ne kadar iş var" sorusunun cevabı yok. Bu spec ile Sahip ya da Satış rolündeki
kullanıcı bir müşteriye `TKF-YYYY-NNN` numaralı **taslak** bir teklif açar. Teklifin ilk sürümü (R0) tutarı
ve kapsam notuyla kaydedilir, kurumun teklifleri Teklif Hattı listesinde görünür. Tutarlar kuruş
hassasiyetinde, hiçbir katmanda float olmadan saklanır ve gösterilir; bu, sonraki zincir adımları için
Money temelini kurar. Aynı adımda kapsam atlatma taramasının kör noktaları (B-12) kapatılır.
Başarı: Sahip ve Satış teklif açabilir; Finans ve Görüntüleyici listeyi görür ama yazamaz; hiçbir kurum
başka kurumun teklifini ya da müşterisini görmez. Bilinçli olarak yapılmayanlar: durum geçişleri (BR-3),
yeni revizyonlar, sonuçlandırma, iş açma, Karne kartlarına veri bağlamak.

## Requirements
- **R-1 Teklif oluşturma:** Sahip ya da Satış rolündeki kullanıcı müşteri, başlık, tutar, isteğe bağlı
  kapsam notu ve teklif tarihi girerek yeni bir teklif açar. Teklif TASLAK durumundadır; ilk sürümü R0,
  girilen tutar ve kapsam notuyla oluşur ve teklifin geçerli tutarı R0'ın tutarıdır (BR-4). Durum, numara
  ve sürüm formdan belirlenemez. Oluşturma bütündür: teklif, R0 ve (gerekiyorsa) yeni müşteri birlikte
  oluşur ya da hiçbiri oluşmaz. Başarıdan sonra kullanıcı Teklif Hattı'na döner ve teklifin numarasını
  içeren bir başarı mesajı görür.
- **R-2 Müşteri:** Müşteri yalnız unvanla tanımlanır. Formda unvan yazılır:
  [NEEDS CLARIFICATION: G1 — Unvan kurum içinde tekil mi, eşleşme nasıl? Öneri: tekil (baştaki/sondaki boşluk yok sayılır, büyük/küçük harf duyarsız); yazılan unvan var olan bir müşteriyle eşleşirse teklif o müşteriye bağlanır, eşleşmezse yeni müşteri açılır; yazarken eşleşen unvanlar öneri olarak listelenir.]
  [NEEDS CLARIFICATION: G2 — Unvanın en fazla uzunluğu? Öneri: 160 karakter.]
- **R-3 Doğrulama:** Müşteri unvanı, başlık, tutar ve teklif tarihi zorunludur. Başlık en fazla 120, kapsam
  notu en fazla 2.000 karakterdir. Teklif tarihi bugünden (İstanbul saati) ileri olamaz.
  [NEEDS CLARIFICATION: G3 — Teklif tarihinin alt sınırı? Öneri: 2000-01-01'den önce olamaz; geçmiş tarih bunun dışında serbest (ileride Excel'den eski teklif aktarımı gelecek).]
  Geçersiz girdide hiçbir teklif, sürüm ya da müşteri oluşmaz; girilen değerler korunur, hata ilgili
  alanın altında Türkçe gösterilir.
- **R-4 Tutar girişi:** Tutar Türk lirası olarak girilir: bin ayracı nokta, kuruş virgülle ve en fazla iki
  hane (`1.100.000` · `1.100.000,50`). Tutar sıfırdan büyük ve en fazla 10.000.000.000 TL olmalıdır. Biçime
  uymayan girdi alan hatası verir. Saklanan değer girilen tutarın kuruş cinsinden tam karşılığıdır;
  yuvarlama yapılmaz.
  [NEEDS CLARIFICATION: G7 — Bin ayracı zorunlu mu, ₺ sembolü ve boşluk kabul edilir mi? Öneri: bin ayracı isteğe bağlı (`1100000` kabul), ama varsa doğru gruplanmalı (`1.10.000` reddedilir); baştaki/sondaki boşluk ve `₺` sembolü yok sayılır; ondalık ayracı olarak nokta (`1100000.50`) kabul edilmez.]
- **R-5 Numaralandırma (BR-2):** Teklif numarası `TKF-YYYY-NNN` biçimindedir; YYYY teklif tarihinin
  yılıdır; NNN o kurumun o yıldaki sıra numarasıdır, 001'den başlar, en az üç hanedir (999'dan sonra
  1000). Numara tekrar etmez ve atlanmaz; aynı anda açılan iki teklif farklı, ardışık numaralar alır.
  Kurumların numaraları birbirinden bağımsızdır.
- **R-6 Teklif Hattı listesi:** Kurumun teklifleri numara, müşteri unvanı, başlık, durum, geçerli tutar ve
  teklif tarihiyle listelenir; sayfa başına 25 teklif.
  [NEEDS CLARIFICATION: G4 — Aynı tarihli tekliflerin sırası? Öneri: teklif tarihi yeniden eskiye, aynı tarihte numara büyükten küçüğe.]
  Tutar tam tutar olarak gösterilir: `₺1.100.000`; kuruş sıfır değilse `₺1.100.000,50`. Ekranda "Tüm
  tutarlar KDV hariç" notu bulunur (BR-16). Hiç teklif yokken boş durum gösterilir.
- **R-7 Yetki (rol matrisi):** Teklif oluşturmak Sahip ve Satış'a açıktır. Finans ve Görüntüleyici listeyi
  görür ama oluşturma girişini görmez; oluşturmayı doğrudan denerse reddedilir ve kayıt oluşmaz.
  [NEEDS CLARIFICATION: G5 — Ret nasıl görünür? Öneri: oluşturma sayfasına doğrudan gidişte Türkçe "Bu işlem için yetkiniz yok" sayfası (403); aksiyonun doğrudan çağrılmasında da aynı ret, kayıt yok.]
  Yetki arayüzde gizlemeyle değil, işlemin kendisinde kontrol edilir. Girişsiz erişim giriş sayfasına
  yönlendirir.
- **R-8 Kiracı izolasyonu (BR-1):** Bir kurumun kullanıcısı başka kurumun tekliflerini ve müşterilerini
  listede, öneride ya da herhangi bir yoldan göremez; başka kurumun müşterisine teklif bağlayamaz.
- **R-9 Menü:** Menüde "Karne" ve "Teklif Hattı" bulunur. Bu, spec 0001'deki "menüde yalnız Karne"
  davranışını (0001 R-5, AC-7) bilinçli olarak değiştirir.
- **R-10 Para kuralları:** Para her katmanda kuruş cinsinden tam sayıdır; girdi çözümleme ve biçimleme tek
  bir yerde (Money) yapılır ve Money çerçeve bağımlılığı taşımaz (`docs/architecture.md`, Forbidden
  dependencies 1). Bu kurallar check'te zorlanır.
- **R-11 Kapsam atlatma taraması (B-12):** Kurum kapsamını atlatan bilinen yollar Tenancy modülü ve
  migration'lar dışında check'te yakalanır: kapsamsız model sorgusu, model ya da sorgu üzerinden bağlantıya
  erişim, bağlantının metin adıyla container'dan çözülmesi; tarama uygulama kodunun yanında rota ve görünüm
  dosyalarını da kapsar.

## User experience
- **Flow:** Karne → menüden Teklif Hattı → (Sahip/Satış) "Yeni teklif" → form → Kaydet → Teklif Hattı'na
  dönüş, başarı mesajı ve yeni teklif listenin başında.
  [NEEDS CLARIFICATION: G6 — Müşteri alanı nasıl çalışır? Öneri: tek metin alanı; yazdıkça kurumun eşleşen müşteri unvanları öneri listesinde çıkar (klavyeyle seçilebilir); listede olmayan unvan kaydedilince yeni müşteri açılır ve formda "yeni müşteri oluşturulacak" ipucu görünür.]
- **States:**
  - Teklif Hattı: boş durum (mesaj; Sahip/Satış için "Yeni teklif" düğmesi) · dolu liste · birden çok sayfa
    · başarı mesajı (yeni teklifin numarasıyla) · Finans/Görüntüleyici görünümü ("Yeni teklif" yok) ·
    girişsiz erişim (giriş sayfasına yönlendirme).
  - Yeni teklif formu: boş form (tarih bugünle dolu) · müşteri önerileri · gönderiliyor (düğme devre dışı)
    · doğrulama hatası (alan altında Türkçe mesaj, değerler korunur) · yetkisiz erişim (ret sayfası).
- **Design reference:** `docs/sirket-karnesi-domain-brief.pdf` v1.0, Teklif Hattı ekranı — bilgi mimarisi
  için. Form için tasarım yok — yukarıdaki akış tasarımdır.
- **Accessibility:** Form yalnız klavyeyle doldurulup gönderilebilir (müşteri önerileri dahil); her alanın
  görünür etiketi vardır; hata mesajı ilgili alana bağlıdır; metin kontrastı WCAG AA.

## Constraints & out of scope
- Sensitive area: Para hesabı
- Sensitive area: Kiracı izolasyonu
- Sensitive area: Kimlik ve yetki
- Arayüz yalnız Türkçe; tek para birimi (kurumun para birimi, v1'de TRY).
- **Out of scope:** durum geçişleri ve durum makinesi (BR-3), yeni revizyon (R1…), sonuçlandırma ve kayıp
  nedeni (BR-5), iş açma (BR-6); teklif detay ve düzenleme ekranı; teklif silme; müşteri ekranı, müşteri
  iletişim bilgileri ve etiketleri (KVKK — ayrı spec); liste filtresi, arama ve toplam satırı; Karne
  kartlarına veri bağlamak ve kısaltmalı tutar (`₺1,10M`); kuruş bölme ve dağıtım (BR-8); EventLog'a yazma
  (BR-15 — Audit modülüyle durum makinesi spec'ine; o zamana kadar R0 değişmez kayıt olarak durur);
  teklif PDF'i; Karne'nin telefon düzeni (B-11).
- [NEEDS CLARIFICATION: G8 — Boyut: iki kullanıcı yeteneği (oluşturma, listeleme) + iki teknik temel, 13 kriter. Bölünsün mü? Öneri: tek spec kalsın — Money ve B-12'nin tek başına kullanıcı değeri yok, liste ile oluşturma birbirini test eder; "Split: proposed (0002 Money+B-12 / 0003 teklif); kept as one" olarak yazılır.]

## Acceptance criteria
- [ ] AC-1 — Sahip, var olan bir müşteriye başlık, `1.100.000,50` tutar, kapsam notu ve bugünün tarihiyle teklif açar: teklif TASLAK, numarası `TKF-<yıl>-001`, tek sürümü R0 ve R0 tutarı 110.000.050 kuruştur; kullanıcı Teklif Hattı'na döner, başarı mesajı numarayı içerir ve teklif listenin başındadır. Satış rolü de aynı şekilde teklif açabilir.
- [ ] AC-2 — Müşteri: [NEEDS CLARIFICATION: G1/G2 kararlarına göre — eşleşen unvan (harf büyüklüğü ve boşluk farkıyla) var olan müşteriyi kullanır, yeni unvan yeni müşteri açar; 160/161 karakter sınırı.] Teklif oluşturulamazsa yeni müşteri de oluşmaz.
- [ ] AC-3 — Numaralandırma: aynı kurumda ikinci teklif `-002` alır; geçen yılın tarihli teklif o yılın dizisinden numara alır; ikinci kurumun ilk teklifi kendi `-001`'idir; aynı anda açılan iki teklif farklı ve ardışık numara alır; 999. tekliften sonraki `-1000` olur.
- [ ] AC-4 — Doğrulama: boş zorunlu alanlar, 121 karakterlik başlık, 2.001 karakterlik kapsam notu, yarının tarihi [NEEDS CLARIFICATION: G3 alt sınırı] her biri ilgili alanda Türkçe hata verir ve hiçbir teklif, sürüm ya da müşteri oluşmaz; girilen değerler korunur. 120 karakter başlık, 2.000 karakter not ve bugünün tarihi kabul edilir.
- [ ] AC-5 — Tutar: `1.100.000` → 110.000.000 kuruş, `1.100.000,50` → 110.000.050, `0,01` → 1, `10.000.000.000` → 1.000.000.000.000 kabul edilir; `0`, `-5`, `1.100.000,505`, `10.000.000.000,01`, `abc`, boş değer reddedilir [NEEDS CLARIFICATION: G7 — bin ayracı / ₺ / boşluk örnekleri]. Hiçbir katmanda float kullanılmaz (R-10).
- [ ] AC-6 — Liste: sütunlar numara, müşteri, başlık, durum ("Taslak"), tutar, tarih; sıralama [NEEDS CLARIFICATION: G4]; 26. teklif ikinci sayfadadır; tutarlar `₺1.100.000` ve `₺1.100.000,50` biçimindedir; "Tüm tutarlar KDV hariç" notu görünür.
- [ ] AC-7 — Boş durum: teklifi olmayan kurumda Teklif Hattı boş durum mesajını gösterir; Sahip ve Satış "Yeni teklif" düğmesini görür.
- [ ] AC-8 — Yetki: Finans ve Görüntüleyici Teklif Hattı'nı görür, "Yeni teklif" düğmesini görmez; oluşturma sayfasına doğrudan gidiş ve oluşturma işleminin doğrudan çağrılması reddedilir [NEEDS CLARIFICATION: G5] ve kayıt oluşmaz. Girişsiz Teklif Hattı ve form giriş sayfasına yönlendirir.
- [ ] AC-9 — Kiracı izolasyonu: iki kurum varken A'nın kullanıcısı listede ve müşteri önerilerinde yalnız A'nın kayıtlarını görür; B'nin müşterisinin unvanı A'da yazılırsa A'da yeni müşteri açılır (B'ninkine bağlanmaz); B'ye ait bir müşteri ya da teklif kimliği doğrudan gönderilirse işlem reddedilir ve B'nin verisi değişmez.
- [ ] AC-10 — Menüde "Karne" ve "Teklif Hattı" bulunur, ikisi de çalışır (0001 AC-7'nin menü maddesi bu spec ile değişir).
- [ ] AC-11 — Mimari kurallar check'te zorlanır: Money çerçeve bağımlılığı (`Illuminate\*`, Eloquent, `DB`) kullanmaz; kapsam atlatma taraması R-11'deki yolları (kapsamsız model sorgusu, bağlantıya erişim, metin adıyla bağlantı çözümü; rota ve görünüm dosyaları) yakalar — her yol bir kasıtlı kırmayla kırmızıya döner.
- [ ] AC-12 — Erişilebilirlik: form yalnız klavyeyle doldurulup gönderilir (müşteri önerisi seçimi dahil), her alan etiketlidir, hata mesajı alana bağlıdır, gönderim sırasında düğme devre dışıdır.
- [ ] AC-13 — `./scripts/check --fast` ve `./scripts/check` yerelde yeşil, CI'da full profil yeşildir.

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
