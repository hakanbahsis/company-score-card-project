# Spec 0001 — Walking skeleton: kurum kaydı, Sahip girişi, boş Karne

- Status: In progress
- Mode: lite
- Plan: `specs/plans/0001-plan.md`
- Self-critique: done

## Intent
Şirket Karnesi'nin ilk uçtan uca dilimi. Bir KOBİ yöneticisi kayıt olur: bu, kurumunu ve kendisini
**Sahip** olarak oluşturur; giriş yapar ve kendi kurumunun (henüz boş) Karne ekranını görür. Asıl amaç
temeldir: uygulama iskeleti, kiracı kapsamı mekanizması ve `scripts/check`'in yerelde ve CI'da gerçek
adımlarla koşması — sonraki her özellik bunun üstüne eklenir. Başarı: iki ayrı kurum kayıt olabilir, her
biri yalnız kendi verisini görür, check fast ve full yeşildir. Bilinçli olarak yok: teklif, iş, gider, hedef
işlevleri; davet; parola sıfırlama; e-posta doğrulama; Google/Microsoft girişi; Excel; e-posta gönderimi.

## Requirements
- **R-1 Kayıt:** Ziyaretçi kurum adı, ad soyad, e-posta, parola ve parola tekrarı ile kayıt olur. Kayıt yeni
  bir kurum (para birimi TRY, mali yıl başlangıcı Ocak — varsayılan, formda sorulmaz) ve bu kuruma ait,
  **Sahip** rolünde bir kullanıcı oluşturur; kullanıcı giriş yapmış olarak Karne'ye ulaşır. Kayıt
  bütündür: kullanıcı oluşturulamazsa kurum da oluşmaz.
- **R-2 Kayıt doğrulaması:** Tüm alanlar zorunludur; e-posta geçerli biçimde olmalı; parola en az 12
  karakter olmalı ve tekrarıyla aynı olmalı. E-posta sistem genelinde tekildir (büyük/küçük harf farkı
  aynı e-posta sayılır); e-posta baştaki/sondaki boşluklardan arındırılıp küçük harfle saklanır. En fazla
  uzunluklar: kurum adı 120, ad soyad 120, e-posta 254 karakter. Kurum adı tekil değildir. Geçersiz
  girdide hiçbir kurum ya da kullanıcı oluşmaz.
- **R-3 Giriş:** Kayıtlı kullanıcı e-posta ve parolasıyla giriş yapar ve Karne'ye ulaşır. Hatalı girişte
  mesaj, e-postanın kayıtlı olup olmadığını ele vermez. Ardışık başarısız denemeler sınırlanır.
- **R-4 Çıkış ve erişim:** Kullanıcı çıkış yapabilir. Giriş yapmamış biri Karne'ye ulaşamaz; giriş
  sayfasına yönlendirilir. Giriş yapmış biri kayıt ya da giriş sayfasına giderse Karne'ye yönlendirilir.
  Oturum 120 dakika hareketsizlikte sona erer.
- **R-5 Boş Karne:** Karne ekranı kurum adını, kullanıcının adını ve rolünü, dört kahraman sayının
  (hedef→gerçekleşme, açık teklif hattı, bu ay gelir−gider, geciken tahsilat) boş halini ve "Tüm tutarlar
  KDV hariç" notunu gösterir. Menüde yalnız "Karne" vardır.
- **R-6 Kiracı izolasyonu (BR-1):** Kuruma ait her kayıt, oturum açan kullanıcının kurumuyla sınırlıdır.
  Kurum bağlamı olmadan kuruma ait kayıt okunmaya çalışılırsa sistem tüm kayıtları döndürmez, hata verir
  (kapalı başarısızlık).
- **R-7 Doğrulama sözleşmesi:** `scripts/check` gerçek adımlarla (stil, tip analizi, unit+arch testleri,
  bağımlılık denetimi, feature testleri) fast ve full profilde koşar; CI aynı sözleşmeyi full koşar.

## User experience
- **Flow:** Ziyaretçi → Kayıt ol → (başarı) Karne. Kayıtlı kullanıcı → Giriş → Karne → Çıkış → Giriş sayfası.
  Giriş ve kayıt sayfaları birbirine bağlantı verir.
