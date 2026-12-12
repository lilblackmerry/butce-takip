# Bütçe Takip — Kişisel Harcama ve Bütçe Takip Uygulaması

İnternet Programcılığı II (MBP281) dönem projesi.

**GitHub:** https://github.com/lilblackmerry/butce-takip

Öğrenciler ve çalışanlar için, günlük harcamaları tek bir yerde kaydeden, aylık bütçeye göre kalan tutarı gösteren ve bütçe aşımında uyaran bir PHP web uygulaması.

## Çalışan özellikler

| Özellik | Nasıl çalışıyor |
|---|---|
| **CRUD** | Harcama ekleme, listeleme, düzenleme ve silme (`form.php`, `save.php`, `index.php`, `delete.php`) |
| **Kalıcı veri** | Harcamalar `data/expenses.json`, bütçe `data/settings.json` dosyasında. Okuma ve yazmayı yalnızca PHP yapar. JSON bozuksa mevcut veri boş listeyle ezilmez. |
| **Değişmeyen kimlik** | Her kaydın `e_` ile başlayan benzersiz `id` alanı var. Güncelleme ve silme liste sırasına göre değil `id` ile yapılır (aynı açıklamalı iki “Market alışverişi” kaydı ile denenebilir). |
| **Giriş** | Parola `password_hash` ile hashlenmiş olarak `data/users.json` içinde saklanır, girişte `password_verify` ile kontrol edilir. Giriş durumu PHP `session` ile tutulur. Bütün sayfalar ve veri değiştiren işlemler sunucuda `require_login()` ile korunur. Çıkış oturumu kapatır. |
| **Aylık özet ve bütçe** | Seçilen ayın toplam harcaması, kategori dağılımı, kalan bütçe. %80'de uyarı, aşımda kırmızı uyarı. |
| **Filtre** | Ay ve kategoriye göre filtreleme. Filtre sonucu yoksa “Uygun kayıt bulunamadı”, hiç kayıt yoksa “Henüz kayıt eklenmedi” mesajı. |
| **localStorage** | Tema (açık/koyu), para birimi gösterimi (₺ / $ / €) ve son kullanılan filtre saklanır; sayfa yeniden açıldığında uygulanır. |
| **Doğrulama** | HTML kontrollerine ek olarak PHP tarafında (`validate_expense`): tutar boş/sayı değil/≤0/çok büyük, kategori listede yok, tarih geçersiz veya gelecekte, açıklama boş/çok kısa/çok uzun. Hata, ilgili alanın altında gösterilir. |
| **Güvenlik** | Ekrana yazılan her veri `htmlspecialchars` ile kaçırılır, formlarda CSRF anahtarı var, `data/` ve `includes/` klasörleri `.htaccess` ile webden erişime kapalı. |

## Kurulum ve çalıştırma

### XAMPP (Windows / macOS)
1. Bu depoyu indirin (GitHub → **Code → Download ZIP**) veya `git clone` ile alın.
2. Klasörü `butce-takip` adıyla XAMPP'in `htdocs` klasörüne koyun:
   - Windows: `C:\xampp\htdocs\butce-takip`
   - macOS: `/Applications/XAMPP/htdocs/butce-takip`
3. XAMPP Control Panel'de **Apache**'yi başlatın (MySQL gerekmez).
4. Tarayıcıda açın: **http://localhost/butce-takip/**

### MAMP (macOS)
1. Klasörü `/Applications/MAMP/htdocs/butce-takip` olarak koyun.
2. MAMP'ı açıp **Start** deyin.
3. Tarayıcıda açın: **http://localhost:8888/butce-takip/** (MAMP varsayılan portu 8888)

> macOS'ta kayıt eklerken “Veri dosyasına yazılamadı” hatası alırsanız Terminal'de klasöre yazma izni verin:
> `chmod -R 777 /Applications/XAMPP/htdocs/butce-takip/data`

