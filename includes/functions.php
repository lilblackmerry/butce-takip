<?php
// Bütün sayfaların kullandığı ortak fonksiyonlar.
// Veri dosyaları "data" klasöründe durur; okuma ve yazmayı yalnızca PHP yapar.

session_start();

const DATA_DIR = __DIR__ . '/../data';
const EXPENSES_FILE = DATA_DIR . '/expenses.json';
const USERS_FILE = DATA_DIR . '/users.json';
const SETTINGS_FILE = DATA_DIR . '/settings.json';

// Kullanıcının seçebileceği kategoriler (anahtar => ekranda görünen ad).
const CATEGORIES = [
    'yemek'    => 'Yemek',
    'ulasim'   => 'Ulaşım',
    'eglence'  => 'Eğlence',
    'fatura'   => 'Fatura',
    'alisveris'=> 'Alışveriş',
    'egitim'   => 'Eğitim',
    'saglik'   => 'Sağlık',
    'diger'    => 'Diğer',
];

/* ---------- JSON okuma / yazma ---------- */

// Dosyayı okur ve diziye çevirir.
// Dosya yoksa boş liste döner. Dosya bozuksa null döner:
// böylece çağıran kod mevcut veriyi boş listeyle EZMEZ.
function read_json(string $file): ?array
{
    if (!file_exists($file)) {
        return [];
    }
    $text = file_get_contents($file);
    if ($text === false) {
        return null;
    }
    if (trim($text) === '') {
        return [];
    }
    $data = json_decode($text, true);
    if (!is_array($data)) {
        return null;
    }
    return $data;
}

// Diziyi JSON olarak dosyaya yazar. LOCK_EX aynı anda iki yazmayı engeller.
function write_json(string $file, array $data): bool
{
    $text = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    return file_put_contents($file, $text, LOCK_EX) !== false;
}

/* ---------- Oturum ---------- */

function is_logged_in(): bool
{
    return isset($_SESSION['user']);
}

// Korunan her sayfanın ve her veri değiştiren işlemin başında çağrılır.
function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('error', 'Bu sayfayı görmek için giriş yapmalısınız.');
        header('Location: login.php');
        exit;
    }
}

/* ---------- Mesajlar (flash) ---------- */

// Bir sonraki sayfada bir kez gösterilecek mesajı oturuma koyar.
function set_flash(string $type, string $text): void
{
    $_SESSION['flash'] = ['type' => $type, 'text' => $text];
}

function get_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

/* ---------- Form güvenliği (CSRF) ---------- */

// Formlara gizli bir anahtar koyarız; başka siteden gelen sahte istekler bu anahtarı bilemez.
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function check_csrf(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!hash_equals(csrf_token(), $sent)) {
        set_flash('error', 'Form süresi doldu, lütfen tekrar deneyin.');
        header('Location: index.php');
        exit;
    }
}

/* ---------- Harcama doğrulama ---------- */

// Formdan gelen harcamayı kontrol eder.
// Hata yoksa boş dizi döner; varsa alan adı => hata mesajı döner.
function validate_expense(array $input): array
{
    $errors = [];

    $amount = str_replace(',', '.', trim($input['amount'] ?? ''));
    if ($amount === '') {
        $errors['amount'] = 'Tutar boş bırakılamaz.';
    } elseif (!is_numeric($amount)) {
        $errors['amount'] = 'Tutar sayı olmalıdır (örnek: 125,50).';
    } elseif ((float)$amount <= 0) {
        $errors['amount'] = 'Tutar sıfırdan büyük olmalıdır.';
    } elseif ((float)$amount > 1000000) {
        $errors['amount'] = 'Tutar 1.000.000 değerinden büyük olamaz.';
    }

    $category = $input['category'] ?? '';
    if ($category === '') {
        $errors['category'] = 'Kategori seçmelisiniz.';
    } elseif (!array_key_exists($category, CATEGORIES)) {
        $errors['category'] = 'Geçersiz kategori seçildi.';
    }

    $date = trim($input['date'] ?? '');
    $parsed = DateTime::createFromFormat('Y-m-d', $date);
    if ($date === '') {
        $errors['date'] = 'Tarih boş bırakılamaz.';
    } elseif (!$parsed || $parsed->format('Y-m-d') !== $date) {
        $errors['date'] = 'Tarih geçerli değil (GG.AA.YYYY).';
    } elseif ($date > date('Y-m-d')) {
        $errors['date'] = 'Gelecek tarihli harcama eklenemez.';
    }

    $description = trim($input['description'] ?? '');
    if ($description === '') {
        $errors['description'] = 'Açıklama boş bırakılamaz.';
    } elseif (mb_strlen($description) < 2) {
        $errors['description'] = 'Açıklama en az 2 karakter olmalıdır.';
    } elseif (mb_strlen($description) > 100) {
        $errors['description'] = 'Açıklama en fazla 100 karakter olabilir.';
    }

    return $errors;
}

/* ---------- Yardımcılar ---------- */

// HTML içine yazılan her kullanıcı verisi bu fonksiyondan geçer (XSS koruması).
function e(?string $text): string
{
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}

// Tutarı Türkçe biçimde yazar: 1234.5 -> 1.234,50
function money(float $amount): string
{
    return number_format($amount, 2, ',', '.');
}

// Listede id ile kaydın sırasını (index) bulur. Bulamazsa -1.
function find_index(array $expenses, string $id): int
{
    foreach ($expenses as $i => $expense) {
        if ($expense['id'] === $id) {
            return $i;
        }
    }
    return -1;
}

const MONTHS_TR = ['', 'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran',
    'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];

// "2026-12" -> "Aralık 2026"
function month_name(string $month): string
{
    [$y, $m] = explode('-', $month);
    return MONTHS_TR[(int)$m] . ' ' . $y;
}