- **States:**
  - Kayıt: boş form · gönderiliyor (düğme devre dışı) · doğrulama hatası (alan altında Türkçe mesaj, girilen
    değerler korunur, parola alanları boşaltılır) · başarı (Karne'ye yönlendirme).
  - Giriş: boş form · gönderiliyor · hatalı bilgi (genel mesaj) · çok fazla deneme (bekleme süresiyle mesaj)
    · başarı.
  - Karne: boş durum (dört kartta "Henüz veri yok") · girişsiz erişim (giriş sayfasına yönlendirme).
- **Design reference:** `sirket-karnesi-domain-brief.pdf` v1.0, Ekran 1 (Karne) — bilgi mimarisi için
  (yan menü, üst bilgi, dört kart). Kayıt/giriş için tasarım yok — yukarıdaki akış tasarımdır.
- **Accessibility:** Formlar yalnız klavyeyle doldurulup gönderilebilir; her alanın görünür etiketi
  vardır; hata mesajı ilgili alana bağlıdır (ekran okuyucu ilişkisi); metin kontrastı WCAG AA.

## Constraints & out of scope
- Sensitive area: Kiracı izolasyonu
- Sensitive area: Kimlik ve yetki
- Arayüz yalnız Türkçe. Tutarlar gösterilmez (veri yok).
- **Out of scope:** davet ve diğer roller (Satış, Finans, Görüntüleyici) — rol alanı tanımlanır, yalnız
  Sahip atanır; parola sıfırlama; e-posta doğrulama; Google/Microsoft girişi; kurum ayarları ekranı;
  Karne'nin gerçek hesapları; diğer dört ekran; e-posta gönderimi; Excel; "beni hatırla";
  Karne'nin telefon düzeni (Karne hesaplarını getiren spec'e).
- Split: proposed (kayıt+giriş ayrı spec'ler); kept as one — hakanbahsis, 2026-12-12, walking skeleton
  tanımı gereği en küçük uçtan uca dilim.
- Ortam: full profil yerelde çalışan bir MySQL 8.4 ister; profil kararı PLAN kapısında (R-13).

## Acceptance criteria
- [ ] AC-1 — Geçerli bilgilerle kayıt: yeni bir kurum (TRY, Ocak) ve bu kuruma ait Sahip rolünde kullanıcı oluşur; kullanıcı giriş yapmış olarak Karne'yi görür.
- [ ] AC-2 — Kayıt doğrulaması: boş zorunlu alan, geçersiz e-posta, 11 karakterlik parola, tekrarı uyuşmayan parola her biri ilgili alanda Türkçe hata verir ve hiçbir kurum/kullanıcı oluşmaz; 12 karakterlik parola kabul edilir.
- [ ] AC-3 — Kayıtlı bir e-postayla (harf büyüklüğü farklı olsa da) kayıt reddedilir, alan hatası gösterilir, yeni kayıt oluşmaz.
- [ ] AC-4 — Doğru e-posta+parola ile giriş Karne'ye götürür; yanlış parola ve kayıtsız e-posta aynı genel hata mesajını verir.
- [ ] AC-5 — Aynı e-posta+IP için 5 başarısız denemeye izin verilir; 6. deneme (doğru parolayla bile) bekleme süresini belirten mesajla reddedilir; 60 saniye sonra doğru parolayla giriş yeniden mümkündür.
- [ ] AC-6 — Çıkış sonrası ve hiç giriş yapılmadan Karne'ye erişim giriş sayfasına yönlendirir; giriş yapmış kullanıcı kayıt ya da giriş sayfasını açınca Karne'ye yönlendirilir.
- [ ] AC-7 — Karne kurum adını, kullanıcı adını, "Sahip" rolünü, dört kartın "Henüz veri yok" halini ve "Tüm tutarlar KDV hariç" notunu gösterir; menüde yalnız "Karne" bulunur.
- [ ] AC-8 — İki kurum varken A kurumunun kullanıcısı Karne'de yalnız A'nın adını görür; A'nın oturumunda kullanıcı sorgusu (bu spec'te kuruma ait tek model) B'nin kullanıcılarını döndürmez; kurum bağlamı olmadan kuruma ait kayıt okumak hata verir.
- [ ] AC-9 — Mimari kurallar check'te zorlanır: kiracıya ait her model kurum kapsamını kullanır; kapsamı atlatan ham sorgu ve kapsam kaldırma Tenancy modülü ve migration'lar dışında yoktur (`docs/architecture.md` Forbidden dependencies 2, 3).
- [ ] AC-10 — Formlar klavyeyle doldurulup gönderilebilir, her alan etiketlidir, hata mesajı alana bağlıdır; gönderim sırasında düğme devre dışıdır.
- [ ] AC-11 — `./scripts/check --fast` ve `./scripts/check` yerelde gerçek adımlarla yeşildir (test sayısı > 0) ve CI'da full profil yeşildir.

## Definition of Done
- [ ] Every acceptance criterion mapped to proof (test or reproducible observation)
- [ ] `scripts/check` green
- [ ] Independent review done; real findings fixed, noise rejected with written rationale, deferred ones in `specs/backlog.md`
- [ ] Docs / ADRs updated if behavior or architecture changed
- [ ] Spec moved to `specs/done/` (it becomes immutable there)

## Scorecard (fill at ship — honest numbers make the process improvable)
| Metric | Value |
|---|---|
| Spec revisions | 0 (onaydan sonra değişmedi) |
| Fix rounds | 3 (fix-1 review r1, fix-2 review r2, fix-3 VERIFY r1) |
| Review findings: real / noise / deferred | 8 / 6 / 6 (review ve VERIFY turları toplamı; deferred → B-7…B-12) |
| Regressions introduced | 0 |
| Bugs escaped to production | 0 (henüz üretimde değil) |
