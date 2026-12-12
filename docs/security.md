# Security

> Her plan ve review'ın uyacağı temel kurallar (bootstrap, 2026-12-12). Kimlik/yetki ve kişisel veri
> hassas alandır (`docs/domain.md`).

## Secrets
- Secrets never enter the repo, specs, prompts, or chat. `.env` is gitignored; provide `.env.example`.
- Agents never print secret values, even when debugging.
- OAuth client secret'ları (Google/Microsoft), SMTP ve veritabanı parolaları sadece `.env`'de.

## Input & output
- Her girdi sınırda doğrulanır: Form Request ya da Livewire `#[Validate]` kuralları (tutar ≥ 0 kuruş,
  dönem geçerli ay, enum değerleri). Domain kuralları Action içinde ikinci kez kontrol edilir.
- Blade'de sadece `{{ }}`; **`{!! !!}` yasaktır** — istisna yalnız ADR ile.
- CSRF koruması açık (Laravel varsayılanı). Canlıda `APP_DEBUG=false` zorunlu.
- Hata mesajlarında SQL, stack trace, dosya yolu yok (`docs/conventions.md`, Error handling).
- Excel yüklemeleri: sadece `.xlsx`, boyut sınırı, MIME kontrolü; dosya işlendikten sonra silinir.

## AuthN / AuthZ
- **Varsayılan reddet:** kayıt, giriş ve davet kabulü dışındaki her route `auth` arkasında.
- **Kayıt:** açık kayıt sadece yeni kurum kurar (Organization + Sahip). Diğer kullanıcılar yalnız Sahip'in
  davetiyle katılır; davet bağlantısı tek kullanımlık, 7 günde geçersiz.
- **Google/Microsoft girişi** sadece mevcut ya da davetli kullanıcının **doğrulanmış** e-postasıyla;
  bu yoldan otomatik kayıt yok.
- Giriş rate limiting; parola ≥ 12 karakter (`Password::defaults`); girişte oturum yenilenir;
  cookie'ler secure + httpOnly.
- Yetki **Policy'lerde** tanımlanır ve **her Action içinde** kontrol edilir; buton gizlemek yetki değildir.
- Kiracı izolasyonu her sorguda global scope ile (BR-1, `docs/architecture.md`).

**Rol matrisi** (hepsi kurum içinde; bir izin listesidir — satır eklemek kendi mini-spec'ini ister,
`docs/testing.md` "Lists that grow"):

| İşlem | Sahip | Satış | Finans | Görüntüleyici |
|---|---|---|---|---|
| Karneyi görmek, her şeyi okumak | ✓ | ✓ | ✓ | ✓ |
| Müşteri ve teklif yazmak, sonuçlandırmak | ✓ | ✓ | – | – |
| Teklifsiz İş açmak, gelir planı, tahsilat | ✓ | – | ✓ | – |
| Gider | ✓ | – | ✓ | – |
| Hedef koymak | ✓ | – | – | – |
| Kullanıcı/davet yönetimi, kurum ayarları, Excel içe aktarım | ✓ | – | – | – |

Kazanılan tekliften İş otomatik açılır (BR-6); bunun için Satış'a İş yazma yetkisi gerekmez.

**Kişisel veri (KVKK):** sadece gerekli veri tutulur (müşteri iletişimi: ad, e-posta, telefon). Kişisel
veri log'a yazılmaz. Yüklenen Excel dosyaları işlendikten sonra silinir. Haftalık özet yalnız kurum
kullanıcılarına gider, kullanıcı aboneliği kapatabilir. Müşteri kartı silinince iletişim bilgisi silinir;
bağlı teklifler unvanla kalır.

## Dependencies
- Yeni Composer/npm paketi **plan içinde gerekçesiyle önerilir, insan onayı ister**.
- Kontrol: lisans (MIT/BSD/Apache tercih; GPL yok), son 12 ayda bakım, `composer audit` / `npm audit` temiz.
- `composer audit` check'in bir adımıdır. Lock dosyaları (`composer.lock`, `package-lock.json`) commit edilir.

## Review lens
Security is a mandatory dimension of every independent review (see `prompts/review.md`), not a
separate afterthought phase.
