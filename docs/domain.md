# Domain

> Ortak dil: iş, insanlar ve agent'lar arasında. Burada olmayan bir terim için agent kendi anlamını
> uydurur. Kaynak: `docs/sirket-karnesi-domain-brief.pdf` (Alan Tanım Dokümanı v1.0, Aralık 2026) +
> bootstrap kararları (2026-12-12). Ürün tanımı ve kapsam: `docs/architecture.md`, "System overview".

## Ubiquitous language
<!-- Bir terim = bir anlam: kod, spec ve konuşmada. Kod tarafında İngilizce karşılık kullanılır. -->

| Term | Meaning | Notes / not to be confused with |
|---|---|---|
| Kurum (Organization) | Kiracı: ürünü kullanan KOBİ. Ad, para birimi (v1: tek), mali yıl başlangıcı, gider kategorileri. | Müşteri değildir. Her veri bir kuruma aittir (BR-1). |
| Kullanıcı (User) | Bir kuruma ait kişi; rolü: Sahip, Satış, Finans, Görüntüleyici. | v1'de bir kullanıcı = tek kurum. |
| Müşteri (Customer) | Hafif kart: unvan, iletişim (ad, e-posta, telefon), etiketler. Teklif ve işlerin bağlandığı çapa. | CRM kaydı değildir: iletişim geçmişi/aktivite yok. |
| Teklif (Quote) | `TKF-YYYY-NNN` kimlikli, sürümlü teklif. Durum makinesi BR-3. | Revizyon ayrı teklif değildir. |
| Revizyon (QuoteRevision) | Teklifin sürümü (R0, R1, …): tutar, kapsam notu, tarih. Sadece eklenir. | Son sürüm = geçerli tutar (BR-4). |
| İş (Job) | Sözleşme: kazanılan tekliften ya da doğrudan açılan iş, `İŞ-NNN`. | "Görev/task" değildir. |
| Gelir Planı Satırı (RevenueLine) | İşin bir aya düşen planlanan tutarı; durum BEKLİYOR / TAHSİL EDİLDİ. | GECİKTİ bir durum değil, hesaplanır (BR-9). |
| Tahsilat (Collection) | Bir satırın TAHSİL EDİLDİ işaretlenmesi: tarih + isteğe bağlı not. | Fatura değildir. |
| Dağıtım şablonu (Allocation template) | Sözleşme tutarını aylara bölme kuralı: tek seferlik, N eşit taksit, aylık tekrarlı, elle. | |
| Gider (Expense) | Tarih, kategori, tutar, açıklama; tekrarlı olabilir (aylık, bitişli/süresiz). | |
| Hedef (Target) | Ay × metrik; v1 metriği: tahsil edilen gelir. Değişiklikleri tarihçeli. | Çeyrek/yıl hedefi ayların toplamıdır (BR-11). |
| Gerçekleşme (Actual) | Tahsilatlardan hesaplanan gelir (nakit esası, BR-10). | Asla elle girilmez. |
| Teklif Hattı (Pipeline) | Açık (sonuçlanmamış) tekliflerin toplamı ve listesi. | |
| Kazanma oranı (Win rate) | Sonuçlanan teklifler içinde kazanılanların oranı (adet ve tutar bazında). | |
| Projeksiyon | İleriye dönük görünüm: planlı satırlar + tekrarlı giderler, ufuk 12 ay. | Saklanmaz, hesaplanır. |
| Karne (Scorecard) | Hesaplanan görünüm: hedef vs gerçekleşme, açık hat, gelir−gider, geciken tahsilat, projeksiyon. | Varlık değildir, tablosu yoktur (BR-14). |
| Dönem (Period) | Bir ay (`YYYY-AA`); çeyrek ve yıl kurumun mali yılına göre. | Takvim çeyreği varsayılmaz. |
| EventLog | Durum geçişi, revizyon, hedef değişikliği kayıtları: aktör, zaman. Sadece eklenir. | Uygulama log'u değildir. |

## Business rules