PHP 8.0 veya üzeri gerekir (XAMPP/MAMP'ın güncel sürümleriyle gelir).

## Veri dosyaları

```
data/
├── expenses.json   # harcamalar (id, amount, category, date, description)
├── settings.json   # aylık bütçe (monthly_budget)
├── users.json      # kullanıcı adı ve parola hashi
└── .htaccess       # klasörü webden erişime kapatır
```

Depodaki örnek harcamalar sentetiktir (gerçek kişisel veri değildir).

## Deneme hesabı

| Kullanıcı adı | Parola |
|---|---|
| `demo` | `Demo123!` |

Bu hesap yalnızca bu projeye aittir. Üyelik ekranı yoktur; hesap `data/users.json` içinde önceden hazırlanmıştır.

## localStorage'da saklananlar

| Anahtar | Değer | Nerede uygulanır |
|---|---|---|
| `theme` | `light` / `dark` | Sayfa yüklenirken `<html data-theme>` ayarlanır |
| `currency` | `TRY` / `USD` / `EUR` | Tutarlar `Intl.NumberFormat` ile seçilen sembolle yazılır |
| `lastFilter` | `{"month":"2026-11","category":"yemek"}` | Ana sayfa filtresiz açılırsa son filtreye yönlendirir |

Parola, parola hashi ve giriş bilgisi localStorage'da **saklanmaz**.

## Dosya yapısı

```
butce-takip/
├── index.php            # aylık özet + harcama listesi + filtre (korumalı)
├── form.php             # ekleme / düzenleme formu
├── save.php             # ekleme ve güncelleme işlemi (POST)
├── delete.php           # silme işlemi (POST)
├── budget.php           # aylık bütçeyi kaydetme (POST)
├── login.php            # giriş
├── logout.php           # çıkış
├── includes/
│   ├── functions.php    # ortak fonksiyonlar
│   ├── header.php       # her sayfanın üst kısmı
│   ├── footer.php       # her sayfanın alt kısmı
│   └── .htaccess        # klasörü webden kapatır
├── assets/
│   ├── style.css        # görünüm, açık/koyu tema
│   └── app.js           # localStorage tercihleri
├── data/                # JSON veri dosyaları
├── .gitignore
└── README.md
```

## Dosyalar tek tek

### `includes/functions.php` — ortak fonksiyonlar
Bütün PHP sayfaları ilk satırda bu dosyayı `require` eder. `session_start()` burada çağrılır.

| Fonksiyon / sabit | Görevi |
|---|---|
| `EXPENSES_FILE`, `USERS_FILE`, `SETTINGS_FILE` | JSON dosyalarının yolları |
| `CATEGORIES` | İzin verilen kategoriler (anahtar → ekranda görünen ad). Formdaki seçenekler ve doğrulama buradan gelir. |
| `read_json($dosya)` | Dosyayı okuyup diziye çevirir. Dosya yoksa `[]`, **bozuksa `null`** döner. `null` gelince sayfalar yazma yapmaz; böylece veri boş listeyle ezilmez. |
| `write_json($dosya, $veri)` | `json_encode` ile okunur biçimde (Türkçe karakterler korunarak) yazar. `LOCK_EX` aynı anda iki yazmayı engeller. |
| `is_logged_in()`, `require_login()` | Oturumda kullanıcı var mı? Yoksa `login.php`'ye yönlendirir. Her korumalı sayfanın ve her işlem dosyasının başında çağrılır. |
| `set_flash()`, `get_flash()` | Bir sonraki sayfada bir kez gösterilecek başarı/hata mesajı. |
| `csrf_token()`, `check_csrf()` | Formlara gizli anahtar koyar ve gelen formda kontrol eder (sahte istek koruması). |
| `validate_expense($girdi)` | Tutar, kategori, tarih ve açıklamayı kontrol eder. `alan => hata mesajı` dizisi döner; boşsa veri geçerlidir. |
| `e($metin)` | `htmlspecialchars` kısaltması. Ekrana yazılan her veri buradan geçer (XSS koruması). |
| `money($tutar)` | 1234.5 → `1.234,50` |
| `find_index($liste, $id)` | Kaydı **id ile** bulur, sırasını döner; bulamazsa `-1`. |
| `month_name('2026-12')` | → `Aralık 2026` |

### `login.php` — giriş
- GET ile açılınca formu gösterir. POST ile gelince kullanıcı adı ve parolanın boş olmadığını kontrol eder.
- `users.json` içinde kullanıcıyı arar, `password_verify($parola, $hash)` ile parolayı hash ile karşılaştırır.
- Doğruysa `session_regenerate_id(true)` ile yeni oturum kimliği alır (oturum sabitleme saldırısına karşı) ve `$_SESSION['user']` değerini yazar.
- Yanlışsa “Kullanıcı adı veya parola hatalı.” Hangi bilginin yanlış olduğu bilerek söylenmez.

### `logout.php` — çıkış
`$_SESSION` dizisini boşaltır ve `session_destroy()` ile oturumu kapatır. Sonra korunan sayfalara erişim kapanır.

### `index.php` — ana sayfa
1. `require_login()` çalışır.
2. `expenses.json` ve `settings.json` okunur.
3. Adres çubuğundan gelen `month` (YYYY-AA) ve `category` kontrol edilir. Geçersiz değerler yok sayılır.
4. `array_filter` ile süzülür, `usort` ile en yeni tarih üste gelir.
5. **Aylık özet:** Seçilen ayın (filtre yoksa bu ayın) toplamı, kategori toplamları, kalan bütçe ve kullanım yüzdesi hesaplanır. %80 ve üstünde sarı, bütçe aşılınca kırmızı uyarı çıkar.
6. **Boş durumlar:** Hiç kayıt yoksa “Henüz kayıt eklenmedi”, filtre sonucu yoksa “Uygun kayıt bulunamadı” gösterilir.
7. Tutarlar `data-amount` özelliğiyle basılır; `app.js` bunları seçilen para birimiyle biçimlendirir.

### `form.php` — ekleme / düzenleme formu
- Adreste `?id=` yoksa boş “Yeni harcama” formu, varsa o kaydın bilgileriyle dolu “Harcamayı düzenle” formu.
- id ile kayıt bulunamazsa “Düzenlenmek istenen kayıt bulunamadı.” mesajıyla listeye döner.
- `save.php` hata bulduysa, hataları ve girilen değerleri oturumdan alır. Her hata ilgili alanın altında kırmızı yazılır, girilen değerler kaybolmaz.

### `save.php` — ekleme ve güncelleme (POST)
1. `require_login()` → `check_csrf()`
2. `validate_expense($_POST)` → hata varsa forma geri döner.
3. `read_json` → `null` ise yazmadan durur.
4. Formdaki `id` **boşsa ekleme:** `'e_' . bin2hex(random_bytes(6))` ile yeni benzersiz id üretilir ve listenin sonuna eklenir.
   **Doluysa güncelleme:** `find_index` ile kayıt bulunur, aynı id ile üzerine yazılır; yeni kayıt oluşmaz.
5. `write_json` → “Harcama eklendi / güncellendi.” mesajıyla listeye döner.

### `delete.php` — silme (POST)
Giriş ve CSRF kontrolünden sonra kaydı id ile bulur ve `array_splice` ile **yalnızca o kaydı** çıkarır. Kayıt yoksa veri değiştirilmez ve hata gösterilir. Silme düğmesi JavaScript ile onay sorar.

### `budget.php` — aylık bütçe (POST)
Bütçenin sayı olduğunu ve negatif olmadığını PHP'de kontrol eder, `settings.json` içine `monthly_budget` olarak yazar.

### `includes/header.php` ve `includes/footer.php`
Her sayfada tekrar eden HTML. Üst kısımda logo, para birimi seçimi, tema düğmesi, giriş yapan kullanıcı ve Çıkış düğmesi; ayrıca flash mesajı burada gösterilir. `<head>` içindeki küçük betik temayı sayfa çizilmeden uygular (beyaz yanıp sönme olmaz).

### `assets/app.js` — localStorage
1. **Tema:** Düğmeye basınca `localStorage.setItem('theme', ...)`. Açılışta okunup `<html data-theme>` ayarlanır.
2. **Para birimi:** Seçim `currency` anahtarına yazılır. Açılışta `Intl.NumberFormat('tr-TR', {style:'currency'})` ile bütün `.money` alanları yeniden yazılır.
3. **Son filtre:** Filtrele'ye basınca ay ve kategori `lastFilter` olarak saklanır. Ana sayfa filtresiz açılırsa `location.replace` ile kayıtlı filtreye gider. Temizle'ye basınca silinir.
4. Silme formlarına `confirm()` onayı ekler.

### `assets/style.css`
Renkler CSS değişkenleriyle (`--bg`, `--text` ...) tanımlı. `[data-theme="dark"]` seçicisi bu değişkenleri değiştirerek koyu temayı uygular.

### `data/.htaccess` ve `includes/.htaccess`
`Require all denied` satırı Apache'ye bu klasörlerdeki dosyaları tarayıcıya vermemesini söyler. Örneğin `http://localhost/butce-takip/data/users.json` adresi **403 Forbidden** döner.

### `.gitignore`
İşletim sistemi dosyaları (`.DS_Store`, `Thumbs.db`), editör ayarları (`.vscode/`, `.idea/`), gizli yapılandırma (`.env`), log ve geçici dosyalar depoya eklenmez. `data/*.json` dosyaları bilerek **eklenir**, çünkü uygulama demo hesabı ve örnek verilerle çalışır.

## Veri akışı (örnek: yeni harcama ekleme)

```
form.php  --POST-->  save.php
                       ├─ require_login()      giriş var mı?
                       ├─ check_csrf()         form bizim sayfamızdan mı?
                       ├─ validate_expense()   alanlar geçerli mi? değilse → form.php (hatalarla)
                       ├─ read_json()          mevcut liste (bozuksa dur)
                       ├─ yeni id üret, listeye ekle
                       └─ write_json()         data/expenses.json
                                   │
              index.php  <──yönlendirme── "Harcama eklendi."
              read_json() → filtrele → sırala → özet hesapla → ekrana yaz
              app.js → localStorage'daki tema / para birimi / filtreyi uygula
```

## Bilinen eksikler

- Para birimi seçimi yalnızca gösterim sembolünü değiştirir; kur çevirisi yapılmaz.
- Tek kullanıcı (demo) vardır; harcamalar kullanıcıya göre ayrılmaz.
- GitHub Pages PHP çalıştırmaz; uygulama localhost üzerinde açılmalıdır.