- **BR-1:** Her kayıt bir kuruma aittir. Bir kurumun kullanıcısı başka kurumun verisini hiçbir yoldan göremez ve değiştiremez.
- **BR-2:** Teklif kimliği `TKF-YYYY-NNN`: kurum ve yıl başına sıralı, tekrar etmez. İş kimliği `İŞ-NNN`: kurum başına sıralı.
- **BR-3:** Teklif durumları: TASLAK → GÖNDERİLDİ ⇄ REVİZYONDA → KAZANILDI | KAYBEDİLDİ | VAZGEÇİLDİ. Son üçü kesindir; diğer geçişler reddedilir.
- **BR-4:** Revizyonlar sadece eklenir (R0, R1, …); eski sürüm silinmez ve değişmez. Geçerli tutar son sürümün tutarıdır.
- **BR-5:** KAYBEDİLDİ'ye geçişte neden kodu zorunludur: fiyat / rakip / zamanlama / diğer.
- **BR-6:** KAZANILDI bir İş açar; sözleşme tutarı = son revizyon tutarı. Bir teklif en fazla bir İş'e dönüşür. Teklifsiz İş de açılabilir.
- **BR-7:** İş durumları: AKTİF → TAMAMLANDI | İPTAL.
- **BR-8:** Bir İş'in gelir planı satırlarının toplamı sözleşme tutarına eşittir. Bölmede kalan kuruş son taksite eklenir.
- **BR-9:** Satır durumları: BEKLİYOR → TAHSİL EDİLDİ (tahsilat tarihi zorunlu). GECİKTİ = BEKLİYOR ve dönemin son günü geçmiş; gecikme günü = bugün − dönem sonu.
- **BR-10:** Gerçekleşme elle girilmez; tahsil edilen satırlardan, **tahsilat tarihinin ayına** yazılarak hesaplanır (nakit esası). v1'de tahakkuk esası yok.
- **BR-11:** Hedef ay bazındadır; v1 metriği tahsil edilen gelir. Çeyrek/yıl hedefi ayların toplamıdır; elle girilen çeyrek hedefi ile ay toplamı farkı uyarıyla gösterilir.
- **BR-12:** Hedef değişiklikleri tarihçelidir: kim, ne zaman, eski değer.
- **BR-13:** Tekrarlı gider gelecek aylara projeksiyon üretir; o ayın tekrarlı gideri öneri olarak gelir, onayla kayda geçer.
- **BR-14:** Karne ve aylık toplamlar sorguyla hesaplanır; ayrı tabloda tutulmaz.
- **BR-15:** Durum geçişleri, revizyonlar ve hedef değişiklikleri EventLog'a sadece eklenerek yazılır.
- **BR-16:** Tutarlar KDV hariçtir, kurum ayarındaki tek para birimindedir; her ekranda "KDV hariç" yazar.
- **BR-17:** Kısmi tahsilatta satır ikiye bölünür: tahsil edilen kısım TAHSİL EDİLDİ, kalan aynı dönemde yeni BEKLİYOR satır. Toplam sözleşme tutarına eşit kalır (BR-8).
- **BR-18:** Geçmiş aylar v1'de kilitlenmez; düzeltme serbesttir, her değişiklik EventLog'a yazılır.
- **BR-19:** Projeksiyon ufku 12 aydır; bitişli sözleşmede sözleşme sonu ile 12 aydan önce gelen. Süresiz sözleşme ve tekrarlı gider satırları saklanmaz, hesaplanır.
- **BR-20:** Hedef modeli bir metrik alanı taşır (v1'de tek değer: tahsil edilen gelir); yeni metrik migration gerektirmez.

## Key domain invariants

- Kiracılar arası veri erişimi yoktur (BR-1) — hiçbir özellik baskısı bunu gevşetmez.
- Gerçekleşme zincirden akar, elle girilmez (BR-10). Çift veri girişi gerektiren tasarım reddedilir.
- Bir İş'in gelir planı toplamı = sözleşme tutarı, her an (BR-8, BR-17).
- Revizyon ve EventLog kayıtları değişmez ve silinmez (BR-4, BR-15).
- Para kuruş cinsinden tam sayıdır; float hiçbir katmanda yoktur (`docs/conventions.md`, Data rules).

## Sensitive areas

Hassas alan **mekanizma** düzeyinde tanımlıdır: mekanizmayı *kullanan* sıradan bir ekran hassas değildir,
onu *değiştiren* ya da tanımlayan spec hassastır (`Sensitive area: <name>`).

- **Kiracı izolasyonu** — kurum kapsamı mekanizması: `BelongsToOrganization` trait'i, global scope,
  kiracı çözümleme middleware'i, route model binding, kuyrukta kiracı bağlamı. (BR-1)
- **Para hesabı** — Money modülü: kuruş bölme ve dağıtım şablonları (BR-8), kısmi tahsilat (BR-17),
  gerçekleşme ve hedef roll-up'ı (BR-10, BR-11), projeksiyon (BR-19), karne kahraman sayıları.
- **Kimlik ve yetki** — kayıt, giriş (parola, Google/Microsoft), davet, 4 rol ve rol matrisi, Policy'ler
  (`docs/security.md`).
- **Kişisel veri (KVKK)** — kullanıcı e-postaları, müşteri iletişim bilgileri, Excel içe aktarımı,
  e-posta özeti alıcıları.
